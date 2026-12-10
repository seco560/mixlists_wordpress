<?php
/**
 * `wp mixlists import`: seeds MySQL from the Flutter app's SQLite library.
 *
 * @package Mixlists
 */

namespace Mixlists\Cli;

use Mixlists\PostTypes\MixlistPostType;
use Mixlists\Schema\Installer;
use Mixlists\Support\Cache;
use Mixlists\Support\MarkdownToBlocks;
use Mixlists\Support\Tables;
use WP_CLI;

defined( 'ABSPATH' ) || exit;

/**
 * Manages the Mixlists catalogue.
 */
class ImportCommand {

	private const CHUNK = 500;

	/**
	 * WordPress database handle.
	 *
	 * @var \wpdb
	 */
	private \wpdb $db;

	/**
	 * Source database.
	 *
	 * @var \PDO
	 */
	private \PDO $source;

	/**
	 * Replaces the catalogue and all mixlist posts with a SQLite library's data.
	 *
	 * Artist, album and song ids are kept as-is; each mixlist becomes a
	 * `mixlist` post whose sequence is its original (chronological) id.
	 *
	 * ## OPTIONS
	 *
	 * --source=<path>
	 * : Path to the Flutter app's SQLite library (schema v6).
	 *
	 * [--writings=<dir>]
	 * : Directory of NN-title.md write-ups. File NN becomes the story of the NNth curated mixlist.
	 *
	 * [--yes]
	 * : Skip the confirmation prompt.
	 *
	 * ## EXAMPLES
	 *
	 *     wp mixlists import --source=../mixlists_flutter/assets/database/mixlists.db --writings=../var/Writings
	 *
	 * @param string[]             $args       Positional args.
	 * @param array<string,string> $assoc_args Flags.
	 */
	public function import( array $args, array $assoc_args ): void {
		global $wpdb;
		$this->db = $wpdb;

		$path = (string) $assoc_args['source'];
		if ( ! is_readable( $path ) ) {
			WP_CLI::error( "Cannot read source database: {$path}" );
		}
		if ( ! extension_loaded( 'pdo_sqlite' ) ) {
			WP_CLI::error( 'The pdo_sqlite extension is required.' );
		}
		WP_CLI::confirm( 'This deletes every mixlist post and the whole catalogue, then re-imports. Continue?', $assoc_args );

		$this->source = new \PDO( 'sqlite:' . realpath( $path ), null, null, array( \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION ) );

		// Tells our save_post hook (and other plugins) that an importer is running.
		if ( ! defined( 'WP_IMPORTING' ) ) {
			define( 'WP_IMPORTING', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- core's importer convention.
		}
		kses_remove_filters();
		wp_defer_term_counting( true );
		Installer::install();

		$this->wipe();
		$counts                = array(
			'artists'        => $this->import_artists(),
			'albums'         => $this->import_albums(),
			'songs'          => $this->import_songs(),
			'audio features' => $this->import_audio_features(),
		);
		$post_ids              = $this->import_mixlists();
		$counts['mixlists']    = count( $post_ids );
		$counts['appearances'] = $this->import_appearances( $post_ids );
		$counts['stories']     = empty( $assoc_args['writings'] ) ? 0 : $this->import_writings( (string) $assoc_args['writings'] );

		wp_defer_term_counting( false );
		Cache::flush();

		WP_CLI\Utils\format_items(
			'table',
			array_map(
				static fn( $k, $v ) => array(
					'entity'   => $k,
					'imported' => $v,
				),
				array_keys( $counts ),
				$counts
			),
			array( 'entity', 'imported' )
		);
		WP_CLI::success( 'Import complete.' );
	}

	/**
	 * Deletes mixlist posts (all statuses) and empties the custom tables.
	 */
	private function wipe(): void {
		$post_ids = get_posts(
			array(
				'post_type'      => MixlistPostType::POST_TYPE,
				'post_status'    => array_values( get_post_stati() ), // 'any' would skip trashed posts.
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);
		foreach ( $post_ids as $post_id ) {
			wp_delete_post( $post_id, true );
		}
		foreach ( Tables::all() as $table ) {
			$this->db->query( "TRUNCATE TABLE {$table}" );
		}
		WP_CLI::log( sprintf( 'Removed %d existing mixlist posts and emptied catalogue tables.', count( $post_ids ) ) );
	}

	/**
	 * Artists, plus their comma-joined genres normalized into rows.
	 */
	private function import_artists(): int {
		$rows   = $this->source->query( 'SELECT id, spotifyURI, name, genres, imageURL FROM Artists ORDER BY id' )->fetchAll( \PDO::FETCH_ASSOC );
		$genres = array();
		foreach ( $rows as $row ) {
			$tokens = array_unique( array_filter( array_map( 'trim', explode( ',', (string) $row['genres'] ) ) ) );
			foreach ( $tokens as $genre ) {
				$genres[] = array( (int) $row['id'], mb_strtolower( $genre ) );
			}
		}
		$this->insert(
			Tables::artists(),
			array(
				'id'          => '%d',
				'spotify_uri' => '%s',
				'name'        => '%s',
				'image_url'   => '%s',
			),
			array_map(
				static fn( $r ) => array( (int) $r['id'], self::nullable( $r['spotifyURI'] ), (string) $r['name'], self::nullable( $r['imageURL'] ) ),
				$rows
			)
		);
		$this->insert(
			Tables::artist_genres(),
			array(
				'artist_id' => '%d',
				'genre'     => '%s',
			),
			$genres,
			true
		);
		return count( $rows );
	}

	/**
	 * Albums.
	 */
	private function import_albums(): int {
		$rows = $this->source->query( 'SELECT id, spotifyURI, name, releaseDate, coverImageURL, artist, recordLabel FROM Albums ORDER BY id' )->fetchAll( \PDO::FETCH_ASSOC );
		$this->insert(
			Tables::albums(),
			array(
				'id'              => '%d',
				'spotify_uri'     => '%s',
				'name'            => '%s',
				'release_date'    => '%s',
				'cover_image_url' => '%s',
				'artist_id'       => '%d',
				'record_label'    => '%s',
			),
			array_map(
				static fn( $r ) => array(
					(int) $r['id'],
					self::nullable( $r['spotifyURI'] ),
					(string) $r['name'],
					self::nullable( $r['releaseDate'] ),
					self::nullable( $r['coverImageURL'] ),
					(int) $r['artist'],
					self::nullable( $r['recordLabel'] ),
				),
				$rows
			)
		);
		return count( $rows );
	}

	/**
	 * Songs with SongsExtraData folded in (it was strictly 1:1). The song's
	 * effective artist (credited artist, else album artist) is materialized.
	 */
	private function import_songs(): int {
		$rows = $this->source->query(
			'SELECT s.id, s.spotifyURI, s.name, s.artists, s.artistsURIs, s.album,
				COALESCE(s.creditedArtist, al.artist) AS artistId, s.creditedArtist,
				ed.discNumber, ed.albumTrackNumber, ed.durationMs, ed.explicit, ed.popularity, ed.ISRC
			FROM Songs s
			JOIN Albums al ON al.id = s.album
			LEFT JOIN SongsExtraData ed ON ed.song = s.id
			ORDER BY s.id'
		)->fetchAll( \PDO::FETCH_ASSOC );

		$this->insert(
			Tables::songs(),
			array(
				'id'                 => '%d',
				'spotify_uri'        => '%s',
				'name'               => '%s',
				'artists_display'    => '%s',
				'artist_uris'        => '%s',
				'album_id'           => '%d',
				'artist_id'          => '%d',
				'credited_artist_id' => '%d',
				'disc_number'        => '%d',
				'track_number'       => '%d',
				'duration_ms'        => '%d',
				'explicit'           => '%d',
				'popularity'         => '%d',
				'isrc'               => '%s',
			),
			array_map(
				static fn( $r ) => array(
					(int) $r['id'],
					self::nullable( $r['spotifyURI'] ),
					(string) $r['name'],
					(string) $r['artists'],
					self::nullable( $r['artistsURIs'] ),
					(int) $r['album'],
					(int) $r['artistId'],
					self::nullable_int( $r['creditedArtist'] ),
					self::nullable_int( $r['discNumber'] ),
					self::nullable_int( $r['albumTrackNumber'] ),
					self::nullable_int( $r['durationMs'] ),
					null === $r['explicit'] ? null : (int) ( 'true' === strtolower( (string) $r['explicit'] ) ),
					self::nullable_int( $r['popularity'] ),
					self::nullable( $r['ISRC'] ),
				),
				$rows
			)
		);
		return count( $rows );
	}

	/**
	 * Audio features (sparse; only songs backfilled from CSV exports have them).
	 */
	private function import_audio_features(): int {
		$columns = array(
			'song_id'          => array( 'song', '%d' ),
			'danceability'     => array( 'danceability', '%f' ),
			'energy'           => array( 'energy', '%f' ),
			'musical_key'      => array( 'key', '%d' ),
			'loudness'         => array( 'loudness', '%f' ),
			'mode'             => array( 'mode', '%d' ),
			'speechiness'      => array( 'speechiness', '%f' ),
			'acousticness'     => array( 'acousticness', '%f' ),
			'instrumentalness' => array( 'instrumentalness', '%f' ),
			'liveness'         => array( 'liveness', '%f' ),
			'valence'          => array( 'valence', '%f' ),
			'tempo'            => array( 'tempo', '%f' ),
			'time_signature'   => array( 'timeSignature', '%d' ),
		);
		$rows    = $this->source->query( 'SELECT * FROM SongsAudioFeatures ORDER BY song' )->fetchAll( \PDO::FETCH_ASSOC );
		$this->insert(
			Tables::audio_features(),
			array_map( static fn( $c ) => $c[1], $columns ),
			array_map(
				static fn( $r ) => array_map( static fn( $c ) => $r[ $c[0] ], array_values( $columns ) ),
				$rows
			)
		);
		return count( $rows );
	}

	/**
	 * One published post per mixlist, plus its side-table row.
	 *
	 * @return array<int,int> Legacy mixlist id => post ID.
	 */
	private function import_mixlists(): array {
		$rows     = $this->source->query( 'SELECT id, title, description, dateCreated, is_mixlists, imageURL FROM Mixlists ORDER BY id' )->fetchAll( \PDO::FETCH_ASSOC );
		$post_ids = array();
		$progress = WP_CLI\Utils\make_progress_bar( 'Creating mixlist posts', count( $rows ) );
		foreach ( $rows as $row ) {
			$date_gmt = self::to_mysql_datetime( $row['dateCreated'] ) ?? current_time( 'mysql', true );
			// wp_insert_post() expects slashed input (it runs wp_unslash()), so
			// unslashed data would lose any backslashes: hence wp_slash().
			$post_id = wp_insert_post(
				wp_slash(
					array(
						'post_type'     => MixlistPostType::POST_TYPE,
						'post_status'   => 'publish',
						'post_title'    => (string) $row['title'],
						'post_excerpt'  => (string) $row['description'],
						'post_date_gmt' => $date_gmt,
						'post_date'     => get_date_from_gmt( $date_gmt ),
						'menu_order'    => (int) $row['id'],
					)
				),
				true
			);
			if ( is_wp_error( $post_id ) ) {
				WP_CLI::error( "Mixlist {$row['id']}: " . $post_id->get_error_message() );
			}
			$this->db->insert(
				Tables::mixlists(),
				array(
					'post_id'    => $post_id,
					'sequence'   => (int) $row['id'],
					'is_mixlist' => (int) $row['is_mixlists'],
					'image_url'  => self::nullable( $row['imageURL'] ),
				),
				array( '%d', '%d', '%d', '%s' )
			);
			$post_ids[ (int) $row['id'] ] = $post_id;
			$progress->tick();
		}
		$progress->finish();
		return $post_ids;
	}

	/**
	 * Song <-> mixlist appearances, re-keyed to post IDs.
	 *
	 * @param array<int,int> $post_ids Legacy id => post ID.
	 */
	private function import_appearances( array $post_ids ): int {
		$rows = $this->source->query( 'SELECT positionIndex, dateAdded, song, mixlist FROM SongsMixlists ORDER BY mixlist, positionIndex' )->fetchAll( \PDO::FETCH_ASSOC );
		$this->insert(
			Tables::mixlist_songs(),
			array(
				'mixlist_id' => '%d',
				'song_id'    => '%d',
				'position'   => '%d',
				'date_added' => '%s',
			),
			array_map(
				static fn( $r ) => array( $post_ids[ (int) $r['mixlist'] ], (int) $r['song'], (int) $r['positionIndex'], self::to_mysql_datetime( $r['dateAdded'] ) ),
				$rows
			)
		);
		return count( $rows );
	}

	/**
	 * Attaches write-ups: file NN is the story of the NNth curated mixlist.
	 * Titles are compared loosely and a mismatch is reported, not guessed at.
	 *
	 * @param string $dir Directory of .md files.
	 */
	private function import_writings( string $dir ): int {
		$files = glob( rtrim( $dir, '/' ) . '/[0-9]*.md' );
		if ( ! $files ) {
			WP_CLI::warning( "No write-ups found in {$dir}." );
			return 0;
		}
		sort( $files );

		$table    = Tables::mixlists();
		$curated  = $this->db->get_col( "SELECT post_id FROM {$table} WHERE is_mixlist = 1 ORDER BY sequence" );
		$imported = 0;
		foreach ( $files as $file ) {
			$number  = (int) basename( $file );
			$post_id = (int) ( $curated[ $number - 1 ] ?? 0 );
			if ( ! $post_id ) {
				WP_CLI::warning( sprintf( '%s: there is no curated mixlist #%d.', basename( $file ), $number ) );
				continue;
			}

			$converted = MarkdownToBlocks::convert( (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
			$title     = get_the_title( $post_id );
			if ( ! str_contains( self::loose( $converted['heading'] ), self::loose( $title ) ) ) {
				WP_CLI::warning( sprintf( '%s: heading "%s" does not mention "%s"; skipped.', basename( $file ), $converted['heading'], $title ) );
				continue;
			}

			wp_update_post(
				wp_slash(
					array(
						'ID'           => $post_id,
						'post_content' => $converted['blocks'],
					)
				)
			);
			++$imported;
		}
		return $imported;
	}

	/**
	 * Multi-row INSERTs in chunks. $wpdb->prepare() can't express NULL, so
	 * each value is prepared on its own and nulls become a literal NULL.
	 *
	 * @param string               $table   Table.
	 * @param array<string,string> $columns Column => placeholder.
	 * @param array<int,array>     $rows    Positional values.
	 * @param bool                 $ignore  Use INSERT IGNORE.
	 */
	private function insert( string $table, array $columns, array $rows, bool $ignore = false ): void {
		$formats = array_values( $columns );
		$head    = sprintf( 'INSERT %sINTO %s (%s) VALUES ', $ignore ? 'IGNORE ' : '', $table, implode( ',', array_keys( $columns ) ) );
		foreach ( array_chunk( $rows, self::CHUNK ) as $chunk ) {
			$values = array();
			foreach ( $chunk as $row ) {
				$cells = array();
				foreach ( array_values( $row ) as $i => $value ) {
					$cells[] = null === $value ? 'NULL' : $this->db->prepare( $formats[ $i ], $value );
				}
				$values[] = '(' . implode( ',', $cells ) . ')';
			}
			if ( false === $this->db->query( $head . implode( ',', $values ) ) ) {
				WP_CLI::error( "Insert into {$table} failed: {$this->db->last_error}" );
			}
		}
	}

	/**
	 * Empty string => null.
	 *
	 * @param mixed $value Value.
	 */
	private static function nullable( $value ): ?string {
		return null === $value || '' === $value ? null : (string) $value;
	}

	/**
	 * Empty => null, else int.
	 *
	 * @param mixed $value Value.
	 */
	private static function nullable_int( $value ): ?int {
		return null === $value || '' === $value ? null : (int) $value;
	}

	/**
	 * ISO 8601 (UTC) => 'Y-m-d H:i:s', or null.
	 *
	 * @param string|null $iso Timestamp.
	 */
	private static function to_mysql_datetime( ?string $iso ): ?string {
		if ( null === $iso || '' === $iso ) {
			return null;
		}
		$time = strtotime( $iso );
		return false === $time ? null : gmdate( 'Y-m-d H:i:s', $time );
	}

	/**
	 * Lowercased alphanumerics only, for loose title comparison.
	 *
	 * @param string $text Text.
	 */
	private static function loose( string $text ): string {
		return (string) preg_replace( '/[^a-z0-9]/', '', mb_strtolower( html_entity_decode( $text, ENT_QUOTES ) ) );
	}
}

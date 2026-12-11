<?php
/**
 * Mixlist read model and the flag write path.
 *
 * @package Mixlists
 */

namespace Mixlists\Repository;

use Mixlists\Support\Cache;

defined( 'ABSPATH' ) || exit;

/**
 * Mixlists are ordered by `sequence`, which is chronological: the importer
 * keeps the original ids (no gaps, never deleted), while dates are only a
 * proxy and can drift. A mixlist's display number is its 1-based position
 * in sequence order under the current filter.
 */
class MixlistRepository extends Repository {

	/**
	 * Every published mixlist under $filter, oldest first, numbered.
	 *
	 * @param MixlistFilter $filter Filter.
	 * @return array<int,array<string,mixed>>
	 */
	public function all( MixlistFilter $filter ): array {
		return Cache::remember(
			'mixlists:' . $filter->value,
			function () use ( $filter ): array {
				$rows = $this->rows(
					"SELECT {$this->summary_columns()}, COALESCE(c.track_count, 0) AS track_count
					{$this->from_mixlists()}
					LEFT JOIN (
						SELECT mixlist_id, COUNT(*) AS track_count
						FROM {$this->t['mixlist_songs']} GROUP BY mixlist_id
					) c ON c.mixlist_id = mx.post_id
					WHERE 1=1 {$filter->sql()}
					ORDER BY mx.sequence ASC"
				);

				$covers = $this->cover_art();
				$result = array();
				foreach ( $rows as $index => $row ) {
					$item                = self::summary( $row );
					$item['number']      = $index + 1;
					$item['cover_art']   = $covers[ $item['id'] ] ?? array();
					$item['track_count'] = (int) $row['track_count'];
					$result[]            = $item;
				}
				return $result;
			}
		);
	}

	/**
	 * One mixlist with its story, tracks, number and neighbours under $filter
	 * (or under its own kind, when $filter excludes it).
	 * Looked up by slug, which uses core's `post_name` index on wp_posts.
	 *
	 * @param string        $slug   Post slug (post_name).
	 * @param MixlistFilter $filter Filter.
	 * @return array<string,mixed>|null
	 */
	public function find( string $slug, MixlistFilter $filter ): ?array {
		$row = $this->row(
			"SELECT {$this->summary_columns()}, p.post_content AS content
			{$this->from_mixlists()}
			WHERE p.post_name = %s",
			array( $slug )
		);
		if ( ! $row ) {
			return null;
		}

		$item = self::summary( $row );
		// A password-protected story (and its excerpt) is only for visitors who
		// entered the password: core's cookie, which same-origin fetches send.
		$item['story_locked'] = (bool) $row['is_protected'] && post_password_required( $item['id'] );
		if ( ! $item['story_locked'] ) {
			$item['description'] = '' === $row['description'] ? null : $row['description'];
		}
		$item['story'] = '' === $row['content'] || $item['story_locked'] ? null : apply_filters( 'the_content', $row['content'] ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
		// Numbered and paged among its own kind when the filter excludes it.
		$sequence         = $filter->containing( (bool) $item['is_mixlist'] );
		$item['number']   = (int) $this->row(
			"SELECT COUNT(*) AS n {$this->from_mixlists()}
			WHERE mx.sequence <= %d {$sequence->sql()}",
			array( $item['sequence'] )
		)['n'];
		$item['previous'] = $this->adjacent( $item['sequence'], $sequence, '<', 'DESC' );
		$item['next']     = $this->adjacent( $item['sequence'], $sequence, '>', 'ASC' );
		$item['tracks']   = $this->tracks( $item['id'], $filter );
		return $item;
	}

	/**
	 * Sets the curated-mixlist flag on many mixlists at once. Ids that are
	 * not mixlists are ignored. Returns the number of rows changed.
	 *
	 * @param array<int,bool> $flags Post ID => is mixlist.
	 */
	public function set_flags( array $flags ): int {
		$changed = 0;
		foreach ( $flags as $post_id => $is_mixlist ) {
			$changed += (int) $this->db->update(
				$this->t['mixlists'],
				array( 'is_mixlist' => $is_mixlist ? 1 : 0 ),
				array( 'post_id' => (int) $post_id ),
				array( '%d' ),
				array( '%d' )
			);
		}
		Cache::flush();
		return $changed;
	}

	/**
	 * Tracks in playback order, each with the other mixlists (under $filter)
	 * it also appears on: the "also on…" badge.
	 *
	 * @param int           $id     Post ID.
	 * @param MixlistFilter $filter Filter.
	 * @return array<int,array<string,mixed>>
	 */
	private function tracks( int $id, MixlistFilter $filter ): array {
		$rows = $this->rows(
			"SELECT ms.position, ms.date_added,
				s.id AS song_id, s.name AS song_name, s.artists_display, s.spotify_uri,
				s.duration_ms, s.explicit, s.popularity, s.artist_id, ar.name AS artist_name,
				al.id AS album_id, al.name AS album_name, al.cover_image_url, al.release_date,
				af.danceability, af.energy, af.valence, af.tempo, af.acousticness,
				af.instrumentalness, af.speechiness, af.liveness, af.loudness,
				af.musical_key, af.mode, af.time_signature
			FROM {$this->t['mixlist_songs']} ms
			JOIN {$this->t['songs']} s ON s.id = ms.song_id
			LEFT JOIN {$this->t['artists']} ar ON ar.id = s.artist_id
			JOIN {$this->t['albums']} al ON al.id = s.album_id
			LEFT JOIN {$this->t['audio_features']} af ON af.song_id = s.id
			WHERE ms.mixlist_id = %d
			ORDER BY ms.position ASC",
			array( $id )
		);

		$others = array();
		foreach ( $this->rows(
			"SELECT ms2.song_id, {$this->mixlist_columns()}
			FROM {$this->t['mixlist_songs']} ms
			JOIN {$this->t['mixlist_songs']} ms2 ON ms2.song_id = ms.song_id AND ms2.mixlist_id <> ms.mixlist_id
			{$this->join_mixlist( 'ms2' )}
			WHERE ms.mixlist_id = %d {$filter->sql()}
			ORDER BY mx.sequence ASC",
			array( $id )
		) as $other ) {
			$others[ (int) $other['song_id'] ][ (int) $other['mixlist_id'] ] = self::mixlist_ref( $other );
		}

		$features = array( 'danceability', 'energy', 'valence', 'tempo', 'acousticness', 'instrumentalness', 'speechiness', 'liveness', 'loudness' );
		return array_map(
			static function ( array $row ) use ( $others, $features ): array {
				$song_id      = (int) $row['song_id'];
				$audio        = array();
				$has_features = null !== $row['energy'];
				foreach ( $features as $feature ) {
					$audio[ $feature ] = self::float_or_null( $row[ $feature ] );
				}
				foreach ( array( 'musical_key', 'mode', 'time_signature' ) as $feature ) {
					$audio[ $feature ] = self::int_or_null( $row[ $feature ] );
				}
				return array(
					'position'       => (int) $row['position'],
					'date_added'     => self::iso( $row['date_added'] ),
					'song'           => array(
						'id'          => $song_id,
						'name'        => $row['song_name'],
						'slug'        => self::id_slug( $song_id, $row['song_name'] ),
						'artists'     => $row['artists_display'],
						'artist_id'   => (int) $row['artist_id'],
						'artist_slug' => self::id_slug( $row['artist_id'], $row['artist_name'] ),
						'spotify_uri' => $row['spotify_uri'],
						'duration_ms' => self::int_or_null( $row['duration_ms'] ),
						'explicit'    => self::bool_or_null( $row['explicit'] ),
						'popularity'  => self::int_or_null( $row['popularity'] ),
					),
					'album'          => array(
						'id'              => (int) $row['album_id'],
						'name'            => $row['album_name'],
						'slug'            => self::id_slug( $row['album_id'], $row['album_name'] ),
						'cover_image_url' => $row['cover_image_url'],
						'release_date'    => $row['release_date'],
					),
					'audio_features' => $has_features ? $audio : null,
					'also_on'        => array_values( $others[ $song_id ] ?? array() ),
				);
			},
			$rows
		);
	}

	/**
	 * Nearest published mixlist before/after $sequence under $filter.
	 *
	 * @param int           $sequence  Current sequence.
	 * @param MixlistFilter $filter    Filter.
	 * @param string        $operator  '<' or '>' (internal, never user input).
	 * @param string        $direction 'DESC' or 'ASC'.
	 * @return array{id:int,slug:string,title:string}|null
	 */
	private function adjacent( int $sequence, MixlistFilter $filter, string $operator, string $direction ): ?array {
		$row = $this->row(
			"SELECT {$this->mixlist_columns()}
			{$this->from_mixlists()}
			WHERE mx.sequence {$operator} %d {$filter->sql()}
			ORDER BY mx.sequence {$direction} LIMIT 1",
			array( $sequence )
		);
		return $row ? self::mixlist_ref( $row ) : null;
	}

	/**
	 * Up to four distinct album covers per mixlist, in track order, for the
	 * 2x2 cover mosaic. One grouped query for the whole library.
	 *
	 * @return array<int,array<int,string|null>>
	 */
	private function cover_art(): array {
		$rows   = $this->rows(
			"SELECT ms.mixlist_id, al.cover_image_url, MIN(ms.position) AS first_position
			FROM {$this->t['mixlist_songs']} ms
			JOIN {$this->t['songs']} s ON s.id = ms.song_id
			JOIN {$this->t['albums']} al ON al.id = s.album_id
			GROUP BY ms.mixlist_id, al.id, al.cover_image_url
			ORDER BY ms.mixlist_id, first_position"
		);
		$covers = array();
		foreach ( $rows as $row ) {
			$mixlist_id = (int) $row['mixlist_id'];
			if ( count( $covers[ $mixlist_id ] ?? array() ) < 4 ) {
				$covers[ $mixlist_id ][] = $row['cover_image_url'];
			}
		}
		return $covers;
	}

	/**
	 * SELECT columns that {@see summary()} reads.
	 */
	private function summary_columns(): string {
		return "p.ID AS id, p.post_name AS slug, p.post_title AS title, p.post_excerpt AS description,
			p.post_date_gmt AS date_created, mx.sequence, mx.is_mixlist, mx.image_url,
			(p.post_content <> '') AS has_story, (p.post_password <> '') AS is_protected";
	}

	/**
	 * Common mixlist fields from a row.
	 *
	 * @param array<string,mixed> $row Row.
	 * @return array<string,mixed>
	 */
	private static function summary( array $row ): array {
		return array(
			'id'           => (int) $row['id'],
			'slug'         => $row['slug'],
			'title'        => $row['title'],
			// Lists are cached for everyone, so a protected mixlist never shows its excerpt there.
			'description'  => '' === $row['description'] || $row['is_protected'] ? null : $row['description'],
			'date_created' => self::iso( $row['date_created'] ),
			'sequence'     => (int) $row['sequence'],
			'is_mixlist'   => self::bool_or_null( $row['is_mixlist'] ),
			'image_url'    => $row['image_url'],
			'has_story'    => self::bool_or_null( $row['has_story'] ),
		);
	}
}

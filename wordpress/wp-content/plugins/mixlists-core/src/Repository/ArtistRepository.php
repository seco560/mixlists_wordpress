<?php
/**
 * Artist and genre read model.
 *
 * @package Mixlists
 */

namespace Mixlists\Repository;

use Mixlists\Support\Cache;

defined( 'ABSPATH' ) || exit;

/**
 * "A song's artist" is `ml_songs.artist_id`: the credited artist on
 * compilations and splits, else the album artist. The importer materializes
 * it (instead of COALESCE-ing at query time) so it can be indexed and used
 * in WHERE/GROUP BY without a full scan. Placeholder album artists
 * ("Various Artists") have no songs of their own, so they never show up.
 */
class ArtistRepository extends Repository {

	/**
	 * Every artist with a qualifying appearance under $filter, by name.
	 *
	 * @param MixlistFilter $filter Filter.
	 * @param string|null   $genre  Optional genre slug (or name) to restrict to.
	 * @return array<int,array<string,mixed>>|null Null for an unknown genre.
	 */
	public function all( MixlistFilter $filter, ?string $genre = null ): ?array {
		$names = null === $genre ? array() : self::names_for_slug( $this->genre_names(), $genre );
		if ( null !== $genre && ! $names ) {
			return null;
		}
		return Cache::remember_if(
			null === $genre,
			'artists:' . $filter->value,
			function () use ( $filter, $genre, $names ): array {
				// EXISTS, not JOIN: a slug can match several names, which would multiply the counts.
				$genre_sql = null === $genre ? '' : "AND EXISTS (SELECT 1 FROM {$this->t['artist_genres']} g
					WHERE g.artist_id = ar.id AND g.genre IN (" . self::string_placeholders( $names ) . '))';
				$rows      = $this->rows(
					"SELECT ar.id, ar.name, ar.image_url,
						COUNT(DISTINCT s.id) AS unique_song_count,
						COUNT(*) AS appearance_count,
						COUNT(DISTINCT ms.mixlist_id) AS mixlist_count,
						COUNT(DISTINCT s.album_id) AS album_count
					FROM {$this->t['artists']} ar
					JOIN {$this->t['songs']} s ON s.artist_id = ar.id
					JOIN {$this->t['mixlist_songs']} ms ON ms.song_id = s.id
					{$this->join_mixlist()}
					WHERE 1=1 {$filter->sql()} {$genre_sql}
					GROUP BY ar.id
					ORDER BY ar.name ASC",
					$names
				);
				$genres    = $this->genres_by_artist( array_map( static fn( $r ) => (int) $r['id'], $rows ) );
				return array_map(
					static function ( array $row ) use ( $genres ): array {
						$row           = self::with_slug( self::cast( $row, array( 'id', 'unique_song_count', 'appearance_count', 'mixlist_count', 'album_count' ) ) );
						$row['genres'] = $genres[ $row['id'] ] ?? array();
						return $row;
					},
					$rows
				);
			}
		);
	}

	/**
	 * One artist with albums, mixlists and songs under $filter. Always
	 * returns an existing artist: the filter thins the contents only.
	 *
	 * @param int           $id     Artist id.
	 * @param MixlistFilter $filter Filter.
	 * @return array<string,mixed>|null
	 */
	public function find( int $id, MixlistFilter $filter ): ?array {
		$artist = $this->row(
			"SELECT id, name, image_url, spotify_uri FROM {$this->t['artists']} WHERE id = %d",
			array( $id )
		);
		if ( ! $artist ) {
			return null;
		}
		$artist           = self::with_slug( self::cast( $artist, array( 'id' ) ) );
		$artist['genres'] = $this->genres_by_artist( array( $id ) )[ $id ] ?? array();

		// One row per (song, mixlist) appearance; everything else is derived from it.
		$appearances = $this->rows(
			"SELECT s.id AS song_id, s.name AS song_name, s.explicit,
				al.id AS album_id, al.name AS album_name, al.cover_image_url,
				al.release_date, al.record_label,
				{$this->mixlist_columns()}, mx.sequence, ms.date_added
			FROM {$this->t['songs']} s
			JOIN {$this->t['albums']} al ON al.id = s.album_id
			JOIN {$this->t['mixlist_songs']} ms ON ms.song_id = s.id
			{$this->join_mixlist()}
			WHERE s.artist_id = %d {$filter->sql()}
			ORDER BY ms.date_added ASC, mx.sequence ASC",
			array( $id )
		);

		$albums   = array();
		$mixlists = array();
		foreach ( $appearances as $row ) {
			$albums[ (int) $row['album_id'] ]     ??= array(
				'id'              => (int) $row['album_id'],
				'name'            => $row['album_name'],
				'slug'            => self::id_slug( $row['album_id'], $row['album_name'] ),
				'cover_image_url' => $row['cover_image_url'],
				'release_date'    => $row['release_date'],
				'record_label'    => $row['record_label'],
			);
			$mixlists[ (int) $row['mixlist_id'] ] ??= self::mixlist_ref( $row ) + array(
				'sequence'   => (int) $row['sequence'],
				'first_song' => array(
					'id'   => (int) $row['song_id'],
					'name' => $row['song_name'],
					'slug' => self::id_slug( $row['song_id'], $row['song_name'] ),
				),
			);
		}
		usort( $albums, static fn( $a, $b ) => strcmp( (string) $a['release_date'], (string) $b['release_date'] ) );
		usort( $mixlists, static fn( $a, $b ) => $a['sequence'] <=> $b['sequence'] );

		$songs = self::group_mixlists(
			$appearances,
			'song_id',
			static fn( array $row ): array => array(
				'id'       => (int) $row['song_id'],
				'name'     => $row['song_name'],
				'slug'     => self::id_slug( $row['song_id'], $row['song_name'] ),
				'explicit' => self::bool_or_null( $row['explicit'] ),
				'album'    => array(
					'id'              => (int) $row['album_id'],
					'name'            => $row['album_name'],
					'slug'            => self::id_slug( $row['album_id'], $row['album_name'] ),
					'cover_image_url' => $row['cover_image_url'],
				),
			)
		);

		$timeline = ArtistTimeline::build(
			$this->mixlist_axis( $filter ),
			array_map(
				static fn( array $row ): array => $row + array( 'song_slug' => self::id_slug( $row['song_id'], $row['song_name'] ) ),
				$appearances
			)
		);

		return $artist + array(
			'unique_song_count' => count( $songs ),
			'appearance_count'  => count( $appearances ),
			'albums'            => array_values( $albums ),
			'mixlists'          => $mixlists,
			'songs'             => $songs,
			'timeline'          => $timeline,
		);
	}

	/**
	 * Every published mixlist under $filter, oldest first: the timeline's
	 * x-axis. Library-wide and the same for every artist, so it's cached.
	 *
	 * @param MixlistFilter $filter Filter.
	 * @return array<int,array{id:int,date:string|null}>
	 */
	private function mixlist_axis( MixlistFilter $filter ): array {
		return Cache::remember(
			'mixlist-axis:' . $filter->value,
			fn(): array => array_map(
				static fn( array $row ): array => array(
					'id'   => (int) $row['id'],
					'date' => self::iso( $row['date_gmt'] ),
				),
				$this->rows(
					"SELECT mx.post_id AS id, p.post_date_gmt AS date_gmt
					{$this->from_mixlists()}
					WHERE 1=1 {$filter->sql()}
					ORDER BY mx.sequence ASC"
				)
			)
		);
	}

	/**
	 * Every genre with how many qualifying artists carry it.
	 *
	 * @param MixlistFilter $filter Filter.
	 * @return array<int,array{name:string,slug:string,artist_count:int}>
	 */
	public function genres( MixlistFilter $filter ): array {
		return Cache::remember(
			'genres:' . $filter->value,
			fn(): array => array_map(
				static fn( array $row ): array => array(
					'name'         => $row['name'],
					'slug'         => self::name_slug( $row['name'] ),
					'artist_count' => (int) $row['artist_count'],
				),
				$this->rows(
					"SELECT g.genre AS name, COUNT(DISTINCT g.artist_id) AS artist_count
					FROM {$this->t['artist_genres']} g
					WHERE EXISTS (
						SELECT 1 FROM {$this->t['songs']} s
						JOIN {$this->t['mixlist_songs']} ms ON ms.song_id = s.id
						{$this->join_mixlist()}
						WHERE s.artist_id = g.artist_id {$filter->sql()}
					)
					GROUP BY g.genre
					ORDER BY g.genre ASC"
				)
			)
		);
	}

	/**
	 * Every distinct genre name, for resolving a genre slug.
	 *
	 * @return string[]
	 */
	private function genre_names(): array {
		return Cache::remember(
			'genre-names',
			fn(): array => array_column(
				$this->rows( "SELECT DISTINCT genre FROM {$this->t['artist_genres']}" ),
				'genre'
			)
		);
	}

	/**
	 * Artist id => its genres, sorted by name, each with its URL slug.
	 *
	 * @param int[] $artist_ids Ids.
	 * @return array<int,array<int,array{name:string,slug:string}>>
	 */
	private function genres_by_artist( array $artist_ids ): array {
		if ( ! $artist_ids ) {
			return array();
		}
		$placeholders = self::id_placeholders( $artist_ids );
		$by_artist    = array();
		foreach ( $this->rows(
			"SELECT artist_id, genre FROM {$this->t['artist_genres']}
			WHERE artist_id IN ({$placeholders}) ORDER BY genre",
			$artist_ids
		) as $row ) {
			$by_artist[ (int) $row['artist_id'] ][] = array(
				'name' => $row['genre'],
				'slug' => self::name_slug( $row['genre'] ),
			);
		}
		return $by_artist;
	}
}

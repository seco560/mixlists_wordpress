<?php
/**
 * Song read model.
 *
 * @package Mixlists
 */

namespace Mixlists\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Songs are the bulk of the catalogue (~3k rows), so the list endpoint is
 * paginated rather than cached whole.
 */
class SongRepository extends Repository {

	private const ORDER_BY = array(
		'name'          => 's.name ASC, s.id ASC',
		'mixlist_count' => 'mixlist_count DESC, s.name ASC',
		'artist'        => 's.artists_display ASC, s.name ASC',
	);

	/**
	 * One page of songs with a qualifying appearance under $filter.
	 *
	 * @param MixlistFilter $filter   Filter.
	 * @param int           $page     1-based page.
	 * @param int           $per_page Page size.
	 * @param string        $orderby  Key of {@see self::ORDER_BY}.
	 * @return array{items:array<int,array<string,mixed>>,total:int}
	 */
	public function paginate( MixlistFilter $filter, int $page, int $per_page, string $orderby = 'name' ): array {
		$order = self::ORDER_BY[ $orderby ] ?? self::ORDER_BY['name'];
		$rows  = $this->rows(
			"SELECT s.id, s.name, s.artists_display AS artists, s.artist_id, ar.name AS artist_name,
				s.explicit, s.duration_ms, al.id AS album_id, al.name AS album_name, al.cover_image_url,
				COUNT(DISTINCT ms.mixlist_id) AS mixlist_count
			FROM {$this->t['songs']} s
			LEFT JOIN {$this->t['artists']} ar ON ar.id = s.artist_id
			JOIN {$this->t['albums']} al ON al.id = s.album_id
			JOIN {$this->t['mixlist_songs']} ms ON ms.song_id = s.id
			{$this->join_mixlist()}
			WHERE 1=1 {$filter->sql()}
			GROUP BY s.id
			ORDER BY {$order}
			LIMIT %d OFFSET %d",
			array( $per_page, ( $page - 1 ) * $per_page )
		);

		// A separate COUNT: SQL_CALC_FOUND_ROWS is deprecated since MySQL 8.0.17.
		$total = (int) $this->row(
			"SELECT COUNT(DISTINCT ms.song_id) AS n
			FROM {$this->t['mixlist_songs']} ms
			{$this->join_mixlist()}
			WHERE 1=1 {$filter->sql()}"
		)['n'];

		$items = array_map(
			static function ( array $row ): array {
				$row          = self::cast( $row, array( 'id', 'artist_id', 'duration_ms', 'album_id', 'mixlist_count' ), array( 'explicit' ) );
				$row          = self::with_slug( self::with_slug( $row ), 'artist_id', 'artist_name', 'artist_slug' );
				$row['album'] = array(
					'id'              => $row['album_id'],
					'name'            => $row['album_name'],
					'slug'            => self::id_slug( $row['album_id'], $row['album_name'] ),
					'cover_image_url' => $row['cover_image_url'],
				);
				unset( $row['artist_name'], $row['album_id'], $row['album_name'], $row['cover_image_url'] );
				return $row;
			},
			$rows
		);

		return array(
			'items' => $items,
			'total' => $total,
		);
	}

	/**
	 * One song with album, artist, audio features and its mixlists under
	 * $filter. Always returns an existing song.
	 *
	 * @param int           $id     Song id.
	 * @param MixlistFilter $filter Filter.
	 * @return array<string,mixed>|null
	 */
	public function find( int $id, MixlistFilter $filter ): ?array {
		$song = $this->row(
			"SELECT s.id, s.name, s.artists_display AS artists, s.spotify_uri, s.isrc,
				s.disc_number, s.track_number, s.duration_ms, s.explicit, s.popularity,
				ar.id AS artist_id, ar.name AS artist_name, ar.image_url AS artist_image_url,
				al.id AS album_id, al.name AS album_name, al.cover_image_url, al.release_date, al.record_label
			FROM {$this->t['songs']} s
			JOIN {$this->t['artists']} ar ON ar.id = s.artist_id
			JOIN {$this->t['albums']} al ON al.id = s.album_id
			WHERE s.id = %d",
			array( $id )
		);
		if ( ! $song ) {
			return null;
		}

		$features = $this->row(
			"SELECT danceability, energy, musical_key, loudness, mode, speechiness, acousticness,
				instrumentalness, liveness, valence, tempo, time_signature
			FROM {$this->t['audio_features']} WHERE song_id = %d",
			array( $id )
		);

		$mixlists = array_map(
			static fn( array $row ): array => self::mixlist_ref( $row ) + array(
				'position'   => (int) $row['position'],
				'date_added' => self::iso( $row['date_added'] ),
			),
			$this->rows(
				"SELECT {$this->mixlist_columns()}, ms.position, ms.date_added
				FROM {$this->t['mixlist_songs']} ms
				{$this->join_mixlist()}
				WHERE ms.song_id = %d {$filter->sql()}
				ORDER BY mx.sequence ASC",
				array( $id )
			)
		);

		$song = self::cast( $song, array( 'id', 'disc_number', 'track_number', 'duration_ms', 'popularity', 'artist_id', 'album_id' ), array( 'explicit' ) );
		return array(
			'id'             => $song['id'],
			'name'           => $song['name'],
			'slug'           => self::id_slug( $song['id'], $song['name'] ),
			'artists'        => $song['artists'],
			'spotify_uri'    => $song['spotify_uri'],
			'isrc'           => $song['isrc'],
			'disc_number'    => $song['disc_number'],
			'track_number'   => $song['track_number'],
			'duration_ms'    => $song['duration_ms'],
			'explicit'       => $song['explicit'],
			'popularity'     => $song['popularity'],
			'artist'         => array(
				'id'        => $song['artist_id'],
				'name'      => $song['artist_name'],
				'slug'      => self::id_slug( $song['artist_id'], $song['artist_name'] ),
				'image_url' => $song['artist_image_url'],
			),
			'album'          => array(
				'id'              => $song['album_id'],
				'name'            => $song['album_name'],
				'slug'            => self::id_slug( $song['album_id'], $song['album_name'] ),
				'cover_image_url' => $song['cover_image_url'],
				'release_date'    => $song['release_date'],
				'record_label'    => $song['record_label'],
			),
			'audio_features' => $features ? array_map( self::float_or_null( ... ), $features ) : null,
			'mixlists'       => $mixlists,
		);
	}
}

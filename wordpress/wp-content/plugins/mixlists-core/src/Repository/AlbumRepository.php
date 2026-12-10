<?php
/**
 * Album and record label read model.
 *
 * @package Mixlists
 */

namespace Mixlists\Repository;

use Mixlists\Support\Cache;

defined( 'ABSPATH' ) || exit;

/**
 * Albums and the labels that released them. An album belongs to its album
 * artist; on compilations each track also carries its own credited artist.
 */
class AlbumRepository extends Repository {

	/**
	 * Every album with a qualifying song under $filter.
	 *
	 * @param MixlistFilter $filter Filter.
	 * @param string|null   $label  Optional record label slug (or name) to restrict to.
	 * @return array<int,array<string,mixed>>|null Null for an unknown record label.
	 */
	public function all( MixlistFilter $filter, ?string $label = null ): ?array {
		$names = null === $label ? array() : self::names_for_slug( $this->label_names(), $label );
		if ( null !== $label && ! $names ) {
			return null;
		}
		return Cache::remember_if(
			null === $label,
			'albums:' . $filter->value,
			function () use ( $filter, $label, $names ): array {
				$label_sql = null === $label ? '' : 'AND al.record_label IN (' . self::string_placeholders( $names ) . ')';
				$rows      = $this->rows(
					"SELECT al.id, al.name, al.release_date, al.cover_image_url, al.record_label,
						ar.id AS artist_id, ar.name AS artist_name,
						COUNT(DISTINCT s.id) AS song_count
					FROM {$this->t['albums']} al
					JOIN {$this->t['artists']} ar ON ar.id = al.artist_id
					JOIN {$this->t['songs']} s ON s.album_id = al.id
					JOIN {$this->t['mixlist_songs']} ms ON ms.song_id = s.id
					{$this->join_mixlist()}
					WHERE 1=1 {$filter->sql()} {$label_sql}
					GROUP BY al.id
					ORDER BY ar.name ASC, al.release_date ASC",
					$names
				);
				return array_map( static fn( $row ) => self::album_slugs( self::cast( $row, array( 'id', 'artist_id', 'song_count' ) ) ), $rows );
			}
		);
	}

	/**
	 * One album with its songs (in track order) and their mixlists.
	 *
	 * @param int           $id     Album id.
	 * @param MixlistFilter $filter Filter.
	 * @return array<string,mixed>|null
	 */
	public function find( int $id, MixlistFilter $filter ): ?array {
		$album = $this->row(
			"SELECT al.id, al.name, al.release_date, al.cover_image_url, al.record_label, al.spotify_uri,
				ar.id AS artist_id, ar.name AS artist_name
			FROM {$this->t['albums']} al
			JOIN {$this->t['artists']} ar ON ar.id = al.artist_id
			WHERE al.id = %d",
			array( $id )
		);
		if ( ! $album ) {
			return null;
		}

		$rows  = $this->rows(
			"SELECT s.id AS song_id, s.name AS song_name, s.artists_display, s.track_number,
				s.disc_number, s.explicit, s.credited_artist_id, s.artist_id, sar.name AS artist_name,
				{$this->mixlist_columns()}, ms.date_added
			FROM {$this->t['songs']} s
			LEFT JOIN {$this->t['artists']} sar ON sar.id = s.artist_id
			JOIN {$this->t['mixlist_songs']} ms ON ms.song_id = s.id
			{$this->join_mixlist()}
			WHERE s.album_id = %d {$filter->sql()}
			ORDER BY s.disc_number ASC, s.track_number ASC, s.id ASC, mx.sequence ASC",
			array( $id )
		);
		$songs = self::group_mixlists(
			$rows,
			'song_id',
			static fn( array $row ): array => array(
				'id'           => (int) $row['song_id'],
				'name'         => $row['song_name'],
				'slug'         => self::id_slug( $row['song_id'], $row['song_name'] ),
				'artists'      => $row['artists_display'],
				'artist_id'    => (int) $row['artist_id'],
				'artist_slug'  => self::id_slug( $row['artist_id'], $row['artist_name'] ),
				'track_number' => self::int_or_null( $row['track_number'] ),
				'explicit'     => self::bool_or_null( $row['explicit'] ),
				'is_credited'  => null !== $row['credited_artist_id'],
			)
		);

		return self::album_slugs( self::cast( $album, array( 'id', 'artist_id' ) ) ) + array( 'songs' => $songs );
	}

	/**
	 * Adds the album's slug, its artist's and, when the row has one, its record label's.
	 *
	 * @param array<string,mixed> $row Album row with artist_id and artist_name.
	 * @return array<string,mixed>
	 */
	public static function album_slugs( array $row ): array {
		$row = self::with_slug( self::with_slug( $row ), 'artist_id', 'artist_name', 'artist_slug' );
		return array_key_exists( 'record_label', $row ) ? self::with_label_slug( $row ) : $row;
	}

	/**
	 * Adds `record_label_slug` right after `record_label` (null when there's no label).
	 *
	 * @param array<string,mixed> $row Row with a record_label column.
	 * @return array<string,mixed>
	 */
	public static function with_label_slug( array $row ): array {
		$label = $row['record_label'];
		$at    = (int) array_search( 'record_label', array_keys( $row ), true ) + 1;
		return array_slice( $row, 0, $at, true )
			+ array( 'record_label_slug' => null === $label || '' === $label ? null : self::name_slug( $label ) )
			+ array_slice( $row, $at, null, true );
	}

	/**
	 * Every distinct record label name, for resolving a label slug.
	 *
	 * @return string[]
	 */
	private function label_names(): array {
		return Cache::remember(
			'label-names',
			fn(): array => array_column(
				$this->rows(
					"SELECT DISTINCT record_label FROM {$this->t['albums']}
					WHERE record_label IS NOT NULL AND record_label <> ''"
				),
				'record_label'
			)
		);
	}

	/**
	 * Every record label with its qualifying album count.
	 *
	 * @param MixlistFilter $filter Filter.
	 * @return array<int,array{name:string,slug:string,album_count:int}>
	 */
	public function labels( MixlistFilter $filter ): array {
		return Cache::remember(
			'labels:' . $filter->value,
			fn(): array => self::merge_by_slug(
				$this->rows(
					"SELECT al.record_label AS name, COUNT(DISTINCT al.id) AS album_count
					FROM {$this->t['albums']} al
					JOIN {$this->t['songs']} s ON s.album_id = al.id
					JOIN {$this->t['mixlist_songs']} ms ON ms.song_id = s.id
					{$this->join_mixlist()}
					WHERE al.record_label IS NOT NULL AND al.record_label <> '' {$filter->sql()}
					GROUP BY al.record_label
					ORDER BY al.record_label ASC"
				)
			)
		);
	}

	/**
	 * One index entry per slug. Spellings that differ only in punctuation or
	 * case ("Geffen" / "Geffen*") open the same page, so they're one entry,
	 * named after the spelling with the most albums. Counts add up exactly,
	 * since an album has one label.
	 *
	 * @param array<int,array{name:string,album_count:string}> $rows Label rows, by name.
	 * @return array<int,array{name:string,slug:string,album_count:int}>
	 */
	private static function merge_by_slug( array $rows ): array {
		$merged = array();
		$top    = array();
		foreach ( $rows as $row ) {
			$slug  = self::name_slug( $row['name'] );
			$count = (int) $row['album_count'];
			if ( ! isset( $merged[ $slug ] ) ) {
				$merged[ $slug ] = array(
					'name'        => $row['name'],
					'slug'        => $slug,
					'album_count' => 0,
				);
				$top[ $slug ]    = 0;
			}
			if ( $count > $top[ $slug ] ) {
				$merged[ $slug ]['name'] = $row['name'];
				$top[ $slug ]            = $count;
			}
			$merged[ $slug ]['album_count'] += $count;
		}
		return array_values( $merged );
	}
}

<?php
/**
 * Library-wide search.
 *
 * @package Mixlists
 */

namespace Mixlists\Repository;

use Mixlists\Support\SearchTerms;

defined( 'ABSPATH' ) || exit;

/**
 * Search across every entity type, scoped to the filter. The query is split
 * into terms ({@see SearchTerms}), and a result must contain every term in at
 * least one of its fields: a song matches on its title, artists or album, so
 * "gone kanye" finds "Gone" by Kanye West. A four-digit term also matches an
 * album's release year. Results whose name is the whole query come first.
 * LIKE '%term%' can't use a B-tree index, which is fine at this size (~5k
 * rows); a FULLTEXT index would be the next step for a bigger catalogue.
 */
class SearchRepository extends Repository {

	private const LIMIT = 25;

	/**
	 * Grouped results for $query.
	 *
	 * @param string        $query  Raw user query.
	 * @param MixlistFilter $filter Filter.
	 * @return array<string,array<int,array<string,mixed>>>
	 */
	public function search( string $query, MixlistFilter $filter ): array {
		$terms = SearchTerms::parse( $query );
		if ( ! $terms ) {
			return array(
				'mixlists' => array(),
				'artists'  => array(),
				'albums'   => array(),
				'songs'    => array(),
				'genres'   => array(),
				'labels'   => array(),
			);
		}
		$whole = implode( ' ', $terms );
		$limit = self::LIMIT;

		// A protected mixlist's excerpt is hidden, so it mustn't be searchable either (a match would reveal its words).
		list( $where, $args ) = $this->match_all( $terms, array( 'p.post_title', "IF(p.post_password = '', p.post_excerpt, '')" ) );
		$mixlists             = $this->rows(
			"SELECT p.ID AS id, p.post_name AS slug, p.post_title AS title, mx.is_mixlist
			{$this->from_mixlists()}
			WHERE {$where} {$filter->sql()}
			ORDER BY (p.post_title = %s) DESC, mx.sequence ASC LIMIT {$limit}",
			array_merge( $args, array( $whole ) )
		);

		list( $where, $args ) = $this->match_all( $terms, array( 'ar.name' ) );
		$artists              = $this->rows(
			"SELECT ar.id, ar.name, ar.image_url, COUNT(DISTINCT ms.mixlist_id) AS mixlist_count
			FROM {$this->t['artists']} ar
			JOIN {$this->t['songs']} s ON s.artist_id = ar.id
			JOIN {$this->t['mixlist_songs']} ms ON ms.song_id = s.id
			{$this->join_mixlist()}
			WHERE {$where} {$filter->sql()}
			GROUP BY ar.id
			ORDER BY (ar.name = %s) DESC, mixlist_count DESC, ar.name ASC LIMIT {$limit}",
			array_merge( $args, array( $whole ) )
		);

		list( $where, $args ) = $this->match_all( $terms, array( 'al.name', 'ar.name' ), 'al.release_date' );
		$albums               = $this->rows(
			"SELECT al.id, al.name, al.release_date, al.cover_image_url, ar.id AS artist_id, ar.name AS artist_name
			FROM {$this->t['albums']} al
			JOIN {$this->t['artists']} ar ON ar.id = al.artist_id
			WHERE {$where}
			AND EXISTS (
				SELECT 1 FROM {$this->t['songs']} s
				JOIN {$this->t['mixlist_songs']} ms ON ms.song_id = s.id
				{$this->join_mixlist()}
				WHERE s.album_id = al.id {$filter->sql()}
			)
			ORDER BY (al.name = %s) DESC, al.release_date ASC LIMIT {$limit}",
			array_merge( $args, array( $whole ) )
		);

		// Most terms in the title first: "gone kanye" ranks "Gone" above
		// every other Kanye West song.
		list( $where, $args )    = $this->match_all( $terms, array( 's.name', 's.artists_display', 'al.name' ) );
		list( $hits, $hit_args ) = $this->count_matches( $terms, 's.name' );
		$songs                   = $this->rows(
			"SELECT s.id, s.name, s.artists_display AS artists, al.id AS album_id, al.name AS album_name,
				al.cover_image_url, COUNT(DISTINCT ms.mixlist_id) AS mixlist_count, {$hits} AS title_hits
			FROM {$this->t['songs']} s
			JOIN {$this->t['albums']} al ON al.id = s.album_id
			JOIN {$this->t['mixlist_songs']} ms ON ms.song_id = s.id
			{$this->join_mixlist()}
			WHERE {$where} {$filter->sql()}
			GROUP BY s.id
			ORDER BY (s.name = %s) DESC, title_hits DESC, mixlist_count DESC, s.name ASC LIMIT {$limit}",
			array_merge( $hit_args, $args, array( $whole ) )
		);

		list( $where, $args ) = $this->match_all( $terms, array( 'g.genre' ) );
		$genres               = $this->rows(
			"SELECT g.genre AS name, COUNT(DISTINCT g.artist_id) AS artist_count
			FROM {$this->t['artist_genres']} g
			JOIN {$this->t['songs']} s ON s.artist_id = g.artist_id
			JOIN {$this->t['mixlist_songs']} ms ON ms.song_id = s.id
			{$this->join_mixlist()}
			WHERE {$where} {$filter->sql()}
			GROUP BY g.genre
			ORDER BY g.genre ASC LIMIT {$limit}",
			$args
		);

		list( $where, $args ) = $this->match_all( $terms, array( 'al.record_label' ) );
		$labels               = $this->rows(
			"SELECT al.record_label AS name, COUNT(DISTINCT al.id) AS album_count
			FROM {$this->t['albums']} al
			JOIN {$this->t['songs']} s ON s.album_id = al.id
			JOIN {$this->t['mixlist_songs']} ms ON ms.song_id = s.id
			{$this->join_mixlist()}
			WHERE {$where} {$filter->sql()}
			GROUP BY al.record_label
			ORDER BY al.record_label ASC LIMIT {$limit}",
			$args
		);

		return array(
			'mixlists' => array_map( static fn( $r ) => self::cast( $r, array( 'id' ), array( 'is_mixlist' ) ), $mixlists ),
			'artists'  => array_map( static fn( $r ) => self::with_slug( self::cast( $r, array( 'id', 'mixlist_count' ) ) ), $artists ),
			'albums'   => array_map( static fn( $r ) => AlbumRepository::album_slugs( self::cast( $r, array( 'id', 'artist_id' ) ) ), $albums ),
			'songs'    => array_map(
				static function ( array $r ): array {
					unset( $r['title_hits'] );
					return self::with_slug( self::cast( $r, array( 'id', 'album_id', 'mixlist_count' ) ) );
				},
				$songs
			),
			'genres'   => array_map( static fn( $r ) => self::with_name_slug( self::cast( $r, array( 'artist_count' ) ) ), $genres ),
			'labels'   => array_map( static fn( $r ) => self::with_name_slug( self::cast( $r, array( 'album_count' ) ) ), $labels ),
		);
	}

	/**
	 * WHERE clause requiring every term in at least one of $columns:
	 * `(a LIKE t1 OR b LIKE t1) AND (a LIKE t2 OR b LIKE t2)`.
	 *
	 * @param string[]    $terms       Search terms.
	 * @param string[]    $columns     Columns any term may match.
	 * @param string|null $year_column Date column a four-digit term may match by year.
	 * @return array{0:string,1:string[]} SQL with %s placeholders, and their values.
	 */
	private function match_all( array $terms, array $columns, ?string $year_column = null ): array {
		$clauses = array();
		$args    = array();
		foreach ( $terms as $term ) {
			$any = array();
			foreach ( $columns as $column ) {
				$any[]  = "{$column} LIKE %s";
				$args[] = '%' . $this->db->esc_like( $term ) . '%';
			}
			if ( $year_column && preg_match( '/^\d{4}$/', $term ) ) {
				$any[]  = "{$year_column} LIKE %s";
				$args[] = $term . '%';
			}
			$clauses[] = '(' . implode( ' OR ', $any ) . ')';
		}
		return array( implode( ' AND ', $clauses ), $args );
	}

	/**
	 * SQL expression counting how many terms $column contains.
	 *
	 * @param string[] $terms  Search terms.
	 * @param string   $column Column.
	 * @return array{0:string,1:string[]} SQL with %s placeholders, and their values.
	 */
	private function count_matches( array $terms, string $column ): array {
		$parts = array_fill( 0, count( $terms ), "({$column} LIKE %s)" );
		$args  = array_map( fn( string $term ): string => '%' . $this->db->esc_like( $term ) . '%', $terms );
		return array( '(' . implode( ' + ', $parts ) . ')', $args );
	}
}

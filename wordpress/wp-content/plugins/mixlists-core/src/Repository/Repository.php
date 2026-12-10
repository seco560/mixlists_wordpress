<?php
/**
 * Shared helpers for the read-model repositories.
 *
 * @package Mixlists
 */

namespace Mixlists\Repository;

use Mixlists\Support\Slug;
use Mixlists\Support\Tables;

defined( 'ABSPATH' ) || exit;

/**
 * Repositories hold all SQL; REST controllers only validate and shape.
 * Every user-supplied value goes through $wpdb->prepare(); table names come
 * from {@see Tables} and the filter from a closed enum.
 */
abstract class Repository {

	/**
	 * WordPress database handle.
	 *
	 * @var \wpdb
	 */
	protected \wpdb $db;

	/**
	 * Table names, resolved once per instance.
	 *
	 * @var array<string,string>
	 */
	protected array $t;

	/**
	 * Constructor.
	 *
	 * @param \wpdb|null $db Optional handle (tests); defaults to the global.
	 */
	public function __construct( ?\wpdb $db = null ) {
		global $wpdb;
		$this->db = $db ?? $wpdb;
		$this->t  = array(
			'artists'        => Tables::artists(),
			'artist_genres'  => Tables::artist_genres(),
			'albums'         => Tables::albums(),
			'songs'          => Tables::songs(),
			'audio_features' => Tables::audio_features(),
			'mixlists'       => Tables::mixlists(),
			'mixlist_songs'  => Tables::mixlist_songs(),
			'posts'          => $this->db->posts,
		);
	}

	/**
	 * FROM clause for published mixlists: the side table as `mx` (sequence,
	 * filter flag) and its post as `p` (title, slug, story).
	 */
	protected function from_mixlists(): string {
		return "FROM {$this->t['mixlists']} mx
			JOIN {$this->t['posts']} p ON p.ID = mx.post_id AND p.post_status = 'publish'";
	}

	/**
	 * Joins an appearance alias ($ms) to its published mixlist: the side
	 * table as `mx` (for the filter) and the post as `p` (for the title).
	 *
	 * @param string $ms Alias of the mixlist_songs table already in the query.
	 */
	protected function join_mixlist( string $ms = 'ms' ): string {
		return "JOIN {$this->t['mixlists']} mx ON mx.post_id = {$ms}.mixlist_id
			JOIN {$this->t['posts']} p ON p.ID = mx.post_id AND p.post_status = 'publish'";
	}

	/**
	 * SELECT columns for a mixlist reference; pair with {@see mixlist_ref()}.
	 */
	protected function mixlist_columns(): string {
		return 'p.ID AS mixlist_id, p.post_name AS mixlist_slug, p.post_title AS mixlist_title';
	}

	/**
	 * A mixlist reference as the API returns it everywhere: enough to link to it.
	 *
	 * @param array<string,mixed> $row Row selected with {@see mixlist_columns()}.
	 * @return array{id:int,slug:string,title:string}
	 */
	protected static function mixlist_ref( array $row ): array {
		return array(
			'id'    => (int) $row['mixlist_id'],
			'slug'  => $row['mixlist_slug'],
			'title' => $row['mixlist_title'],
		);
	}

	/**
	 * "{id}-{name}" slug for an artist or album; see {@see Slug::with_id()}.
	 *
	 * @param int|string  $id   Id (MySQL returns it as a string).
	 * @param string|null $name Name.
	 */
	protected static function id_slug( $id, ?string $name ): string {
		return Slug::with_id( (int) $id, sanitize_title( (string) $name ) );
	}

	/**
	 * Adds an "{id}-{name}" slug to a row, right after the name column.
	 *
	 * @param array<string,mixed> $row  Row.
	 * @param string              $id   Id column.
	 * @param string              $name Name column.
	 * @param string              $key  Key for the slug.
	 * @return array<string,mixed>
	 */
	protected static function with_slug( array $row, string $id = 'id', string $name = 'name', string $key = 'slug' ): array {
		$at = (int) array_search( $name, array_keys( $row ), true ) + 1;
		return array_slice( $row, 0, $at, true )
			+ array( $key => self::id_slug( $row[ $id ], $row[ $name ] ) )
			+ array_slice( $row, $at, null, true );
	}

	/**
	 * URL slug for a record label or genre: the sanitized name ("big-scary-monsters").
	 * A name with nothing sluggable keeps itself, so it still has a URL.
	 *
	 * @param string $name Name.
	 */
	protected static function name_slug( string $name ): string {
		$slug = sanitize_title( $name );
		return '' === $slug ? $name : $slug;
	}

	/**
	 * Adds a label/genre `slug` right after the `name` column.
	 *
	 * @param array<string,mixed> $row Row with a name column.
	 * @return array<string,mixed>
	 */
	protected static function with_name_slug( array $row ): array {
		return array(
			'name' => $row['name'],
			'slug' => self::name_slug( $row['name'] ),
		) + $row;
	}

	/**
	 * Every name in $names whose slug is $wanted (a slug, or an old name URL).
	 *
	 * @param string[] $names  Known names.
	 * @param string   $wanted Requested slug.
	 * @return string[]
	 */
	protected static function names_for_slug( array $names, string $wanted ): array {
		return Slug::names_matching( $names, $wanted, 'sanitize_title' );
	}

	/**
	 * Comma-separated %s placeholders for an IN () list.
	 *
	 * @param string[] $values Values.
	 */
	protected static function string_placeholders( array $values ): string {
		return implode( ',', array_fill( 0, count( $values ), '%s' ) );
	}

	/**
	 * Runs a prepared query (when $args is non-empty) and returns assoc rows.
	 *
	 * @param string $sql  SQL with %d/%s placeholders.
	 * @param array  $args Placeholder values.
	 * @return array<int,array<string,mixed>>
	 */
	protected function rows( string $sql, array $args = array() ): array {
		$query = $args ? $this->db->prepare( $sql, ...$args ) : $sql;
		return $this->db->get_results( $query, ARRAY_A ) ?? array();
	}

	/**
	 * Like {@see rows()} but returns the first row or null.
	 *
	 * @param string $sql  SQL.
	 * @param array  $args Placeholder values.
	 * @return array<string,mixed>|null
	 */
	protected function row( string $sql, array $args = array() ): ?array {
		return $this->rows( $sql, $args )[0] ?? null;
	}

	/**
	 * Comma-separated %d placeholders for an IN () list.
	 *
	 * @param int[] $ids Ids.
	 */
	protected static function id_placeholders( array $ids ): string {
		return implode( ',', array_fill( 0, count( $ids ), '%d' ) );
	}

	/**
	 * Casts numeric-string columns that MySQL returns to ints/floats/bools.
	 *
	 * @param array<string,mixed> $row   Row.
	 * @param string[]            $ints  Int columns.
	 * @param string[]            $bools Bool (tinyint) columns.
	 * @return array<string,mixed>
	 */
	protected static function cast( array $row, array $ints = array(), array $bools = array() ): array {
		foreach ( $ints as $key ) {
			if ( array_key_exists( $key, $row ) ) {
				$row[ $key ] = self::int_or_null( $row[ $key ] );
			}
		}
		foreach ( $bools as $key ) {
			if ( array_key_exists( $key, $row ) ) {
				$row[ $key ] = self::bool_or_null( $row[ $key ] );
			}
		}
		return $row;
	}

	/**
	 * MySQL returns numbers as strings; NULL stays null.
	 *
	 * @param mixed $value Column value.
	 */
	protected static function int_or_null( mixed $value ): ?int {
		return null === $value ? null : (int) $value;
	}

	/**
	 * Decimal column as float; NULL stays null.
	 *
	 * @param mixed $value Column value.
	 */
	protected static function float_or_null( mixed $value ): ?float {
		return null === $value ? null : (float) $value;
	}

	/**
	 * Converts tinyint(1) to bool ("0" is truthy in PHP, hence the int cast); NULL stays null.
	 *
	 * @param mixed $value Column value.
	 */
	protected static function bool_or_null( mixed $value ): ?bool {
		return null === $value ? null : (bool) (int) $value;
	}

	/**
	 * Converts a GMT MySQL datetime to ISO 8601 (or null).
	 *
	 * @param string|null $value 'Y-m-d H:i:s' in UTC.
	 */
	protected static function iso( ?string $value ): ?string {
		if ( null === $value || '' === $value || '0000-00-00 00:00:00' === $value ) {
			return null;
		}
		return str_replace( ' ', 'T', $value ) . 'Z';
	}

	/**
	 * Groups "one row per (entity, mixlist)" results into entities with a
	 * `mixlists` list, preserving first-seen order.
	 *
	 * @param array<int,array<string,mixed>> $rows       Joined rows.
	 * @param string                         $id_key     Entity id column.
	 * @param callable                       $make_item  Builds the entity from its first row.
	 * @return array<int,array<string,mixed>>
	 */
	protected static function group_mixlists( array $rows, string $id_key, callable $make_item ): array {
		$items = array();
		foreach ( $rows as $row ) {
			$id = (int) $row[ $id_key ];
			if ( ! isset( $items[ $id ] ) ) {
				$items[ $id ]             = $make_item( $row );
				$items[ $id ]['mixlists'] = array();
			}
			$items[ $id ]['mixlists'][] = self::mixlist_ref( $row ) + array( 'date_added' => self::iso( $row['date_added'] ?? null ) );
		}
		return array_values( $items );
	}
}

<?php
/**
 * The app-wide mixlist/playlist filter.
 *
 * @package Mixlists
 */

namespace Mixlists\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Which playlists a query counts: all, curated mixlists only, or plain
 * (non-mixlist) playlists only. Filtering drops entities with no qualifying
 * appearance from lists, but never hides an entity requested by id.
 */
enum MixlistFilter: string {

	case All       = 'all';
	case Mixlists  = 'mixlists';
	case Playlists = 'playlists';

	/**
	 * SQL condition on the `ml_mixlists` alias. A closed enum, so
	 * interpolating the literal is safe.
	 *
	 * @param string $alias Alias of the joined mixlists side table.
	 */
	public function sql( string $alias = 'mx' ): string {
		// phpcs:ignore PHPCompatibility.Variables.ForbiddenThisUseContexts -- enum method, not a plain function.
		return match ( $this ) {
			self::All       => '',
			self::Mixlists  => "AND {$alias}.is_mixlist = 1",
			self::Playlists => "AND {$alias}.is_mixlist = 0",
		};
	}

	/**
	 * The filter to number and page through an item under: this one if it
	 * includes the item, otherwise the item's own kind. A mixlist opened
	 * while browsing other playlists is still "Mixlist #1", next to mixlists.
	 *
	 * @param bool $is_mixlist Whether the item is a curated mixlist.
	 */
	public function containing( bool $is_mixlist ): self {
		// Under a one-kind filter, the item's own kind is that filter when it's included.
		// phpcs:ignore PHPCompatibility.Variables.ForbiddenThisUseContexts -- enum method, not a plain function.
		return self::All === $this ? self::All : ( $is_mixlist ? self::Mixlists : self::Playlists );
	}

	/**
	 * Every value, for REST `enum` validation.
	 *
	 * @return string[]
	 */
	public static function values(): array {
		return array_map( static fn( self $f ) => $f->value, self::cases() );
	}
}

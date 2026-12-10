<?php
/**
 * Catalogue pages in core's XML sitemap.
 *
 * @package Mixlists
 */

namespace Mixlists\Sitemaps;

use Mixlists\Repository\AlbumRepository;
use Mixlists\Repository\ArtistRepository;
use Mixlists\Repository\MixlistFilter;
use Mixlists\Repository\SongRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Adds the Angular-routed catalogue pages (/artists/2-joyce-manor, /albums/…,
 * /songs/…, /genres/…, /labels/…) to /wp-sitemap.xml, next to the pages and
 * mixlists core already lists. WordPress doesn't know these URLs: they're
 * rows in the plugin's tables, not posts. Everything on any playlist is
 * listed (the "all" filter), from the same cached lists the API serves.
 */
class CatalogueSitemap extends \WP_Sitemaps_Provider {

	/**
	 * URLs per sitemap page (core's default).
	 */
	private const PER_PAGE = 2000;

	/**
	 * Sets the provider name, which appears in the sitemap URLs.
	 */
	public function __construct() {
		$this->name        = 'mixlists';
		$this->object_type = 'mixlists';
	}

	/**
	 * Registers the provider with core.
	 */
	public static function register(): void {
		add_action(
			'init',
			static function (): void {
				if ( wp_sitemaps_get_server()->sitemaps_enabled() ) {
					wp_register_sitemap_provider( 'mixlists', new self() );
				}
			}
		);
	}

	/**
	 * One sitemap per kind of page.
	 *
	 * @return array<string,object>
	 */
	public function get_object_subtypes() {
		$subtypes = array();
		foreach ( array( 'artists', 'albums', 'songs', 'genres', 'labels' ) as $name ) {
			$subtypes[ $name ] = (object) array( 'name' => $name );
		}
		return $subtypes;
	}

	/**
	 * URLs on one sitemap page.
	 *
	 * @param int    $page_num       1-based page.
	 * @param string $object_subtype artists, albums, songs, genres or labels.
	 * @return array<int,array{loc:string}>
	 */
	public function get_url_list( $page_num, $object_subtype = '' ) {
		$slugs = 'songs' === $object_subtype
			? array_column( ( new SongRepository() )->paginate( MixlistFilter::All, (int) $page_num, self::PER_PAGE )['items'], 'slug' )
			: array_slice( $this->slugs( $object_subtype ), ( (int) $page_num - 1 ) * self::PER_PAGE, self::PER_PAGE );
		return array_map(
			static fn( string $slug ): array => array(
				// Genre and label slugs can hold %-encoded non-Latin letters; normalise the encoding.
				'loc' => home_url( "/{$object_subtype}/" . rawurlencode( rawurldecode( $slug ) ) ),
			),
			$slugs
		);
	}

	/**
	 * Number of sitemap pages for a kind.
	 *
	 * @param string $object_subtype artists, albums, songs, genres or labels.
	 */
	public function get_max_num_pages( $object_subtype = '' ) {
		$total = 'songs' === $object_subtype
			? ( new SongRepository() )->paginate( MixlistFilter::All, 1, 1 )['total']
			: count( $this->slugs( $object_subtype ) );
		return (int) ceil( $total / self::PER_PAGE );
	}

	/**
	 * Every slug of a non-song kind.
	 *
	 * @param string $object_subtype artists, albums, genres or labels.
	 * @return string[]
	 */
	private function slugs( string $object_subtype ): array {
		$rows = match ( $object_subtype ) {
			'artists' => ( new ArtistRepository() )->all( MixlistFilter::All ),
			'albums'  => ( new AlbumRepository() )->all( MixlistFilter::All ),
			'genres'  => ( new ArtistRepository() )->genres( MixlistFilter::All ),
			'labels'  => ( new AlbumRepository() )->labels( MixlistFilter::All ),
			default   => array(),
		};
		return array_column( $rows ?? array(), 'slug' );
	}
}

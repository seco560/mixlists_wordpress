<?php
/**
 * /search route.
 *
 * @package Mixlists
 */

namespace Mixlists\Rest;

use Mixlists\Repository\SearchRepository;

defined( 'ABSPATH' ) || exit;

/**
 * GET /search?q=   grouped results across every entity type.
 */
class SearchController extends Controller {

	/**
	 * Resource base.
	 *
	 * @var string
	 */
	protected $rest_base = 'search';

	/**
	 * Repository.
	 *
	 * @var SearchRepository
	 */
	private SearchRepository $repository;

	/**
	 * Constructor.
	 *
	 * @param SearchRepository|null $repository Optional repository (tests).
	 */
	public function __construct( ?SearchRepository $repository = null ) {
		$this->repository = $repository ?? new SearchRepository();
	}

	/**
	 * Registers routes.
	 */
	public function register_routes(): void {
		$this->read_route(
			'/' . $this->rest_base,
			'get_items',
			array(
				'q'      => array(
					'description'       => __( 'Search text.', 'mixlists-core' ),
					'type'              => 'string',
					'required'          => true,
					'minLength'         => 1,
					'maxLength'         => 100,
					'sanitize_callback' => 'sanitize_text_field',
					// A custom sanitizer replaces the default schema check, so ask for it back.
					'validate_callback' => 'rest_validate_request_arg',
				),
				'filter' => $this->filter_arg(),
			)
		);
	}

	/**
	 * Schema title.
	 */
	protected function schema_title(): string {
		return 'search-results';
	}

	/**
	 * Results grouped by kind, each group capped.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	protected function schema_properties(): array {
		return array(
			'mixlists' => self::list_of( __( 'Mixlists whose title or description matches.', 'mixlists-core' ), self::mixlist_ref_properties() ),
			'artists'  => self::prop( 'array', __( 'Matching artists.', 'mixlists-core' ) ),
			'albums'   => self::prop( 'array', __( 'Matching albums; a four-digit query also matches the release year.', 'mixlists-core' ) ),
			'songs'    => self::prop( 'array', __( 'Matching songs.', 'mixlists-core' ) ),
			'genres'   => self::prop( 'array', __( 'Matching genres with artist counts.', 'mixlists-core' ) ),
			'labels'   => self::prop( 'array', __( 'Matching record labels with album counts.', 'mixlists-core' ) ),
		);
	}

	/**
	 * Searches.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function get_items( $request ) {
		return rest_ensure_response(
			$this->repository->search( (string) $request['q'], $this->filter_from( $request ) )
		);
	}
}

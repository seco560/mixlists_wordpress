<?php
/**
 * /albums and /labels routes.
 *
 * @package Mixlists
 */

namespace Mixlists\Rest;

use Mixlists\Repository\AlbumRepository;

defined( 'ABSPATH' ) || exit;

/**
 * GET /albums[?label=]   list
 * GET /albums/{id}       detail
 * GET /labels            record label index with album counts
 */
class AlbumsController extends Controller {

	/**
	 * Resource base.
	 *
	 * @var string
	 */
	protected $rest_base = 'albums';

	/**
	 * Repository.
	 *
	 * @var AlbumRepository
	 */
	private AlbumRepository $repository;

	/**
	 * Constructor.
	 *
	 * @param AlbumRepository|null $repository Optional repository (tests).
	 */
	public function __construct( ?AlbumRepository $repository = null ) {
		$this->repository = $repository ?? new AlbumRepository();
	}

	/**
	 * Registers routes.
	 */
	public function register_routes(): void {
		$this->read_route(
			'/' . $this->rest_base,
			'get_items',
			array(
				'filter' => $this->filter_arg(),
				'label'  => array(
					'description'       => __( 'Only albums on this record label: its slug, or its name.', 'mixlists-core' ),
					'type'              => 'string',
					'maxLength'         => 255,
					'sanitize_callback' => 'sanitize_text_field',
					// A custom sanitizer replaces the default schema check, so ask for it back.
					'validate_callback' => 'rest_validate_request_arg',
				),
			)
		);
		$this->read_route(
			'/' . $this->rest_base . '/(?P<id>\d+)',
			'get_item',
			array(
				'id'     => $this->id_arg(),
				'filter' => $this->filter_arg(),
			)
		);
		$this->read_route( '/labels', 'get_labels', array( 'filter' => $this->filter_arg() ), false );
	}

	/**
	 * Schema title.
	 */
	protected function schema_title(): string {
		return 'album';
	}

	/**
	 * An album as GET /albums/{id} returns it; the list has song_count instead of songs.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	protected function schema_properties(): array {
		return array(
			'id'                => self::prop( 'integer', __( 'Album ID.', 'mixlists-core' ) ),
			'name'              => self::prop( 'string', __( 'Name.', 'mixlists-core' ) ),
			'slug'              => self::prop( 'string', __( 'URL slug, "{id}-{name}" (names repeat, so the id leads).', 'mixlists-core' ) ),
			'release_date'      => self::prop( array( 'string', 'null' ), __( 'Release date as Spotify gives it: YYYY, YYYY-MM or YYYY-MM-DD.', 'mixlists-core' ) ),
			'cover_image_url'   => self::prop( array( 'string', 'null' ), __( 'Cover art.', 'mixlists-core' ), array( 'format' => 'uri' ) ),
			'record_label'      => self::prop( array( 'string', 'null' ), __( 'Record label.', 'mixlists-core' ) ),
			'record_label_slug' => self::prop( array( 'string', 'null' ), __( 'Record label URL slug, the sanitized name: /labels/{slug}.', 'mixlists-core' ) ),
			'spotify_uri'       => self::prop( 'string', __( 'Spotify URI (detail only).', 'mixlists-core' ) ),
			'artist_id'         => self::prop( 'integer', __( 'Album artist ID.', 'mixlists-core' ) ),
			'artist_name'       => self::prop( 'string', __( 'Album artist name.', 'mixlists-core' ) ),
			'artist_slug'       => self::prop( 'string', __( 'Album artist URL slug.', 'mixlists-core' ) ),
			'song_count'        => self::prop( 'integer', __( 'Featured songs (list only).', 'mixlists-core' ) ),
			'songs'             => self::prop( 'array', __( 'Featured songs in track order with their mixlists (detail only).', 'mixlists-core' ) ),
		);
	}

	/**
	 * Lists albums.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error 404 for an unknown label.
	 */
	public function get_items( $request ) {
		$label = $request->get_param( 'label' );
		return $this->item_or_404(
			$this->repository->all( $this->filter_from( $request ), $label ? (string) $label : null ),
			__( 'Record label', 'mixlists-core' )
		);
	}

	/**
	 * One album.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_item( $request ) {
		return $this->item_or_404(
			$this->repository->find( (int) $request['id'], $this->filter_from( $request ) ),
			__( 'Album', 'mixlists-core' )
		);
	}

	/**
	 * Label index.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function get_labels( $request ) {
		return rest_ensure_response( $this->repository->labels( $this->filter_from( $request ) ) );
	}
}

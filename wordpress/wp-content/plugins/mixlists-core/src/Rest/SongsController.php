<?php
/**
 * /songs routes.
 *
 * @package Mixlists
 */

namespace Mixlists\Rest;

use Mixlists\Repository\SongRepository;

defined( 'ABSPATH' ) || exit;

/**
 * GET /songs        paginated list (X-WP-Total / X-WP-TotalPages headers, like core)
 * GET /songs/{id}   detail
 */
class SongsController extends Controller {

	/**
	 * Resource base.
	 *
	 * @var string
	 */
	protected $rest_base = 'songs';

	/**
	 * Repository.
	 *
	 * @var SongRepository
	 */
	private SongRepository $repository;

	/**
	 * Constructor.
	 *
	 * @param SongRepository|null $repository Optional repository (tests).
	 */
	public function __construct( ?SongRepository $repository = null ) {
		$this->repository = $repository ?? new SongRepository();
	}

	/**
	 * Registers routes.
	 */
	public function register_routes(): void {
		$this->read_route( '/' . $this->rest_base, 'get_items', $this->get_collection_params() );
		$this->read_route(
			'/' . $this->rest_base . '/(?P<id>\d+)',
			'get_item',
			array(
				'id'     => $this->id_arg(),
				'filter' => $this->filter_arg(),
			)
		);
	}

	/**
	 * Schema title.
	 */
	protected function schema_title(): string {
		return 'song';
	}

	/**
	 * A song as GET /songs/{id} returns it; the list is a summary with mixlist_count.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	protected function schema_properties(): array {
		return array(
			'id'             => self::prop( 'integer', __( 'Song ID.', 'mixlists-core' ) ),
			'name'           => self::prop( 'string', __( 'Title.', 'mixlists-core' ) ),
			'slug'           => self::prop( 'string', __( 'URL slug, "{id}-{name}".', 'mixlists-core' ) ),
			'artists'        => self::prop( 'string', __( 'All credited artists, as displayed.', 'mixlists-core' ) ),
			'artist_id'      => self::prop( 'integer', __( 'Main artist ID (list only; the detail has artist).', 'mixlists-core' ) ),
			'artist_slug'    => self::prop( 'string', __( 'Main artist URL slug (list only).', 'mixlists-core' ) ),
			'spotify_uri'    => self::prop( 'string', __( 'Spotify URI (detail only).', 'mixlists-core' ) ),
			'isrc'           => self::prop( array( 'string', 'null' ), __( 'ISRC (detail only).', 'mixlists-core' ) ),
			'disc_number'    => self::prop( array( 'integer', 'null' ), __( 'Disc number (detail only).', 'mixlists-core' ) ),
			'track_number'   => self::prop( array( 'integer', 'null' ), __( 'Track number (detail only).', 'mixlists-core' ) ),
			'duration_ms'    => self::prop( array( 'integer', 'null' ), __( 'Length in milliseconds.', 'mixlists-core' ) ),
			'explicit'       => self::prop( array( 'boolean', 'null' ), __( 'Explicit lyrics.', 'mixlists-core' ) ),
			'popularity'     => self::prop( array( 'integer', 'null' ), __( 'Spotify popularity, 0-100 (detail only).', 'mixlists-core' ) ),
			'mixlist_count'  => self::prop( 'integer', __( 'Mixlists it is on (list only).', 'mixlists-core' ) ),
			'artist'         => self::prop( 'object', __( 'Main artist (detail only).', 'mixlists-core' ) ),
			'album'          => self::prop( 'object', __( 'Album.', 'mixlists-core' ) ),
			'audio_features' => self::prop( array( 'object', 'null' ), __( 'Spotify audio features, when known (detail only).', 'mixlists-core' ) ),
			'mixlists'       => self::list_of( __( 'Mixlists it is on, with position (detail only).', 'mixlists-core' ), self::mixlist_ref_properties() ),
		);
	}

	/**
	 * Core's page/per_page params plus filter and orderby.
	 *
	 * @return array<string,mixed>
	 */
	public function get_collection_params(): array {
		$params = parent::get_collection_params();
		unset( $params['search'], $params['context'] );
		$params['per_page']['default'] = 50;
		$params['filter']              = $this->filter_arg();
		$params['orderby']             = array(
			'type'    => 'string',
			'enum'    => array( 'name', 'mixlist_count', 'artist' ),
			'default' => 'name',
		);
		return $params;
	}

	/**
	 * Lists one page of songs.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function get_items( $request ) {
		$per_page = (int) $request['per_page'];
		$result   = $this->repository->paginate(
			$this->filter_from( $request ),
			(int) $request['page'],
			$per_page,
			(string) $request['orderby']
		);
		$response = rest_ensure_response( $result['items'] );
		$response->header( 'X-WP-Total', (string) $result['total'] );
		$response->header( 'X-WP-TotalPages', (string) (int) ceil( $result['total'] / max( 1, $per_page ) ) );
		return $response;
	}

	/**
	 * One song.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_item( $request ) {
		return $this->item_or_404(
			$this->repository->find( (int) $request['id'], $this->filter_from( $request ) ),
			__( 'Song', 'mixlists-core' )
		);
	}
}

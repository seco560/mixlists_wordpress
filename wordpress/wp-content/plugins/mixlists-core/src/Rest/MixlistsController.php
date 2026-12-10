<?php
/**
 * /mixlists routes.
 *
 * @package Mixlists
 */

namespace Mixlists\Rest;

use Mixlists\Repository\MixlistRepository;

defined( 'ABSPATH' ) || exit;

/**
 * GET  /mixlists          list (numbered under the filter)
 * GET  /mixlists/{slug}   detail with story, tracks and prev/next
 * POST /mixlists/flags    mark mixlists (requires edit_others_posts)
 */
class MixlistsController extends Controller {

	/**
	 * Resource base.
	 *
	 * @var string
	 */
	protected $rest_base = 'mixlists';

	/**
	 * Repository.
	 *
	 * @var MixlistRepository
	 */
	private MixlistRepository $repository;

	/**
	 * Constructor.
	 *
	 * @param MixlistRepository|null $repository Optional repository (tests).
	 */
	public function __construct( ?MixlistRepository $repository = null ) {
		$this->repository = $repository ?? new MixlistRepository();
	}

	/**
	 * Registers routes.
	 */
	public function register_routes(): void {
		$this->read_route( '/' . $this->rest_base, 'get_items', array( 'filter' => $this->filter_arg() ) );
		$this->read_route(
			'/' . $this->rest_base . '/(?P<slug>[\w%-]+)',
			'get_item',
			array(
				'slug'   => array(
					'description'       => __( 'Mixlist slug: the first words of its title.', 'mixlists-core' ),
					'type'              => 'string',
					'required'          => true,
					'sanitize_callback' => 'sanitize_title',
					// A custom sanitizer replaces the default schema check, so ask for it back.
					'validate_callback' => 'rest_validate_request_arg',
				),
				'filter' => $this->filter_arg(),
			)
		);
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/flags',
			array(
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'update_flags' ),
					'permission_callback' => array( $this, 'update_flags_permissions_check' ),
					'args'                => array(
						'flags' => array(
							'description'          => __( 'Map of mixlist id to whether it is a curated mixlist.', 'mixlists-core' ),
							'type'                 => 'object',
							'required'             => true,
							'additionalProperties' => array( 'type' => 'boolean' ),
						),
					),
				),
			)
		);
	}

	/**
	 * Schema title.
	 */
	protected function schema_title(): string {
		return 'mixlist';
	}

	/**
	 * A mixlist as GET /mixlists/{slug} returns it; the list omits story,
	 * previous/next and tracks, and adds cover_art and track_count.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	protected function schema_properties(): array {
		$ref = array(
			'type'       => array( 'object', 'null' ),
			'properties' => self::mixlist_ref_properties(),
		);
		return self::mixlist_ref_properties() + array(
			'description'  => self::prop( array( 'string', 'null' ), __( 'Short description (the post excerpt).', 'mixlists-core' ) ),
			'date_created' => self::prop( array( 'string', 'null' ), __( 'Creation date, ISO 8601 UTC.', 'mixlists-core' ), array( 'format' => 'date-time' ) ),
			'sequence'     => self::prop( 'integer', __( 'Chronological position in the whole library.', 'mixlists-core' ) ),
			'number'       => self::prop( 'integer', __( '1-based position under the current filter.', 'mixlists-core' ) ),
			'is_mixlist'   => self::prop( 'boolean', __( 'Curated mixlist rather than a plain playlist.', 'mixlists-core' ) ),
			'image_url'    => self::prop( array( 'string', 'null' ), __( 'Cover image.', 'mixlists-core' ), array( 'format' => 'uri' ) ),
			'has_story'    => self::prop( 'boolean', __( 'Whether the mixlist has a write-up.', 'mixlists-core' ) ),
			'story'        => self::prop( array( 'string', 'null' ), __( 'The write-up, rendered to HTML (detail only).', 'mixlists-core' ) ),
			'story_locked' => self::prop( 'boolean', __( 'The mixlist is password-protected and the password has not been entered, so story and description are withheld (detail only).', 'mixlists-core' ) ),
			'previous'     => self::prop( array( 'object', 'null' ), __( 'Previous mixlist under the filter (detail only).', 'mixlists-core' ), $ref ),
			'next'         => self::prop( array( 'object', 'null' ), __( 'Next mixlist under the filter (detail only).', 'mixlists-core' ), $ref ),
			'cover_art'    => self::prop( 'array', __( 'Up to four album cover URLs (list only).', 'mixlists-core' ), array( 'items' => array( 'type' => array( 'string', 'null' ) ) ) ),
			'track_count'  => self::prop( 'integer', __( 'Number of tracks (list only).', 'mixlists-core' ) ),
			'tracks'       => self::list_of(
				__( 'Tracks in playback order, with song, album, audio features and the other mixlists each is on (detail only).', 'mixlists-core' ),
				array(
					'position'       => self::prop( 'integer', __( 'Position in the mixlist.', 'mixlists-core' ) ),
					'date_added'     => self::prop( array( 'string', 'null' ), __( 'When it was added, ISO 8601 UTC.', 'mixlists-core' ) ),
					'song'           => self::prop( 'object', __( 'The song.', 'mixlists-core' ) ),
					'album'          => self::prop( 'object', __( 'Its album.', 'mixlists-core' ) ),
					'audio_features' => self::prop( array( 'object', 'null' ), __( 'Spotify audio features, when known.', 'mixlists-core' ) ),
					'also_on'        => self::list_of( __( 'Other mixlists with this song.', 'mixlists-core' ), self::mixlist_ref_properties() ),
				)
			),
		);
	}

	/**
	 * Lists mixlists.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function get_items( $request ) {
		return rest_ensure_response( $this->repository->all( $this->filter_from( $request ) ) );
	}

	/**
	 * One mixlist.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_item( $request ) {
		return $this->item_or_404(
			$this->repository->find( (string) $request['slug'], $this->filter_from( $request ) ),
			__( 'Mixlist', 'mixlists-core' )
		);
	}

	/**
	 * Only editors (who can edit everyone's posts) may re-classify mixlists.
	 * Cookie-authenticated requests also need a valid X-WP-Nonce header,
	 * which core's REST cookie check enforces before this runs.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function update_flags_permissions_check( $request ) {
		if ( current_user_can( 'edit_others_posts' ) ) {
			return true;
		}
		return new \WP_Error(
			'rest_forbidden',
			__( 'Sorry, you are not allowed to mark mixlists.', 'mixlists-core' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}

	/**
	 * Applies flag changes.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function update_flags( $request ) {
		$flags = array();
		foreach ( (array) $request['flags'] as $id => $is_mixlist ) {
			if ( ctype_digit( (string) $id ) ) {
				$flags[ (int) $id ] = (bool) $is_mixlist;
			}
		}
		return rest_ensure_response( array( 'updated' => $this->repository->set_flags( $flags ) ) );
	}
}

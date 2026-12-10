<?php
/**
 * /artists and /genres routes.
 *
 * @package Mixlists
 */

namespace Mixlists\Rest;

use Mixlists\Repository\ArtistRepository;

defined( 'ABSPATH' ) || exit;

/**
 * GET /artists[?genre=]   list
 * GET /artists/{id}       detail
 * GET /genres             genre index with artist counts
 */
class ArtistsController extends Controller {

	/**
	 * Resource base.
	 *
	 * @var string
	 */
	protected $rest_base = 'artists';

	/**
	 * Repository.
	 *
	 * @var ArtistRepository
	 */
	private ArtistRepository $repository;

	/**
	 * Constructor.
	 *
	 * @param ArtistRepository|null $repository Optional repository (tests).
	 */
	public function __construct( ?ArtistRepository $repository = null ) {
		$this->repository = $repository ?? new ArtistRepository();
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
				'genre'  => array(
					'description'       => __( 'Only artists with this genre: its slug, or its name.', 'mixlists-core' ),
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
		$this->read_route( '/genres', 'get_genres', array( 'filter' => $this->filter_arg() ), false );
	}

	/**
	 * Schema title.
	 */
	protected function schema_title(): string {
		return 'artist';
	}

	/**
	 * An artist as GET /artists/{id} returns it; the list carries the counts
	 * instead of albums, mixlists and songs.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	protected function schema_properties(): array {
		return array(
			'id'                => self::prop( 'integer', __( 'Artist ID.', 'mixlists-core' ) ),
			'name'              => self::prop( 'string', __( 'Name.', 'mixlists-core' ) ),
			'slug'              => self::prop( 'string', __( 'URL slug, "{id}-{name}" (names repeat, so the id leads).', 'mixlists-core' ) ),
			'image_url'         => self::prop( array( 'string', 'null' ), __( 'Photo.', 'mixlists-core' ), array( 'format' => 'uri' ) ),
			'spotify_uri'       => self::prop( 'string', __( 'Spotify URI (detail only).', 'mixlists-core' ) ),
			'genres'            => self::prop(
				'array',
				__( 'Genres (lowercase names) with their URL slugs.', 'mixlists-core' ),
				array(
					'items' => array(
						'type'       => 'object',
						'properties' => array(
							'name' => array( 'type' => 'string' ),
							'slug' => array( 'type' => 'string' ),
						),
					),
				)
			),
			'unique_song_count' => self::prop( 'integer', __( 'Distinct songs on mixlists under the filter.', 'mixlists-core' ) ),
			'appearance_count'  => self::prop( 'integer', __( 'Song appearances, duplicates included.', 'mixlists-core' ) ),
			'mixlist_count'     => self::prop( 'integer', __( 'Mixlists featuring the artist (list only).', 'mixlists-core' ) ),
			'album_count'       => self::prop( 'integer', __( 'Albums with featured songs (list only).', 'mixlists-core' ) ),
			'albums'            => self::prop( 'array', __( 'Albums with featured songs, by release date (detail only).', 'mixlists-core' ) ),
			'mixlists'          => self::list_of( __( 'Mixlists featuring the artist, with the first song (detail only).', 'mixlists-core' ), self::mixlist_ref_properties() ),
			'songs'             => self::prop( 'array', __( 'Featured songs with the mixlists each is on (detail only).', 'mixlists-core' ) ),
			'timeline'          => self::prop(
				'object',
				__( 'The artist on the axis of every mixlist under the filter, oldest first (detail only).', 'mixlists-core' ),
				array(
					'properties' => array(
						'total'  => self::prop( 'integer', __( 'Mixlists on the axis; positions run 1..total.', 'mixlists-core' ) ),
						'years'  => self::prop( 'array', __( 'Position of the first mixlist of each year, for axis labels.', 'mixlists-core' ) ),
						'points' => self::list_of(
							__( 'Mixlists featuring the artist, by position, with the artist\'s songs on each.', 'mixlists-core' ),
							array(
								'position' => self::prop( 'integer', __( '1-based position on the axis (the mixlist\'s number).', 'mixlists-core' ) ),
								'date'     => self::prop( array( 'string', 'null' ), __( 'Mixlist date, ISO 8601 (UTC).', 'mixlists-core' ) ),
								'mixlist'  => self::prop( 'object', __( 'The mixlist: id, slug, title.', 'mixlists-core' ), array( 'properties' => self::mixlist_ref_properties() ) ),
								'songs'    => self::prop( 'array', __( 'The artist\'s songs on it: id, name, slug, cover_image_url.', 'mixlists-core' ) ),
							)
						),
					),
				)
			),
		);
	}

	/**
	 * Lists artists.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error 404 for an unknown genre.
	 */
	public function get_items( $request ) {
		$genre = $request->get_param( 'genre' );
		return $this->item_or_404(
			$this->repository->all( $this->filter_from( $request ), $genre ? (string) $genre : null ),
			__( 'Genre', 'mixlists-core' )
		);
	}

	/**
	 * One artist.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_item( $request ) {
		return $this->item_or_404(
			$this->repository->find( (int) $request['id'], $this->filter_from( $request ) ),
			__( 'Artist', 'mixlists-core' )
		);
	}

	/**
	 * Genre index.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function get_genres( $request ) {
		return rest_ensure_response( $this->repository->genres( $this->filter_from( $request ) ) );
	}
}

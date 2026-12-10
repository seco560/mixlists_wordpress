<?php
/**
 * Base REST controller.
 *
 * @package Mixlists
 */

namespace Mixlists\Rest;

use Mixlists\Repository\MixlistFilter;

defined( 'ABSPATH' ) || exit;

/**
 * Shared argument definitions, schema helpers and route registration. Reads
 * are public; WordPress validates and sanitizes args against these
 * definitions before the callback runs, so callbacks receive clean values.
 *
 * Each controller describes its resource in {@see schema_properties()}.
 * Core serves it on OPTIONS requests and in the namespace index
 * (/wp-json/mixlists/v1), so the API documents itself.
 */
abstract class Controller extends \WP_REST_Controller {

	/**
	 * Route namespace.
	 *
	 * @var string
	 */
	protected $namespace = 'mixlists/v1';

	/**
	 * The `filter` query arg. Defaults to curated mixlists, like the app.
	 *
	 * @return array<string,mixed>
	 */
	protected function filter_arg(): array {
		return array(
			'description' => __( 'Which playlists to count: all, curated mixlists, or plain playlists.', 'mixlists-core' ),
			'type'        => 'string',
			'enum'        => MixlistFilter::values(),
			'default'     => MixlistFilter::Mixlists->value,
		);
	}

	/**
	 * The `id` path arg.
	 *
	 * @return array<string,mixed>
	 */
	protected function id_arg(): array {
		return array(
			'description' => __( 'Unique identifier.', 'mixlists-core' ),
			'type'        => 'integer',
			'minimum'     => 1,
			'required'    => true,
		);
	}

	/**
	 * Reads the validated filter from a request.
	 *
	 * @param \WP_REST_Request $request Request.
	 */
	protected function filter_from( \WP_REST_Request $request ): MixlistFilter {
		return MixlistFilter::from( (string) $request->get_param( 'filter' ) );
	}

	/**
	 * Wraps a found item, or returns a 404 WP_Error.
	 *
	 * @param array<string,mixed>|null $item  Item.
	 * @param string                   $label Entity name for the message.
	 * @return \WP_REST_Response|\WP_Error
	 */
	protected function item_or_404( ?array $item, string $label ) {
		if ( null === $item ) {
			return new \WP_Error(
				'mixlists_not_found',
				/* translators: %s: entity name, e.g. "Artist". */
				sprintf( __( '%s not found.', 'mixlists-core' ), $label ),
				array( 'status' => 404 )
			);
		}
		return rest_ensure_response( $item );
	}

	/**
	 * Reads are public.
	 *
	 * @param \WP_REST_Request $request Request.
	 */
	public function read_permissions_check( $request ): bool {
		return true;
	}

	/**
	 * Registers a public GET route, with the resource schema attached unless
	 * $schema is false (for routes returning a different shape).
	 *
	 * @param string              $route    Route regex, relative to the namespace.
	 * @param string              $callback Method name on this controller.
	 * @param array<string,mixed> $args     Argument definitions.
	 * @param bool                $schema   Attach {@see get_public_item_schema()}.
	 */
	protected function read_route( string $route, string $callback, array $args, bool $schema = true ): void {
		$options = array(
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, $callback ),
				'permission_callback' => array( $this, 'read_permissions_check' ),
				'args'                => $args,
			),
		);
		if ( $schema ) {
			$options['schema'] = array( $this, 'get_public_item_schema' );
		}
		register_rest_route( $this->namespace, $route, $options );
	}

	/**
	 * The resource's JSON Schema, built once (core's caching convention).
	 *
	 * @return array<string,mixed>
	 */
	public function get_item_schema() {
		if ( ! $this->schema ) {
			$this->schema = array(
				'$schema'    => 'http://json-schema.org/draft-04/schema#',
				'title'      => $this->schema_title(),
				'type'       => 'object',
				'properties' => $this->schema_properties(),
			);
		}
		return $this->add_additional_fields_schema( $this->schema );
	}

	/**
	 * Schema title, e.g. "mixlist".
	 */
	abstract protected function schema_title(): string;

	/**
	 * Schema properties of one item, as the detail route returns it.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	abstract protected function schema_properties(): array;

	/**
	 * A read-only schema property.
	 *
	 * @param string|string[]     $type        JSON type(s), e.g. array( 'string', 'null' ).
	 * @param string              $description Description.
	 * @param array<string,mixed> $extra       Extra keywords (items, properties, enum…).
	 * @return array<string,mixed>
	 */
	protected static function prop( $type, string $description, array $extra = array() ): array {
		return array(
			'type'        => $type,
			'description' => $description,
			'readonly'    => true,
		) + $extra;
	}

	/**
	 * Schema of a list of {@see prop()} objects.
	 *
	 * @param string                            $description Description.
	 * @param array<string,array<string,mixed>> $properties  Item properties.
	 * @return array<string,mixed>
	 */
	protected static function list_of( string $description, array $properties ): array {
		return self::prop(
			'array',
			$description,
			array(
				'items' => array(
					'type'       => 'object',
					'properties' => $properties,
				),
			)
		);
	}

	/**
	 * Properties of a mixlist reference ({id, slug, title}), shared by every resource.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	protected static function mixlist_ref_properties(): array {
		return array(
			'id'    => self::prop( 'integer', __( 'Mixlist post ID.', 'mixlists-core' ) ),
			'slug'  => self::prop( 'string', __( 'URL slug: the first six words of the title.', 'mixlists-core' ) ),
			'title' => self::prop( 'string', __( 'Title.', 'mixlists-core' ) ),
		);
	}
}

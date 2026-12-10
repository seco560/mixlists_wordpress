<?php
/**
 * The `mixlist` custom post type: the editorial side of a mixlist.
 *
 * @package Mixlists
 */

namespace Mixlists\PostTypes;

use Mixlists\Repository\MixlistFilter;
use Mixlists\Repository\MixlistRepository;
use Mixlists\Support\Cache;
use Mixlists\Support\Slug;
use Mixlists\Support\Tables;

defined( 'ABSPATH' ) || exit;

/**
 * A mixlist is a post (title, story in the block editor, excerpt as the
 * short description, revisions) plus a row in the `ml_mixlists` side table
 * for the indexed fields the catalogue queries filter and sort on.
 */
final class MixlistPostType {

	public const POST_TYPE = 'mixlist';

	private const NONCE_ACTION = 'mixlists_save_settings';
	private const NONCE_FIELD  = 'mixlists_settings_nonce';

	/** Bump when the rewrite args in register() change, so sites re-flush. */
	private const REWRITE_VERSION = '1';

	public const REWRITE_VERSION_OPTION = 'mixlists_rewrite_version';

	/**
	 * Registers all hooks for the post type.
	 */
	public function register_hooks(): void {
		add_action( 'init', array( $this, 'register' ) );
		add_action( 'add_meta_boxes_' . self::POST_TYPE, array( $this, 'add_meta_box' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( $this, 'save' ), 10, 2 );
		add_action( 'before_delete_post', array( $this, 'delete_catalogue_rows' ) );
		add_filter( 'wp_insert_post_data', array( $this, 'short_slug' ), 10, 2 );
		add_action( 'wp_loaded', array( self::class, 'maybe_flush_rewrite_rules' ) );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( $this, 'admin_columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( $this, 'render_admin_column' ), 10, 2 );
		add_action( 'pre_get_posts', array( $this, 'default_admin_order' ) );
		add_action( 'pre_get_posts', array( $this, 'feed_mixlists' ) );
		add_filter( 'the_author', array( $this, 'feed_author' ) );
	}

	/**
	 * The site's RSS feed (/feed/) lists curated mixlists, newest first.
	 * Core's main feed only knows the `post` type, which this site doesn't
	 * use, so it was empty. Per-mixlist feeds stay off (see register()).
	 *
	 * @param \WP_Query $query Query.
	 */
	public function feed_mixlists( \WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_feed() || $query->is_comment_feed() || $query->get( 'post_type' ) ) {
			return;
		}
		$ids = array_column( ( new MixlistRepository() )->all( MixlistFilter::Mixlists ), 'id' );
		$query->set( 'post_type', self::POST_TYPE );
		$query->set( 'post__in', $ids ? $ids : array( 0 ) );
	}

	/**
	 * Feed items are by the site, not by a WordPress username: the account
	 * that ran the import is nobody's byline, and naming it in public is
	 * half of a login.
	 *
	 * @param string|null $author Display name.
	 */
	public function feed_author( $author ) {
		return is_feed() ? get_bloginfo( 'name' ) : $author;
	}

	/**
	 * Registers the post type. WordPress routes /mixlists/{slug} itself, with
	 * the post type's own rewrite rules, so the URL works under any theme
	 * (single-mixlist.php here, single.php elsewhere), and previews, permalinks,
	 * old-slug redirects and real 404s all come from core. The Angular app
	 * then boots on that page and shows the same URL. Rewrite rules are stored
	 * in the database, so changing these args needs a flush: see
	 * maybe_flush_rewrite_rules().
	 */
	public function register(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'             => array(
					'name'          => __( 'Mixlists', 'mixlists-core' ),
					'singular_name' => __( 'Mixlist', 'mixlists-core' ),
					'add_new_item'  => __( 'Add New Mixlist', 'mixlists-core' ),
					'edit_item'     => __( 'Edit Mixlist', 'mixlists-core' ),
					'all_items'     => __( 'All Mixlists', 'mixlists-core' ),
				),
				'public'             => true,
				'publicly_queryable' => true,
				'rewrite'            => array(
					'slug'       => 'mixlists',
					'with_front' => false, // Ignore any prefix in the site's permalink structure.
					'feeds'      => false, // No per-mixlist RSS: a story has no comments.
					'pages'      => false, // Stories aren't split across pages.
				),
				// No archive: the /mixlists list is an Angular route (the theme serves it).
				'has_archive'        => false,
				'show_in_rest'       => true,
				'menu_icon'          => 'dashicons-playlist-audio',
				'menu_position'      => 5,
				// No 'page-attributes': its "Order" field would look like it sets the sequence, but doesn't.
				'supports'           => array( 'title', 'editor', 'excerpt', 'revisions' ),
			)
		);
	}

	/**
	 * Adds the "Mixlist settings" meta box.
	 */
	public function add_meta_box(): void {
		add_meta_box(
			'mixlists-settings',
			__( 'Mixlist settings', 'mixlists-core' ),
			array( $this, 'render_meta_box' ),
			self::POST_TYPE,
			'side'
		);
	}

	/**
	 * Renders the meta box. Every value is escaped at output time.
	 *
	 * @param \WP_Post $post Current post.
	 */
	public function render_meta_box( \WP_Post $post ): void {
		$row = self::row( $post->ID );
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );
		?>
		<p>
			<label>
				<input type="checkbox" name="mixlists_is_mixlist" value="1" <?php checked( $row['is_mixlist'] ?? 0, 1 ); ?> />
				<?php esc_html_e( 'Curated mixlist (not just an imported playlist)', 'mixlists-core' ); ?>
			</label>
		</p>
		<p>
			<label for="mixlists_image_url"><?php esc_html_e( 'Cover image URL', 'mixlists-core' ); ?></label>
			<input type="url" class="widefat" id="mixlists_image_url" name="mixlists_image_url" value="<?php echo esc_attr( $row['image_url'] ?? '' ); ?>" />
		</p>
		<?php if ( $row ) : ?>
			<p class="description">
				<?php
				/* translators: %d: chronological sequence number. */
				echo esc_html( sprintf( __( 'Chronological sequence: %d', 'mixlists-core' ), (int) $row['sequence'] ) );
				?>
			</p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Persists the side-table row. New mixlists go to the end of the sequence.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 */
	public function save( int $post_id, \WP_Post $post ): void {
		// The importer writes the side table itself (WP_IMPORTING is the core convention for importers).
		if ( defined( 'WP_IMPORTING' ) && WP_IMPORTING ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || 'auto-draft' === $post->post_status ) {
			return;
		}

		global $wpdb;
		$table    = Tables::mixlists();
		$existing = self::row( $post_id );

		if ( ! $existing ) {
			// `sequence` is AUTO_INCREMENT, so MySQL hands out the next number
			// atomically. Reading MAX(sequence) + 1 in PHP raced: two editors
			// saving at once got the same number, the UNIQUE key rejected one
			// insert, and that mixlist silently vanished from the site.
			$wpdb->insert( $table, array( 'post_id' => $post_id ), array( '%d' ) );
			$sequence = (int) $wpdb->insert_id;
			// Mirror it into menu_order, which the admin list sorts by (see default_admin_order()).
			$wpdb->update( $wpdb->posts, array( 'menu_order' => $sequence ), array( 'ID' => $post_id ), array( '%d' ), array( '%d' ) );
			clean_post_cache( $post_id );
		}

		// Only the meta box form carries the nonce; REST/CLI saves skip the field update.
		$nonce = isset( $_POST[ self::NONCE_FIELD ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ) : '';
		if ( $nonce && wp_verify_nonce( $nonce, self::NONCE_ACTION ) && current_user_can( 'edit_post', $post_id ) ) {
			$image_url = isset( $_POST['mixlists_image_url'] ) ? esc_url_raw( wp_unslash( $_POST['mixlists_image_url'] ) ) : '';
			$wpdb->update(
				$table,
				array(
					'is_mixlist' => empty( $_POST['mixlists_is_mixlist'] ) ? 0 : 1,
					'image_url'  => '' === $image_url ? null : $image_url,
				),
				array( 'post_id' => $post_id ),
				array( '%d', '%s' ),
				array( '%d' )
			);
		}

		Cache::flush();
	}

	/**
	 * Removes a mixlist's side-table row and track list when its post is
	 * permanently deleted (there are no FK cascades in WordPress tables).
	 *
	 * @param int $post_id Post ID.
	 */
	public function delete_catalogue_rows( int $post_id ): void {
		if ( self::POST_TYPE !== get_post_type( $post_id ) ) {
			return;
		}
		global $wpdb;
		$wpdb->delete( Tables::mixlist_songs(), array( 'mixlist_id' => $post_id ), array( '%d' ) );
		$wpdb->delete( Tables::mixlists(), array( 'post_id' => $post_id ), array( '%d' ) );
		Cache::flush();
	}

	/**
	 * Generates the slug from the title's first six words. Runs only when no
	 * slug was given (WordPress then derives one from the whole title), so a
	 * slug typed in the editor always wins. The result still goes through
	 * wp_unique_post_slug(), which appends "-2" on a clash.
	 *
	 * @param array<string,mixed> $data    Slashed post fields about to be saved.
	 * @param array<string,mixed> $postarr Raw arguments passed to wp_insert_post().
	 * @return array<string,mixed>
	 */
	public function short_slug( array $data, array $postarr ): array {
		$publishing = ! in_array( $data['post_status'], array( 'draft', 'pending', 'auto-draft' ), true );
		if ( self::POST_TYPE !== $data['post_type'] || ! $publishing || ! empty( $postarr['post_name'] ) ) {
			return $data;
		}
		$slug = Slug::truncate( sanitize_title( wp_unslash( (string) $data['post_title'] ) ) );
		if ( '' !== $slug ) {
			$data['post_name'] = wp_unique_post_slug( $slug, (int) ( $postarr['ID'] ?? 0 ), $data['post_status'], self::POST_TYPE, (int) $data['post_parent'] );
		}
		return $data;
	}

	/**
	 * Rebuilds WordPress's stored rewrite rules once after activation or after
	 * an update that changes them (bump REWRITE_VERSION). Without a flush the
	 * new rules never take effect and every mixlist URL is a 404.
	 *
	 * Runs on `wp_loaded`, after every plugin has registered its rules on
	 * `init`: flushing earlier would rebuild the list without later ones.
	 * A soft flush (false) regenerates the option without rewriting .htaccess.
	 */
	public static function maybe_flush_rewrite_rules(): void {
		if ( get_option( self::REWRITE_VERSION_OPTION ) === self::REWRITE_VERSION ) {
			return;
		}
		flush_rewrite_rules( false );
		update_option( self::REWRITE_VERSION_OPTION, self::REWRITE_VERSION, true );
	}

	/**
	 * Activation: the plugin isn't loaded during that request's `init`, so
	 * its rules can't be flushed yet. Clearing the version makes the next
	 * request flush them.
	 */
	public static function activate(): void {
		delete_option( self::REWRITE_VERSION_OPTION );
	}

	/**
	 * Deactivation: removes the post type's rules, so /mixlists/{slug} stops
	 * resolving to a post that no plugin registers anymore. The post type is
	 * still registered in this request, so it's unregistered first.
	 */
	public static function deactivate(): void {
		unregister_post_type( self::POST_TYPE );
		flush_rewrite_rules( false );
		delete_option( self::REWRITE_VERSION_OPTION );
	}

	/**
	 * Adds admin list columns.
	 *
	 * @param array<string,string> $columns Default columns.
	 * @return array<string,string>
	 */
	public function admin_columns( array $columns ): array {
		$date = $columns['date'] ?? null;
		unset( $columns['date'] );
		$columns['mixlists_sequence'] = __( '#', 'mixlists-core' );
		$columns['mixlists_flag']     = __( 'Mixlist?', 'mixlists-core' );
		$columns['mixlists_tracks']   = __( 'Tracks', 'mixlists-core' );
		$columns['mixlists_story']    = __( 'Story', 'mixlists-core' );
		if ( $date ) {
			$columns['date'] = $date;
		}
		return $columns;
	}

	/**
	 * Renders a custom admin column cell.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post ID.
	 */
	public function render_admin_column( string $column, int $post_id ): void {
		$row = self::row( $post_id );
		switch ( $column ) {
			case 'mixlists_sequence':
				echo esc_html( (string) ( $row['sequence'] ?? '—' ) );
				break;
			case 'mixlists_flag':
				echo ! empty( $row['is_mixlist'] ) ? '✓' : '';
				break;
			case 'mixlists_tracks':
				echo esc_html( (string) ( $this->track_counts()[ $post_id ] ?? 0 ) );
				break;
			case 'mixlists_story':
				echo '' !== trim( (string) get_post_field( 'post_content', $post_id ) ) ? '✓' : '';
				break;
		}
	}

	/**
	 * Track counts for every post on the current admin list page, in one
	 * grouped query instead of a COUNT per row (the "N+1 queries" problem).
	 *
	 * @return array<int,int> Post ID => track count.
	 */
	private function track_counts(): array {
		static $counts = null;
		if ( null === $counts ) {
			global $wpdb, $wp_query;
			$ids    = array_map( 'intval', wp_list_pluck( $wp_query->posts ?? array(), 'ID' ) );
			$counts = array();
			if ( $ids ) {
				$table = Tables::mixlist_songs();
				$rows  = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT mixlist_id, COUNT(*) AS n FROM {$table} WHERE mixlist_id IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ') GROUP BY mixlist_id',
						$ids
					)
				);
				foreach ( $rows as $row ) {
					$counts[ (int) $row->mixlist_id ] = (int) $row->n;
				}
			}
		}
		return $counts;
	}

	/**
	 * Lists mixlists in chronological order in wp-admin unless the user sorted.
	 * menu_order mirrors the sequence (set by the importer).
	 *
	 * @param \WP_Query $query Query being prepared.
	 */
	public function default_admin_order( \WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() || self::POST_TYPE !== $query->get( 'post_type' ) ) {
			return;
		}
		if ( ! $query->get( 'orderby' ) ) {
			$query->set( 'orderby', 'menu_order' );
			$query->set( 'order', 'ASC' );
		}
	}

	/**
	 * The side-table row for a mixlist post, or null.
	 *
	 * @param int $post_id Post ID.
	 * @return array<string,mixed>|null
	 */
	public static function row( int $post_id ): ?array {
		global $wpdb;
		$table = Tables::mixlists();
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE post_id = %d", $post_id ), ARRAY_A );
	}
}

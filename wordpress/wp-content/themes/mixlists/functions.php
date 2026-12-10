<?php
/**
 * Mixlists theme: a thin shell around the Angular single-page app.
 *
 * @package Mixlists
 */

defined( 'ABSPATH' ) || exit;

const MIXLISTS_THEME_MODULE = 'mixlists-app';

/**
 * Top-level paths the Angular router owns. WordPress would 404 them, since
 * no posts or rewrite rules match. Keep in sync with frontend/src/app/app.routes.ts.
 * WordPress Pages (/about) are deliberately not listed: WordPress resolves
 * them itself, so page.php can render them and unknown slugs get a real 404.
 * The same goes for single mixlists (see mixlists_theme_is_app_route()).
 */
const MIXLISTS_THEME_SPA_ROUTES = array( 'mixlists', 'artists', 'albums', 'songs', 'genres', 'labels', 'search' );

// Same separator as the titles Angular sets ("Minor Mix 1 · The Mixlists Project").
add_filter( 'document_title_separator', static fn(): string => '·' );

add_action(
	'after_setup_theme',
	static function (): void {
		add_theme_support( 'title-tag' );
		add_theme_support( 'html5', array( 'script', 'style' ) );
		// Links the feed of new mixlists (see the plugin) from every page.
		add_theme_support( 'automatic-feed-links' );
	}
);

/**
 * The built entry file (main-<hash>.js / styles-<hash>.css), relative to the
 * theme, or null when the app hasn't been built.
 *
 * @param string $name  Bundle name ("main" or "styles").
 * @param string $ext   Extension.
 */
function mixlists_theme_asset( string $name, string $ext ): ?string {
	$matches = glob( get_theme_file_path( "app/{$name}-*.{$ext}" ) );
	return $matches ? 'app/' . basename( $matches[0] ) : null;
}

/**
 * Enqueues the Angular build as an ES module plus its stylesheet. File names
 * are content-hashed, so the version is null: a `?ver=` on the entry module
 * would make the browser load it twice (lazy chunks import it without one),
 * giving two copies of Angular.
 */
add_action(
	'wp_enqueue_scripts',
	static function (): void {
		$main   = mixlists_theme_asset( 'main', 'js' );
		$styles = mixlists_theme_asset( 'styles', 'css' );
		if ( null === $main ) {
			return;
		}
		if ( null !== $styles ) {
			wp_enqueue_style( MIXLISTS_THEME_MODULE, get_theme_file_uri( $styles ), array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- file name is content-hashed.
		}
		if ( mixlists_theme_is_server_only() ) {
			return;
		}
		wp_enqueue_script_module( MIXLISTS_THEME_MODULE, get_theme_file_uri( $main ), array(), null );
	}
);

/**
 * Whether this request must stay server-rendered, without the Angular app:
 * previews (a draft, or unsaved changes to a published mixlist) and any
 * unpublished mixlist an editor opens. WordPress can show those to an editor,
 * but the public REST API rightly can't, so the app would replace the page
 * with "Not found".
 */
function mixlists_theme_is_server_only(): bool {
	return is_preview() || ( is_singular( 'mixlist' ) && 'publish' !== get_post_status() );
}

/*
 * Sets the colour theme before the first paint. ThemeStore does the same once
 * Angular boots, which is too late: a dark-mode visitor would see a flash of
 * the light theme first. Keep the storage key in sync with theme-store.ts.
 */
add_action(
	'wp_head',
	static function (): void {
		wp_print_inline_script_tag(
			"try{var t=localStorage.getItem('mixlists-theme');if(t!=='light'&&t!=='dark'){t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'}document.documentElement.dataset.theme=t}catch(e){}"
		);
	},
	1
);

/**
 * Runtime config for the app, printed as JSON in
 * <script id="wp-script-module-data-mixlists-app">. The REST nonce is only
 * issued to logged-in users; with it, cookie-authenticated writes work.
 */
add_filter(
	'script_module_data_' . MIXLISTS_THEME_MODULE,
	static function ( array $data ): array {
		return array_merge(
			$data,
			array(
				'apiRoot'   => untrailingslashit( esc_url_raw( rest_url( 'mixlists/v1' ) ) ),
				'wpRoot'    => untrailingslashit( esc_url_raw( rest_url( 'wp/v2' ) ) ),
				'basePath'  => trailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ),
				'siteName'  => get_bloginfo( 'name' ),
				'nonce'     => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : null,
				'canEdit'   => current_user_can( 'edit_others_posts' ),
				// Where core's post-password form posts (it sets a cookie, then returns to the page).
				'unlockUrl' => esc_url_raw( site_url( 'wp-login.php?action=postpass', 'login_post' ) ),
			)
		);
	}
);

/**
 * App routes are resolved by Angular, not WordPress: clearing the parsed
 * query vars makes WordPress serve them like the front page (200, no "Page 2"
 * title from `/artists/2` matching the page rewrite). Other unknown paths
 * still 404, and the app shows its own not-found page.
 */
add_filter(
	'request',
	static fn( array $query_vars ): array => mixlists_theme_is_app_route() ? array() : $query_vars
);

/*
 * Stop canonical redirects from "guessing" a post for an app path (e.g.
 * /songs/5 -> some post whose slug starts with "5").
 */
add_filter(
	'redirect_canonical',
	static fn( $redirect_url ) => mixlists_theme_is_app_route() ? false : $redirect_url
);

/**
 * Whether the current request path belongs to the Angular router: its first
 * segment is an app route. A single mixlist (/mixlists/{slug}) is not: it is
 * routed by WordPress itself, through the post type's rewrite rules, so
 * single-mixlist.php renders its story and an unknown slug is a real 404.
 */
function mixlists_theme_is_app_route(): bool {
	$segments = mixlists_theme_path_segments();
	if ( ! $segments || ! in_array( $segments[0], MIXLISTS_THEME_SPA_ROUTES, true ) ) {
		return false;
	}
	return ! ( 'mixlists' === $segments[0] && count( $segments ) > 1 );
}

/**
 * The request path below the home URL, split on "/" and URL-decoded:
 * `/labels/warner-records` gives `[ 'labels', 'warner-records' ]`.
 *
 * @return string[]
 */
function mixlists_theme_path_segments(): array {
	// Not sanitize_text_field(): it strips %XX, mangling /labels/%5BPIAS%5D… Each segment is
	// only compared with route names or handed to the REST API, which sanitizes its own args.
	$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$home_path   = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	$path        = trim( substr( (string) wp_parse_url( $request_uri, PHP_URL_PATH ), strlen( $home_path ) ), '/' );
	return '' === $path ? array() : array_map( 'rawurldecode', explode( '/', $path ) );
}

/*
 * An app URL for something that doesn't exist (/artists/999, /labels/nope,
 * /songs/1/extra) still gets the app shell, which shows its not-found page,
 * but with a 404 status, so search engines and link checkers see it too.
 * The plugin's own API decides, in-process (no HTTP), under the "all" filter
 * so that an item outside the visitor's filter still counts as existing.
 */
add_action(
	'template_redirect',
	static function (): void {
		if ( ! mixlists_theme_is_app_route() ) {
			return;
		}
		$segments = mixlists_theme_path_segments();
		if ( count( $segments ) > 2 ) {
			status_header( 404 );
			return;
		}
		if ( 2 !== count( $segments ) || 'search' === $segments[0] ) {
			return;
		}
		list( $type, $key ) = $segments;
		$request            = match ( $type ) {
			'labels' => new WP_REST_Request( 'GET', '/mixlists/v1/albums' ),
			'genres' => new WP_REST_Request( 'GET', '/mixlists/v1/artists' ),
			default  => new WP_REST_Request( 'GET', "/mixlists/v1/{$type}/" . absint( $key ) ),
		};
		$request->set_query_params(
			array(
				'filter' => 'all',
				'label'  => 'labels' === $type ? $key : null,
				'genre'  => 'genres' === $type ? $key : null,
			)
		);
		if ( rest_do_request( $request )->is_error() ) {
			status_header( 404 );
		}
	}
);

/*
 * The site icon: a Site Icon chosen in wp-admin (Settings → General) wins;
 * otherwise the record icon that ships with the app build. Core does the rest
 * through this one filter: wp_site_icon() prints the icon <link>s in wp_head,
 * and /favicon.ico redirects here instead of to the WordPress logo. That
 * request passes the logo in as $url, so the check is the option, not $url.
 */
add_filter(
	'get_site_icon_url',
	static function ( $url, $size ) {
		if ( get_option( 'site_icon' ) ) {
			return $url;
		}
		$size = (int) $size;
		$file = match ( true ) {
			$size <= 32  => 'icon-32.png',
			180 === $size => 'apple-touch-icon.png',
			$size <= 192 => 'icon-192.png',
			default      => 'icon-512.png',
		};
		return is_file( get_theme_file_path( "app/{$file}" ) ) ? get_theme_file_uri( "app/{$file}" ) : $url;
	},
	10,
	2
);

/*
 * The app needs none of core's front-end emoji or embed scripts.
 * Fewer requests, less main-thread work.
 */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'embed_head', 'print_emoji_detection_script' ); // It tests emoji in a blob: worker, which the CSP below blocks.
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_head', 'wp_oembed_add_host_js' );

/*
 * Head cleanup: no WordPress version (in pages or feeds), and no discovery
 * links for XML-RPC, which Caddy blocks anyway, or for ?p= shortlinks.
 */
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );
add_filter( 'the_generator', '__return_empty_string' );

/*
 * No comments or pingbacks anywhere. The theme has no comment template, so
 * nobody could ever read them. Pages start with comments closed, but one
 * ticked "Allow comments" box would let wp-comments-post.php quietly collect
 * spam that nobody sees.
 */
add_filter( 'comments_open', '__return_false' );
add_filter( 'pings_open', '__return_false' );
add_filter( 'feed_links_show_comments_feed', '__return_false' );

/*
 * Content-Security-Policy for the public pages: a second line of defence if
 * anything ever slips past escaping. Scripts run only from this site or with
 * this response's nonce, which core adds to every inline script it prints
 * (the no-flash script above, speculation rules, the admin bar). Plugins
 * and themes that echo a bare <script> would need to use
 * wp_print_inline_script_tag() instead.
 *
 * Styles allow 'unsafe-inline': Angular injects component styles as <style>
 * elements and core inlines block CSS, and injected CSS can't run code.
 * Images come from anywhere over HTTPS (album art is on Spotify's CDN, the
 * admin bar's avatar on Gravatar). frame-ancestors stops other sites framing
 * the app (clickjacking), except /embed, which exists to be framed.
 * wp-admin and the login page are left to core.
 */

/**
 * This response's CSP nonce: random, and the same for every tag on the page.
 */
function mixlists_theme_csp_nonce(): string {
	static $nonce = null;
	if ( null === $nonce ) {
		$nonce = base64_encode( random_bytes( 18 ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- a CSP nonce, not obfuscation.
	}
	return $nonce;
}

add_filter(
	'wp_inline_script_attributes',
	static fn( array $attributes ): array => $attributes + array( 'nonce' => mixlists_theme_csp_nonce() )
);

add_action(
	'template_redirect',
	static function (): void {
		if ( headers_sent() || is_feed() || is_robots() || get_query_var( 'sitemap' ) || get_query_var( 'sitemap-stylesheet' ) ) {
			return;
		}
		$directives = array(
			"default-src 'self'",
			"script-src 'self' 'nonce-" . mixlists_theme_csp_nonce() . "'",
			"style-src 'self' 'unsafe-inline'",
			"img-src 'self' https: data:",
			"font-src 'self' data:",
			"connect-src 'self'",
			// Embed blocks in a story (YouTube, Spotify…) are iframes.
			"frame-src 'self' https:",
			"object-src 'none'",
			"base-uri 'self'",
			"form-action 'self'",
		);
		if ( ! is_embed() ) {
			$directives[] = "frame-ancestors 'self'";
		}
		if ( is_ssl() ) {
			$directives[] = 'upgrade-insecure-requests';
		}
		header( 'Content-Security-Policy: ' . implode( '; ', $directives ) );
	},
	0
);

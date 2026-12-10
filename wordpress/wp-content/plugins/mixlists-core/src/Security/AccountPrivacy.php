<?php
/**
 * Keeps account names out of public view.
 *
 * @package Mixlists
 */

namespace Mixlists\Security;

defined( 'ABSPATH' ) || exit;

/**
 * A username is half of a login, and core gives it away in four places:
 * the users REST endpoint, author archives (/?author=1 redirects to
 * /author/admin), and the login and lost-password forms, which say whether
 * a name exists. This lives in the plugin, not the theme, so switching
 * themes doesn't switch it off.
 */
final class AccountPrivacy {

	/**
	 * Login failures that would tell an unknown account from a wrong password.
	 */
	private const LOGIN_ERRORS = array( 'invalid_username', 'invalid_email', 'incorrect_password' );

	/**
	 * Registers the hooks.
	 */
	public static function register(): void {
		add_filter( 'rest_endpoints', array( self::class, 'hide_users_endpoints' ) );
		// Before redirect_canonical (10) turns ?author=1 into /author/admin.
		add_action( 'template_redirect', array( self::class, 'author_archives_404' ), 1 );
		// After core's own authenticate handlers (20 and 30).
		add_filter( 'authenticate', array( self::class, 'one_login_error' ), 100 );
		add_action( 'login_form_lostpassword', array( self::class, 'no_password_reset' ) );
		add_action( 'login_form_retrievepassword', array( self::class, 'no_password_reset' ) );
		add_filter( 'lost_password_html_link', '__return_empty_string' );
	}

	/**
	 * Logged-out requests don't get /wp/v2/users. The block editor is logged
	 * in, so it still does.
	 *
	 * @param array<string,mixed> $endpoints Routes.
	 * @return array<string,mixed>
	 */
	public static function hide_users_endpoints( array $endpoints ): array {
		if ( ! is_user_logged_in() ) {
			unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		}
		return $endpoints;
	}

	/**
	 * Nothing links to an author archive (mixlists are by the site), so
	 * they're 404s rather than a page named after the account.
	 */
	public static function author_archives_404(): void {
		if ( is_author() ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
		}
	}

	/**
	 * "Unknown username" and "wrong password" become one message.
	 *
	 * @param \WP_User|\WP_Error|null $user Result so far.
	 * @return \WP_User|\WP_Error|null
	 */
	public static function one_login_error( $user ) {
		if ( is_wp_error( $user ) && array_intersect( $user->get_error_codes(), self::LOGIN_ERRORS ) ) {
			return new \WP_Error(
				'invalid_login',
				sprintf(
					'<strong>%1$s</strong> %2$s',
					esc_html__( 'Error:', 'mixlists-core' ),
					esc_html__( 'The username or password is incorrect.', 'mixlists-core' )
				)
			);
		}
		return $user;
	}

	/**
	 * The server can't send email (see DEPLOY.md), so "Lost your password?"
	 * could never work, and its failure was itself a tell: "the email could
	 * not be sent" for a real account, "there is no account" otherwise.
	 * Passwords are reset with `wp user update` instead. If the site ever
	 * sends mail, remove these hooks (and keep one reply for both cases).
	 */
	public static function no_password_reset(): void {
		wp_safe_redirect( wp_login_url() );
		exit;
	}
}

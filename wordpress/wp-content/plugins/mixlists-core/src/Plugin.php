<?php
/**
 * Wires every component to its WordPress hooks.
 *
 * @package Mixlists
 */

namespace Mixlists;

use Mixlists\Cli\ImportCommand;
use Mixlists\PostTypes\MixlistPostType;
use Mixlists\Rest\AlbumsController;
use Mixlists\Rest\ArtistsController;
use Mixlists\Rest\MixlistsController;
use Mixlists\Rest\SearchController;
use Mixlists\Rest\SongsController;
use Mixlists\Schema\Installer;
use Mixlists\Security\AccountPrivacy;
use Mixlists\Sitemaps\CatalogueSitemap;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin entry point: the only place that calls add_action/add_filter for
 * top-level components, so the hook map can be read in one screen.
 */
final class Plugin {

	/**
	 * Runs on `plugins_loaded`.
	 */
	public static function boot(): void {
		// Applies schema upgrades after a plugin update (activation hooks don't run on update).
		Installer::maybe_upgrade();

		( new MixlistPostType() )->register_hooks();

		add_action( 'rest_api_init', array( self::class, 'register_rest_routes' ) );
		CatalogueSitemap::register();
		AccountPrivacy::register();

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'mixlists', ImportCommand::class );
		}
	}

	/**
	 * Activation hook: creates the tables and queues a rewrite flush.
	 */
	public static function activate(): void {
		Installer::activate();
		MixlistPostType::activate();
	}

	/**
	 * Deactivation hook: removes the mixlist rewrite rules. Data is kept;
	 * uninstall.php is what drops it.
	 */
	public static function deactivate(): void {
		MixlistPostType::deactivate();
	}

	/**
	 * Registers every `mixlists/v1` route.
	 */
	public static function register_rest_routes(): void {
		$controllers = array(
			new MixlistsController(),
			new ArtistsController(),
			new AlbumsController(),
			new SongsController(),
			new SearchController(),
		);
		foreach ( $controllers as $controller ) {
			$controller->register_routes();
		}
	}
}

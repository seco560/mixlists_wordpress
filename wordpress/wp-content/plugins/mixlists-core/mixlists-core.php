<?php
/**
 * Plugin Name:       Mixlists Core
 * Description:       Music catalogue, mixlist post type and REST API for The Mixlists Project.
 * Version:           0.7.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            The Mixlists Project
 * License:           GPL-2.0-or-later
 * Text Domain:       mixlists-core
 *
 * @package Mixlists
 */

defined( 'ABSPATH' ) || exit;

define( 'MIXLISTS_CORE_VERSION', '0.7.0' );
define( 'MIXLISTS_CORE_FILE', __FILE__ );
define( 'MIXLISTS_CORE_DIR', plugin_dir_path( __FILE__ ) );

/*
 * Minimal PSR-4 autoloader for the Mixlists\ namespace -> src/. Composer is
 * only used for dev tooling (PHPUnit, PHPCS), so deploys need no vendor/.
 */
spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = 'Mixlists\\';
		if ( ! str_starts_with( $class_name, $prefix ) ) {
			return;
		}
		$relative = str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) );
		$file     = MIXLISTS_CORE_DIR . 'src/' . $relative . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

register_activation_hook( __FILE__, array( Mixlists\Plugin::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Mixlists\Plugin::class, 'deactivate' ) );

add_action( 'plugins_loaded', array( Mixlists\Plugin::class, 'boot' ) );

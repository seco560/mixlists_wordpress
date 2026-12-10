<?php
/**
 * Runs when the plugin is deleted from wp-admin: drops custom tables and
 * options. Mixlist posts are kept, since they hold hand-written stories.
 *
 * @package Mixlists
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/src/Support/Tables.php';
require_once __DIR__ . '/src/Schema/Installer.php';

Mixlists\Schema\Installer::drop_tables();
delete_option( 'mixlists_cache_version' );
delete_option( Mixlists\Schema\Installer::DB_VERSION_OPTION );
delete_option( 'mixlists_rewrite_version' );

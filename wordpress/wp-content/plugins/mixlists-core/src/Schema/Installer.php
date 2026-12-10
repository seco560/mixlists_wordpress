<?php
/**
 * Custom table schema, applied with dbDelta().
 *
 * @package Mixlists
 */

namespace Mixlists\Schema;

use Mixlists\Support\Tables;

defined( 'ABSPATH' ) || exit;

/**
 * Creates/updates the catalogue tables. dbDelta() diffs the CREATE TABLE
 * statements against the live schema, so bumping DB_VERSION after editing a
 * statement is the whole migration story for additive changes.
 */
final class Installer {

	public const DB_VERSION        = '2';
	public const DB_VERSION_OPTION = 'mixlists_db_version';

	/**
	 * Activation hook.
	 */
	public static function activate(): void {
		self::install();
	}

	/**
	 * Runs on every load; cheap (one autoloaded option read) when up to date.
	 */
	public static function maybe_upgrade(): void {
		if ( get_option( self::DB_VERSION_OPTION ) !== self::DB_VERSION ) {
			self::install();
		}
	}

	/**
	 * Creates or alters all tables to match {@see self::schema()}.
	 */
	public static function install(): void {
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( self::schema() );
		self::migrate();
		update_option( self::DB_VERSION_OPTION, self::DB_VERSION );
	}

	/**
	 * Changes dbDelta() can't make. It compares column types and defaults, not
	 * extras like AUTO_INCREMENT, so v2's auto-numbered `sequence` needs its own
	 * ALTER on sites created at v1. Idempotent: checks before altering.
	 */
	private static function migrate(): void {
		global $wpdb;
		$table = Tables::mixlists();
		// get_row(), not get_var(): get_var() turns an empty EXTRA ('') into
		// null, which would look the same as a missing column.
		$column = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s AND COLUMN_NAME = %s',
				$table,
				'sequence'
			),
			ARRAY_A
		);
		if ( $column && false === stripos( (string) $column['EXTRA'], 'auto_increment' ) ) {
			$wpdb->query( "ALTER TABLE {$table} MODIFY sequence int(10) unsigned NOT NULL AUTO_INCREMENT" );
		}
	}

	/**
	 * The full schema. dbDelta is strict about formatting: one column per
	 * line, two spaces after PRIMARY KEY, and KEY rather than INDEX.
	 *
	 * @return string[]
	 */
	public static function schema(): array {
		global $wpdb;
		$collate = $wpdb->get_charset_collate();

		$artists        = Tables::artists();
		$artist_genres  = Tables::artist_genres();
		$albums         = Tables::albums();
		$songs          = Tables::songs();
		$audio_features = Tables::audio_features();
		$mixlists       = Tables::mixlists();
		$mixlist_songs  = Tables::mixlist_songs();

		return array(
			"CREATE TABLE {$artists} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  spotify_uri varchar(64) DEFAULT NULL,
  name varchar(255) NOT NULL,
  image_url varchar(255) DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY spotify_uri (spotify_uri),
  KEY name (name)
) {$collate};",
			"CREATE TABLE {$artist_genres} (
  artist_id bigint(20) unsigned NOT NULL,
  genre varchar(100) NOT NULL,
  PRIMARY KEY  (artist_id,genre),
  KEY genre (genre)
) {$collate};",
			"CREATE TABLE {$albums} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  spotify_uri varchar(64) DEFAULT NULL,
  name varchar(255) NOT NULL,
  release_date varchar(10) DEFAULT NULL,
  cover_image_url varchar(255) DEFAULT NULL,
  artist_id bigint(20) unsigned NOT NULL,
  record_label varchar(255) DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY spotify_uri (spotify_uri),
  KEY artist_id (artist_id),
  KEY record_label (record_label),
  KEY name (name)
) {$collate};",
			"CREATE TABLE {$songs} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  spotify_uri varchar(64) DEFAULT NULL,
  name varchar(255) NOT NULL,
  artists_display varchar(255) NOT NULL DEFAULT '',
  artist_uris text,
  album_id bigint(20) unsigned NOT NULL,
  artist_id bigint(20) unsigned NOT NULL,
  credited_artist_id bigint(20) unsigned DEFAULT NULL,
  disc_number smallint(5) unsigned DEFAULT NULL,
  track_number smallint(5) unsigned DEFAULT NULL,
  duration_ms int(10) unsigned DEFAULT NULL,
  explicit tinyint(1) DEFAULT NULL,
  popularity tinyint(3) unsigned DEFAULT NULL,
  isrc varchar(15) DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY spotify_uri (spotify_uri),
  KEY album_id (album_id),
  KEY artist_id (artist_id),
  KEY name (name),
  KEY isrc (isrc)
) {$collate};",
			"CREATE TABLE {$audio_features} (
  song_id bigint(20) unsigned NOT NULL,
  danceability float DEFAULT NULL,
  energy float DEFAULT NULL,
  musical_key tinyint(4) DEFAULT NULL,
  loudness float DEFAULT NULL,
  mode tinyint(4) DEFAULT NULL,
  speechiness float DEFAULT NULL,
  acousticness float DEFAULT NULL,
  instrumentalness float DEFAULT NULL,
  liveness float DEFAULT NULL,
  valence float DEFAULT NULL,
  tempo float DEFAULT NULL,
  time_signature tinyint(4) DEFAULT NULL,
  PRIMARY KEY  (song_id)
) {$collate};",
			"CREATE TABLE {$mixlists} (
  post_id bigint(20) unsigned NOT NULL,
  sequence int(10) unsigned NOT NULL AUTO_INCREMENT,
  is_mixlist tinyint(1) NOT NULL DEFAULT 0,
  image_url varchar(255) DEFAULT NULL,
  PRIMARY KEY  (post_id),
  UNIQUE KEY sequence (sequence),
  KEY is_mixlist_sequence (is_mixlist,sequence)
) {$collate};",
			"CREATE TABLE {$mixlist_songs} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  mixlist_id bigint(20) unsigned NOT NULL,
  song_id bigint(20) unsigned NOT NULL,
  position smallint(5) unsigned NOT NULL,
  date_added datetime DEFAULT NULL,
  PRIMARY KEY  (id),
  KEY mixlist_position (mixlist_id,position),
  KEY song_mixlist (song_id,mixlist_id)
) {$collate};",
		);
	}

	/**
	 * Drops every custom table (used by uninstall.php).
	 */
	public static function drop_tables(): void {
		global $wpdb;
		foreach ( Tables::all() as $table ) {
			$wpdb->query( "DROP TABLE IF EXISTS {$table}" );
		}
		delete_option( self::DB_VERSION_OPTION );
	}
}

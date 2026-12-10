<?php
/**
 * Prefixed custom table names.
 *
 * @package Mixlists
 */

namespace Mixlists\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Table names honour $wpdb->prefix, so multisite and custom prefixes work.
 */
final class Tables {

	/**
	 * Builds a prefixed table name.
	 *
	 * @param string $name Unprefixed name.
	 */
	private static function name( string $name ): string {
		global $wpdb;
		return $wpdb->prefix . 'ml_' . $name;
	}

	/** Artists. */
	public static function artists(): string {
		return self::name( 'artists' );
	}

	/** One row per (artist, genre): normalized from the old comma-joined column. */
	public static function artist_genres(): string {
		return self::name( 'artist_genres' );
	}

	/** Albums. */
	public static function albums(): string {
		return self::name( 'albums' );
	}

	/** Songs, with the former 1:1 SongsExtraData columns folded in. */
	public static function songs(): string {
		return self::name( 'songs' );
	}

	/** Sparse 1:1 audio features. */
	public static function audio_features(): string {
		return self::name( 'audio_features' );
	}

	/** Side table extending the `mixlist` post type. */
	public static function mixlists(): string {
		return self::name( 'mixlists' );
	}

	/** Song <-> mixlist appearances (a song can appear on many mixlists). */
	public static function mixlist_songs(): string {
		return self::name( 'mixlist_songs' );
	}

	/**
	 * Every table, in dependency-safe drop order.
	 *
	 * @return string[]
	 */
	public static function all(): array {
		return array(
			self::mixlist_songs(),
			self::mixlists(),
			self::audio_features(),
			self::songs(),
			self::albums(),
			self::artist_genres(),
			self::artists(),
		);
	}
}

<?php
/**
 * Versioned transient cache for expensive, library-wide queries.
 *
 * @package Mixlists
 */

namespace Mixlists\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Keys embed a version number, so any write invalidates every entry at once
 * with a single option bump (stale transients simply expire). Transients use
 * the persistent object cache (Redis/Memcached) when one is installed, and
 * fall back to wp_options otherwise.
 */
final class Cache {

	private const VERSION_OPTION = 'mixlists_cache_version';
	private const TTL            = DAY_IN_SECONDS;

	/**
	 * Returns the cached value for $key, computing and storing it on a miss.
	 *
	 * @param string   $key      Logical key (e.g. "artists:mixlists").
	 * @param callable $callback Produces the value on a miss.
	 * @return mixed
	 */
	public static function remember( string $key, callable $callback ) {
		// The plugin version is part of the key too: a deploy that changes a
		// response's shape must not keep serving the old shape from cache.
		$transient = 'mixlists_' . md5( $key . '|' . self::version() . '|' . MIXLISTS_CORE_VERSION );
		$cached    = get_transient( $transient );
		if ( false !== $cached ) {
			return $cached;
		}
		$value = $callback();
		set_transient( $transient, $value, self::TTL );
		return $value;
	}

	/**
	 * Like {@see remember()}, but only caches when $cacheable. Lists filtered by
	 * a user-supplied value (?genre=, ?label=) are not cached: without a
	 * persistent object cache every transient is a wp_options row, so caching
	 * one per arbitrary value would let anyone grow that table without limit.
	 * Those lists are cheap indexed queries anyway.
	 *
	 * @param bool     $cacheable Whether to cache.
	 * @param string   $key       Cache key.
	 * @param callable $callback  Produces the value on a miss.
	 * @return mixed
	 */
	public static function remember_if( bool $cacheable, string $key, callable $callback ) {
		return $cacheable ? self::remember( $key, $callback ) : $callback();
	}

	/**
	 * Invalidates every cached entry. Call after any catalogue or mixlist write.
	 */
	public static function flush(): void {
		update_option( self::VERSION_OPTION, self::version() + 1, true );
	}

	/**
	 * Current cache generation.
	 */
	private static function version(): int {
		return (int) get_option( self::VERSION_OPTION, 1 );
	}
}

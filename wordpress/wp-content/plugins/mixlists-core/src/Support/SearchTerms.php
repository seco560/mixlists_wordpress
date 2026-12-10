<?php
/**
 * Splits a search query into terms.
 *
 * @package Mixlists
 */

namespace Mixlists\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Pure (no WordPress), so it's unit-tested. Search matches when every term
 * is found in some field of a result, so "gone kanye" finds the song "Gone"
 * by Kanye West, whichever order the words come in.
 */
final class SearchTerms {

	/** More terms than this add nothing but SQL. */
	public const MAX = 8;

	/**
	 * Words split on whitespace; a "quoted phrase" stays one term. Duplicates
	 * (ignoring case) are dropped, order is kept.
	 *
	 * @param string $query Raw query.
	 * @return string[]
	 */
	public static function parse( string $query ): array {
		preg_match_all( '/"([^"]*)"|(\S+)/u', $query, $matches, PREG_SET_ORDER );
		$terms = array();
		foreach ( $matches as $match ) {
			$term = trim( '' !== ( $match[1] ?? '' ) ? $match[1] : ( $match[2] ?? '' ), " \t\n\r\0\x0B\"" );
			$key  = mb_strtolower( $term );
			if ( '' !== $term && ! isset( $terms[ $key ] ) ) {
				$terms[ $key ] = preg_replace( '/\s+/u', ' ', $term );
			}
		}
		return array_slice( array_values( $terms ), 0, self::MAX );
	}
}

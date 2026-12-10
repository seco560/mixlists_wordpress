<?php
/**
 * Short URL slugs for mixlists.
 *
 * @package Mixlists
 */

namespace Mixlists\Support;

/**
 * Mixlist titles can be whole sentences ("you may think your playlists are
 * yours, but they're actually spotify's property"), so URLs use only the
 * first few words. Pure PHP: it takes an already-sanitized slug, so it is
 * unit-testable without WordPress.
 *
 * Mixlists use the words alone (titles are unique enough, and WordPress
 * de-duplicates post slugs). Artist and album names repeat ("Greatest
 * Hits", two bands called "Daisy"), so their slugs lead with the id:
 * "2-the-wonder-years". The id is what gets looked up; the words are for people.
 */
final class Slug {

	public const MAX_WORDS = 6;

	/**
	 * Keeps the first $max_words words of a sanitized slug. Words are counted
	 * after sanitizing, so punctuation-only tokens like "//" don't count.
	 *
	 * @param string $sanitized Output of sanitize_title(), e.g. "seven-hours-two-years".
	 * @param int    $max_words Word limit.
	 */
	public static function truncate( string $sanitized, int $max_words = self::MAX_WORDS ): string {
		$words = array_filter( explode( '-', $sanitized ), static fn( string $word ): bool => '' !== $word );
		return implode( '-', array_slice( $words, 0, $max_words ) );
	}

	/**
	 * "{id}-{words}", or just "{id}" when the name has no sluggable characters.
	 *
	 * @param int    $id        Row id.
	 * @param string $sanitized Output of sanitize_title() for the name.
	 * @param int    $max_words Word limit.
	 */
	public static function with_id( int $id, string $sanitized, int $max_words = self::MAX_WORDS ): string {
		$words = self::truncate( $sanitized, $max_words );
		return '' === $words ? (string) $id : $id . '-' . $words;
	}

	/**
	 * Record labels and genres have no id, so their slug is the whole name,
	 * sanitized ("Big Scary Monsters" -> "big-scary-monsters"). A lookup maps
	 * it back to every name with that slug, so near-duplicates that differ only
	 * in case or punctuation ("Epitaph" / "EPITAPH") are one label. Passing an
	 * old-style URL that held the name itself also works, since slugifying a
	 * name or its slug gives the same result.
	 *
	 * @param string[]                $names   Every known name.
	 * @param string                  $wanted  A slug, or a name.
	 * @param callable(string):string $slugify Name to slug (sanitize_title in WordPress).
	 * @return string[] Matching names, in their original order.
	 */
	public static function names_matching( array $names, string $wanted, callable $slugify ): array {
		$target = $slugify( $wanted );
		if ( '' === $target ) {
			return in_array( $wanted, $names, true ) ? array( $wanted ) : array();
		}
		return array_values( array_filter( $names, static fn( string $name ): bool => $slugify( $name ) === $target ) );
	}
}

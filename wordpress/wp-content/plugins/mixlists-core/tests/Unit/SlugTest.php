<?php
/**
 * Tests for slug truncation.
 *
 * @package Mixlists
 */

namespace Mixlists\Tests\Unit;

use Mixlists\Support\Slug;
use PHPUnit\Framework\TestCase;

final class SlugTest extends TestCase {

	public function test_short_titles_are_kept_whole(): void {
		$this->assertSame( 'minor-mix-1', Slug::truncate( 'minor-mix-1' ) );
	}

	public function test_long_titles_keep_the_first_six_words(): void {
		$this->assertSame(
			'you-may-think-your-playlists-are',
			Slug::truncate( 'you-may-think-your-playlists-are-yours-but-theyre-actually-spotifys-property' )
		);
	}

	public function test_empty_segments_do_not_count_as_words(): void {
		$this->assertSame( 'a-b', Slug::truncate( '-a--b-' ) );
	}

	public function test_id_slugs_lead_with_the_id(): void {
		$this->assertSame( '2-the-wonder-years', Slug::with_id( 2, 'the-wonder-years' ) );
		$this->assertSame( '7-a-b-c-d-e-f', Slug::with_id( 7, 'a-b-c-d-e-f-g' ) );
	}

	public function test_id_slug_falls_back_to_the_id(): void {
		$this->assertSame( '42', Slug::with_id( 42, '' ) );
	}

	public function test_word_limit_is_configurable(): void {
		$this->assertSame( 'one-two', Slug::truncate( 'one-two-three', 2 ) );
	}

	public function test_names_match_their_slug(): void {
		$names = array( 'Big Scary Monsters', 'Epitaph', 'EPITAPH', 'Run For Cover Records' );
		$this->assertSame( array( 'Big Scary Monsters' ), Slug::names_matching( $names, 'big-scary-monsters', self::slugify( ... ) ) );
		$this->assertSame( array( 'Epitaph', 'EPITAPH' ), Slug::names_matching( $names, 'epitaph', self::slugify( ... ) ) );
	}

	public function test_an_old_name_url_still_matches(): void {
		$names = array( '[PIAS] Recordings Catalogue' );
		$this->assertSame( $names, Slug::names_matching( $names, '[PIAS] Recordings Catalogue', self::slugify( ... ) ) );
	}

	public function test_unknown_slugs_match_nothing(): void {
		$this->assertSame( array(), Slug::names_matching( array( 'Epitaph' ), 'nope', self::slugify( ... ) ) );
	}

	public function test_a_name_without_sluggable_characters_matches_only_itself(): void {
		$names = array( '???', '!!!' );
		$this->assertSame( array( '!!!' ), Slug::names_matching( $names, '!!!', self::slugify( ... ) ) );
	}

	/**
	 * Stand-in for sanitize_title(): lowercase words joined by dashes.
	 *
	 * @param string $name Name.
	 */
	private static function slugify( string $name ): string {
		return trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( $name ) ), '-' );
	}
}

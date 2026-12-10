<?php
/**
 * Tests for splitting search queries into terms.
 *
 * @package Mixlists
 */

namespace Mixlists\Tests\Unit;

use Mixlists\Support\SearchTerms;
use PHPUnit\Framework\TestCase;

final class SearchTermsTest extends TestCase {

	public function test_splits_on_whitespace(): void {
		$this->assertSame( array( 'gone', 'kanye' ), SearchTerms::parse( "  gone \t kanye " ) );
	}

	public function test_keeps_quoted_phrases_together(): void {
		$this->assertSame( array( 'the rock show', 'blink' ), SearchTerms::parse( '"the  rock show" blink' ) );
	}

	public function test_drops_duplicates_ignoring_case(): void {
		$this->assertSame( array( 'Kanye', 'gone' ), SearchTerms::parse( 'Kanye gone kanye' ) );
	}

	public function test_ignores_empty_and_stray_quotes(): void {
		$this->assertSame( array(), SearchTerms::parse( ' "" ' ) );
		$this->assertSame( array( 'gone' ), SearchTerms::parse( 'gone"' ) );
	}

	public function test_caps_the_number_of_terms(): void {
		$this->assertCount( SearchTerms::MAX, SearchTerms::parse( 'a b c d e f g h i j' ) );
	}

	public function test_keeps_punctuation_inside_words(): void {
		$this->assertSame( array( "don't", 'blink-182' ), SearchTerms::parse( "don't blink-182" ) );
	}
}

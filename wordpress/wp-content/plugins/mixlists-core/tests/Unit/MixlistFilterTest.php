<?php
/**
 * Tests for the mixlist filter enum.
 *
 * @package Mixlists
 */

namespace Mixlists\Tests\Unit;

use Mixlists\Repository\MixlistFilter;
use PHPUnit\Framework\TestCase;

final class MixlistFilterTest extends TestCase {

	public function test_all_adds_no_condition(): void {
		$this->assertSame( '', MixlistFilter::All->sql() );
	}

	public function test_mixlists_and_playlists_filter_on_the_given_alias(): void {
		$this->assertSame( 'AND mx.is_mixlist = 1', MixlistFilter::Mixlists->sql() );
		$this->assertSame( 'AND mx2.is_mixlist = 0', MixlistFilter::Playlists->sql( 'mx2' ) );
	}

	public function test_values_match_the_rest_enum(): void {
		$this->assertSame( array( 'all', 'mixlists', 'playlists' ), MixlistFilter::values() );
	}

	public function test_unknown_values_are_rejected(): void {
		$this->assertNull( MixlistFilter::tryFrom( 'bogus' ) );
	}

	public function test_containing_keeps_a_filter_that_includes_the_item(): void {
		$this->assertSame( MixlistFilter::All, MixlistFilter::All->containing( true ) );
		$this->assertSame( MixlistFilter::Mixlists, MixlistFilter::Mixlists->containing( true ) );
		$this->assertSame( MixlistFilter::Playlists, MixlistFilter::Playlists->containing( false ) );
	}

	public function test_containing_falls_back_to_the_items_own_kind(): void {
		$this->assertSame( MixlistFilter::Mixlists, MixlistFilter::Playlists->containing( true ) );
		$this->assertSame( MixlistFilter::Playlists, MixlistFilter::Mixlists->containing( false ) );
	}
}

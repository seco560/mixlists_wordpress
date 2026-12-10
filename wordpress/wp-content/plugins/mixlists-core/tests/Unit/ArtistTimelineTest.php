<?php
/**
 * Tests for placing an artist's appearances on the mixlist axis.
 *
 * @package Mixlists
 */

namespace Mixlists\Tests\Unit;

use Mixlists\Repository\ArtistTimeline;
use PHPUnit\Framework\TestCase;

final class ArtistTimelineTest extends TestCase {

	/**
	 * Five mixlists across three years.
	 *
	 * @return array<int,array{id:int,date:string|null}>
	 */
	private static function axis(): array {
		return array(
			array(
				'id'   => 10,
				'date' => '2017-03-01T00:00:00Z',
			),
			array(
				'id'   => 11,
				'date' => '2017-09-01T00:00:00Z',
			),
			array(
				'id'   => 12,
				'date' => '2018-02-28T00:00:00Z',
			),
			array(
				'id'   => 13,
				'date' => null,
			),
			array(
				'id'   => 14,
				'date' => '2020-01-05T00:00:00Z',
			),
		);
	}

	/**
	 * One appearance row, as the repository query returns it.
	 *
	 * @param int $mixlist_id Mixlist.
	 * @param int $song_id    Song.
	 * @return array<string,mixed>
	 */
	private static function appearance( int $mixlist_id, int $song_id ): array {
		return array(
			'mixlist_id'      => (string) $mixlist_id, // MySQL returns strings.
			'mixlist_slug'    => "mix-{$mixlist_id}",
			'mixlist_title'   => "Mix {$mixlist_id}",
			'song_id'         => (string) $song_id,
			'song_name'       => "Song {$song_id}",
			'song_slug'       => "{$song_id}-song",
			'cover_image_url' => "https://example.test/{$song_id}.jpg",
		);
	}

	public function test_positions_follow_the_axis_order_not_the_appearance_order(): void {
		$timeline = ArtistTimeline::build(
			self::axis(),
			array( self::appearance( 14, 1 ), self::appearance( 11, 2 ) )
		);

		$this->assertSame( 5, $timeline['total'] );
		$this->assertSame( array( 2, 5 ), array_column( $timeline['points'], 'position' ) );
		$this->assertSame( 'Mix 11', $timeline['points'][0]['mixlist']['title'] );
		$this->assertSame( 11, $timeline['points'][0]['mixlist']['id'] );
		$this->assertSame( '2017-09-01T00:00:00Z', $timeline['points'][0]['date'] );
	}

	public function test_songs_on_the_same_mixlist_share_one_point_without_duplicates(): void {
		$timeline = ArtistTimeline::build(
			self::axis(),
			array( self::appearance( 12, 1 ), self::appearance( 12, 2 ), self::appearance( 12, 1 ) )
		);

		$this->assertCount( 1, $timeline['points'] );
		$this->assertSame( array( 1, 2 ), array_column( $timeline['points'][0]['songs'], 'id' ) );
	}

	public function test_mixlists_outside_the_axis_are_skipped(): void {
		// Mixlist 99 is filtered out (or unpublished), so it has no position.
		$timeline = ArtistTimeline::build( self::axis(), array( self::appearance( 99, 1 ) ) );

		$this->assertSame( array(), $timeline['points'] );
		$this->assertSame( 5, $timeline['total'] );
	}

	public function test_a_year_tick_marks_each_years_first_mixlist(): void {
		$timeline = ArtistTimeline::build( self::axis(), array() );

		$this->assertSame(
			array(
				array(
					'position' => 1,
					'year'     => 2017,
				),
				array(
					'position' => 3,
					'year'     => 2018,
				),
				array(
					'position' => 5,
					'year'     => 2020,
				),
			),
			$timeline['years']
		);
	}

	public function test_an_empty_axis_gives_an_empty_timeline(): void {
		$this->assertSame(
			array(
				'total'  => 0,
				'years'  => array(),
				'points' => array(),
			),
			ArtistTimeline::build( array(), array() )
		);
	}
}

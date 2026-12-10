<?php
/**
 * An artist's appearances placed on the axis of every mixlist.
 *
 * @package Mixlists
 */

namespace Mixlists\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Pure data shaping (no database), so it's unit-tested on its own. The
 * x-axis is every mixlist under the filter in sequence order: position 1 is
 * the oldest, the same numbering as the mixlist pages. Dates only label it.
 */
final class ArtistTimeline {

	/**
	 * Builds the timeline.
	 *
	 * @param array<int,array{id:int,date:string|null}> $axis        Every mixlist under the filter, oldest first.
	 * @param array<int,array<string,mixed>>            $appearances One row per (song, mixlist) appearance, with
	 *                                                               mixlist_id/_slug/_title, song_id/_name/_slug
	 *                                                               and cover_image_url.
	 * @return array{total:int,years:array<int,array{position:int,year:int}>,points:array<int,array<string,mixed>>}
	 */
	public static function build( array $axis, array $appearances ): array {
		$position_by_id = array();
		$date_by_id     = array();
		$years          = array();
		$last_year      = null;
		foreach ( array_values( $axis ) as $index => $mixlist ) {
			$position_by_id[ $mixlist['id'] ] = $index + 1;
			$date_by_id[ $mixlist['id'] ]     = $mixlist['date'];
			$year                             = null === $mixlist['date'] ? null : (int) substr( $mixlist['date'], 0, 4 );
			// A tick at each year's first mixlist (dates are labels, never the order).
			if ( null !== $year && $year !== $last_year ) {
				$years[]   = array(
					'position' => $index + 1,
					'year'     => $year,
				);
				$last_year = $year;
			}
		}

		$points = array();
		foreach ( $appearances as $row ) {
			$id       = (int) $row['mixlist_id'];
			$position = $position_by_id[ $id ] ?? null;
			if ( null === $position ) {
				continue; // Not on the axis: outside the filter or unpublished.
			}
			$points[ $position ] ??= array(
				'position' => $position,
				'date'     => $date_by_id[ $id ],
				'mixlist'  => array(
					'id'    => $id,
					'slug'  => $row['mixlist_slug'],
					'title' => $row['mixlist_title'],
				),
				'songs'    => array(),
			);

			$song_id = (int) $row['song_id'];
			if ( ! in_array( $song_id, array_column( $points[ $position ]['songs'], 'id' ), true ) ) {
				$points[ $position ]['songs'][] = array(
					'id'              => $song_id,
					'name'            => $row['song_name'],
					'slug'            => $row['song_slug'],
					'cover_image_url' => $row['cover_image_url'],
				);
			}
		}
		ksort( $points );

		return array(
			'total'  => count( $position_by_id ),
			'years'  => $years,
			'points' => array_values( $points ),
		);
	}
}

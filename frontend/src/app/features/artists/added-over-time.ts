import { ChangeDetectionStrategy, Component, computed, input } from '@angular/core';
import { RouterLink } from '@angular/router';
import { ArtistDetail, MixlistRef } from '../../core/models';
import { songAnchor } from '../../core/slug';

type ArtistSong = ArtistDetail['songs'][number];

/** Covers stacked in one column before a year wraps into another. */
const MAX_ROWS = 6;

/** One cover: a song added to a mixlist. */
export interface AddedEntry {
  song: ArtistSong;
  mixlist: MixlistRef;
}

export interface AddedYear {
  year: number;
  count: number;
  /** The year's entries in columns of up to MAX_ROWS, so busy years grow sideways. */
  columns: AddedEntry[][];
}

/**
 * Every appearance (song × mixlist) bucketed by the year it was added, in
 * song order. Years between the first and last with nothing added are kept,
 * empty, so a gap shows as a gap rather than being skipped.
 */
export function addedByYear(songs: readonly ArtistSong[]): AddedYear[] {
  const byYear = new Map<number, AddedEntry[]>();
  for (const song of songs) {
    for (const mixlist of song.mixlists) {
      const year = Number(mixlist.date_added?.slice(0, 4));
      if (!year) {
        continue;
      }
      byYear.set(year, [...(byYear.get(year) ?? []), { song, mixlist }]);
    }
  }
  if (!byYear.size) {
    return [];
  }

  const first = Math.min(...byYear.keys());
  const last = Math.max(...byYear.keys());
  const years: AddedYear[] = [];
  for (let year = first; year <= last; year++) {
    const entries = byYear.get(year) ?? [];
    const columns: AddedEntry[][] = [];
    for (let i = 0; i < entries.length; i += MAX_ROWS) {
      columns.push(entries.slice(i, i + MAX_ROWS));
    }
    years.push({ year, count: entries.length, columns });
  }
  return years;
}

/**
 * Port of the Flutter app's "Added to Mixlists N Times" histogram: a block
 * of album covers per year, one per time one of the artist's songs was added
 * to a mixlist. Each cover links to that mixlist, scrolled to the song.
 *
 * Tooltips are native `title`s: the strip scrolls sideways, and a scroll
 * container clips anything positioned outside it.
 */
@Component({
  selector: 'app-added-over-time',
  imports: [RouterLink],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <div class="scroller">
      <ol class="years">
        @for (y of years(); track y.year) {
          <li class="year" [attr.aria-label]="y.year + ': ' + y.count + ' added'">
            <span class="count" aria-hidden="true">{{ y.count }}</span>
            <div class="columns">
              @for (column of y.columns; track $index) {
                <ul class="column">
                  @for (entry of column; track $index) {
                    @let label = entry.song.name + ' — ' + entry.mixlist.title;
                    <li>
                      <a
                        [routerLink]="['/mixlists', entry.mixlist.slug]"
                        [fragment]="anchor(entry.song.id)"
                        [attr.aria-label]="label"
                        [title]="label"
                      >
                        <img
                          [src]="entry.song.album.cover_image_url"
                          alt=""
                          loading="lazy"
                          width="48"
                          height="48"
                        />
                      </a>
                    </li>
                  }
                </ul>
              }
            </div>
            <span class="label" aria-hidden="true">{{ y.year }}</span>
          </li>
        }
      </ol>
    </div>
  `,
  styles: `
    :host {
      display: block;
      --thumb: 48px;
      --gap: 6px;
    }
    .scroller {
      overflow-x: auto;
      padding-block-end: 0.5rem;
    }
    ol,
    ul {
      list-style: none;
      margin: 0;
      padding: 0;
    }
    .years {
      display: flex;
      align-items: stretch;
      inline-size: max-content;
      /* The baseline under the covers runs the full width, like Flutter's. */
      background: linear-gradient(var(--border), var(--border)) left bottom 1.75rem / 100% 1px
        no-repeat;
      border-inline-start: 1px solid var(--border);
    }
    .year {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: flex-end;
      min-inline-size: var(--thumb);
      padding-inline: 12px;
      border-inline-end: 1px solid var(--border);
    }
    .count {
      color: var(--text-muted);
      font-size: 0.8rem;
      margin-block-end: 4px;
    }
    .columns {
      display: flex;
      align-items: flex-end;
      gap: var(--gap);
      /* Keeps the empty years' baseline level with the others. */
      min-block-size: var(--thumb);
    }
    .column {
      display: flex;
      flex-direction: column;
      gap: var(--gap);
    }
    a {
      display: block;
      border-radius: 4px;
      line-height: 0;
    }
    img {
      display: block;
      inline-size: var(--thumb);
      block-size: var(--thumb);
      border-radius: 4px;
      object-fit: cover;
      background: var(--surface-3);
    }
    a:hover img,
    a:focus-visible img {
      outline: 2px solid var(--accent);
      outline-offset: 2px;
    }
    .label {
      block-size: 1.75rem;
      display: flex;
      align-items: center;
      font-weight: 700;
      font-size: 0.875rem;
    }
  `,
})
export class AddedOverTime {
  readonly songs = input.required<readonly ArtistSong[]>();

  protected readonly anchor = songAnchor;
  protected readonly years = computed(() => addedByYear(this.songs()));
}

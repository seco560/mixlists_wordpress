import { DatePipe } from '@angular/common';
import {
  ChangeDetectionStrategy,
  Component,
  DestroyRef,
  ElementRef,
  afterNextRender,
  computed,
  inject,
  input,
  signal,
} from '@angular/core';
import { RouterLink } from '@angular/router';
import { ArtistTimeline, TimelinePoint } from '../../core/models';
import { songAnchor } from '../../core/slug';

/** Songs listed in a point's tooltip before "+N more". */
const MAX_TOOLTIP_SONGS = 6;
/** Year labels closer than this (in pixels) to the previous one are skipped. */
const MIN_LABEL_GAP = 40;

/** Center of a 1-based position's column, as a percentage of the plot width. */
export function xPercent(position: number, total: number): number {
  return total === 0 ? 0 : ((position - 0.5) / total) * 100;
}

/** Year ticks that fit: each at least MIN_LABEL_GAP pixels after the last shown. */
export function visibleYears(
  years: ArtistTimeline['years'],
  total: number,
  plotWidth: number,
): ArtistTimeline['years'] {
  const shown: ArtistTimeline['years'] = [];
  let lastX: number | null = null;
  for (const tick of years) {
    const x = (xPercent(tick.position, total) / 100) * plotWidth;
    if (lastX === null || x - lastX >= MIN_LABEL_GAP) {
      shown.push(tick);
      lastX = x;
    }
  }
  return shown;
}

/** A point's tooltip lines: the mixlist, then the artist's songs on it. */
export function tooltipLines(point: TimelinePoint, dateLabel: string): string[] {
  const head = `#${point.position} ${point.mixlist.title}${dateLabel ? ` · ${dateLabel}` : ''}`;
  const songs = point.songs.slice(0, MAX_TOOLTIP_SONGS).map((song) => `♪ ${song.name}`);
  const more = point.songs.length - MAX_TOOLTIP_SONGS;
  return [head, ...songs, ...(more > 0 ? [`+${more} more`] : [])];
}

/**
 * Port of the Flutter app's artist timeline strip: every mixlist under the
 * filter on the x-axis (oldest first, as numbered), a line from the artist's
 * first to last appearance, and a small album cover on each mixlist they're
 * on. Hover or focus shows the songs; a cover links to that mixlist with the
 * artist's first song on it highlighted.
 *
 * Positions are percentages, so the plot scales with no measuring; only the
 * year labels need the real width, to skip ones that would collide.
 */
@Component({
  selector: 'app-artist-timeline',
  imports: [RouterLink, DatePipe],
  providers: [DatePipe],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    @let t = timeline();
    @let first = t.points[0];
    @let last = t.points[t.points.length - 1];
    @if (first) {
      <p class="summary">
        @if (t.points.length === 1) {
          Only on #{{ first.position }}
          <a
            [routerLink]="['/mixlists', first.mixlist.slug]"
            [fragment]="anchor(first.songs[0].id)"
            >{{ first.mixlist.title }}</a
          >
          ({{ first.date | date: 'd MMM y' }}).
        } @else {
          On {{ t.points.length }} of {{ t.total }} {{ noun() }}, from #{{ first.position }} ({{
            first.date | date: 'MMM y'
          }}) to #{{ last.position }} ({{ last.date | date: 'MMM y' }}).
        }
      </p>

      <div class="plot">
        <span
          class="lifespan"
          aria-hidden="true"
          [style.left.%]="x(first.position)"
          [style.width.%]="x(last.position) - x(first.position)"
        ></span>
        <ol class="points" [attr.aria-label]="'Appearances, oldest first'">
          @for (point of t.points; track point.position) {
            @let lines = tooltip(point);
            <li
              [style.left.%]="x(point.position)"
              [class.start]="x(point.position) < 15"
              [class.end]="x(point.position) > 85"
            >
              <a
                [routerLink]="['/mixlists', point.mixlist.slug]"
                [fragment]="anchor(point.songs[0].id)"
                [attr.aria-label]="lines.join(', ')"
              >
                <img [src]="point.songs[0].cover_image_url" alt="" width="18" height="18" />
                <span class="tip" aria-hidden="true">
                  @for (line of lines; track $index) {
                    <span [class.head]="$first">{{ line }}</span>
                  }
                </span>
              </a>
            </li>
          }
        </ol>
      </div>

      <div class="axis" aria-hidden="true">
        @for (tick of years(); track tick.position) {
          <span
            class="tick"
            [style.left.%]="x(tick.position)"
            [class.start]="x(tick.position) < 4"
            >{{ tick.year }}</span
          >
        }
      </div>
    }
  `,
  styles: `
    :host {
      display: block;
    }
    .summary {
      color: var(--text-muted);
      font-size: 0.9rem;
      margin: 0 0 0.75rem;
    }
    .plot {
      position: relative;
      block-size: 36px;
    }
    .lifespan {
      position: absolute;
      inset-block-start: calc(50% - 1px);
      block-size: 2px;
      border-radius: 1px;
      background: color-mix(in srgb, var(--accent) 40%, transparent);
    }
    .points {
      list-style: none;
      margin: 0;
      padding: 0;
    }
    li {
      position: absolute;
      inset-block-start: 50%;
      translate: -50% -50%;
    }
    a {
      display: block;
      padding: 1px;
      border-radius: 4px;
      /* A ring in the page colour keeps overlapping neighbours apart. */
      background: var(--surface-1);
      line-height: 0;
    }
    img {
      display: block;
      inline-size: 18px;
      block-size: 18px;
      border-radius: 3px;
      object-fit: cover;
      background: var(--surface-3);
    }
    li:hover,
    li:focus-within {
      z-index: 2;
    }
    a:hover img,
    a:focus-visible img {
      outline: 2px solid var(--accent);
      outline-offset: 1px;
    }
    .tip {
      display: none;
      position: absolute;
      inset-block-end: calc(100% + 8px);
      inset-inline-start: 50%;
      translate: -50% 0;
      z-index: 3;
      inline-size: max-content;
      max-inline-size: 18rem;
      padding: 0.45rem 0.6rem;
      border-radius: var(--radius-sm);
      background: var(--surface-2);
      border: 1px solid var(--border);
      box-shadow: var(--shadow);
      color: var(--text);
      font-size: 0.8rem;
      line-height: 1.35;
      text-align: start;
      pointer-events: none;
    }
    .tip span {
      display: block;
    }
    .tip .head {
      font-weight: 600;
      margin-block-end: 0.15rem;
    }
    /* Near the edges the tooltip hangs inwards instead of off the page. */
    .start .tip {
      inset-inline-start: 0;
      translate: none;
    }
    .end .tip {
      inset-inline-start: auto;
      inset-inline-end: 0;
      translate: none;
    }
    a:hover .tip,
    a:focus-visible .tip {
      display: block;
    }
    .axis {
      position: relative;
      block-size: 1.4rem;
      border-block-start: 1px solid var(--border);
      margin-block-start: 0.25rem;
      color: var(--text-muted);
      font-size: 0.75rem;
    }
    .tick {
      position: absolute;
      inset-block-start: 0;
      translate: -50% 0;
      padding-block-start: 5px;
    }
    .tick::before {
      content: '';
      position: absolute;
      inset-block-start: 0;
      inset-inline-start: 50%;
      block-size: 4px;
      border-inline-start: 1px solid var(--border);
    }
    .tick.start {
      translate: none;
    }
    .tick.start::before {
      inset-inline-start: 0;
    }
    @media (prefers-reduced-motion: no-preference) {
      img {
        transition: outline-offset 0.1s;
      }
    }
  `,
})
export class ArtistTimelineStrip {
  readonly timeline = input.required<ArtistTimeline>();
  /** Lowercase plural noun for the summary ("mixlists" or "playlists"). */
  readonly noun = input('mixlists');

  protected readonly anchor = songAnchor;
  private readonly date = inject(DatePipe);

  /** The plot's width in pixels, for spacing the year labels. */
  private readonly width = signal(600);

  protected readonly years = computed(() =>
    visibleYears(this.timeline().years, this.timeline().total, this.width()),
  );

  constructor() {
    const host = inject<ElementRef<HTMLElement>>(ElementRef).nativeElement;
    const destroyRef = inject(DestroyRef);
    afterNextRender(() => {
      const observer = new ResizeObserver(([entry]) => this.width.set(entry.contentRect.width));
      observer.observe(host);
      destroyRef.onDestroy(() => observer.disconnect());
    });
  }

  protected x(position: number): number {
    return xPercent(position, this.timeline().total);
  }

  protected tooltip(point: TimelinePoint): string[] {
    return tooltipLines(point, this.date.transform(point.date, 'd MMM y') ?? '');
  }
}

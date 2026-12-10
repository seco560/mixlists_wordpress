import { DatePipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, computed, input, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { MixlistSummary } from '../../core/models';
import { arcPath, recordGrooves } from './record-grooves';

const CENTER = 200;
const DISC = 188;
const LABEL = 62;

/**
 * The library as a record, the app icon brought to life: one groove ring per
 * year (oldest on the outside, as a record plays), one arc per mixlist, sized
 * by its track count. Hovering an arc shows the mixlist on the label; clicking
 * opens it. The record spins slowly, pauses on hover, and stays still for
 * reduced motion. Mouse-only by design: the same links are on /mixlists.
 */
@Component({
  selector: 'app-mixlist-record',
  imports: [RouterLink, DatePipe],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <figure class="record">
      <svg viewBox="0 0 400 400" aria-hidden="true" focusable="false">
        <defs>
          <radialGradient id="record-disc">
            <stop offset="30%" stop-color="#1c1c26" />
            <stop offset="80%" stop-color="#0c0c12" />
            <stop offset="100%" stop-color="#050508" />
          </radialGradient>
          <linearGradient id="record-label" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%" stop-color="#ffc15a" />
            <stop offset="100%" stop-color="#ff6b5b" />
          </linearGradient>
          <linearGradient id="record-sheen" x1="0" y1="0" x2="1" y2="1">
            <stop offset="20%" stop-color="#fff" stop-opacity="0" />
            <stop offset="32%" stop-color="#fff" stop-opacity="0.12" />
            <stop offset="44%" stop-color="#fff" stop-opacity="0" />
            <stop offset="58%" stop-color="#fff" stop-opacity="0" />
            <stop offset="68%" stop-color="#fff" stop-opacity="0.07" />
            <stop offset="80%" stop-color="#fff" stop-opacity="0" />
          </linearGradient>
          <linearGradient id="record-silver" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%" stop-color="#f4f6fa" />
            <stop offset="100%" stop-color="#9aa3b5" />
          </linearGradient>
        </defs>

        <circle class="shadow" [attr.cx]="c" [attr.cy]="c + 6" [attr.r]="disc" />
        <circle [attr.cx]="c" [attr.cy]="c" [attr.r]="disc" fill="url(#record-disc)" />

        <g class="spin">
          @for (r of fineGrooves; track r) {
            <circle class="fine" [attr.cx]="c" [attr.cy]="c" [attr.r]="r" />
          }
          <g class="grooves" (mouseleave)="hovered.set(null)">
            @for (ring of rings(); track ring.year) {
              @for (seg of ring.segments; track seg.mixlist.id) {
                <a
                  [routerLink]="['/mixlists', seg.mixlist.slug]"
                  tabindex="-1"
                  (mouseenter)="hovered.set(seg.mixlist)"
                >
                  <path
                    [attr.d]="seg.path"
                    [attr.stroke]="ring.color"
                    [attr.stroke-width]="ring.width * 0.72"
                    [class.story]="seg.mixlist.has_story"
                    [class.active]="hovered()?.id === seg.mixlist.id"
                  />
                </a>
              }
            }
          </g>
        </g>

        <circle class="rim" [attr.cx]="c" [attr.cy]="c" [attr.r]="disc - 1" />
        <circle
          class="sheen"
          [attr.cx]="c"
          [attr.cy]="c"
          [attr.r]="disc"
          fill="url(#record-sheen)"
        />

        <circle [attr.cx]="c" [attr.cy]="c" [attr.r]="label" fill="url(#record-label)" />
        <circle class="label-ring" [attr.cx]="c" [attr.cy]="c" [attr.r]="label - 3" />
        @if (hovered(); as m) {
          <text class="small" [attr.x]="c" [attr.y]="c - 18">#{{ m.number }}</text>
          <text class="title" [attr.x]="c" [attr.y]="c + 3">{{ short(m.title) }}</text>
          <text class="small" [attr.x]="c" [attr.y]="c + 22">
            {{ m.date_created | date: 'MMM y' }}
          </text>
        } @else {
          <text class="count" [attr.x]="c" [attr.y]="c + 6">{{ total() }}</text>
          <text class="small" [attr.x]="c" [attr.y]="c + 26">{{ noun() }}</text>
        }

        <g class="tonearm">
          <path class="arm-shadow" d="M 378 30 L 382 150 L 338 286" transform="translate(3 6)" />
          <path class="arm" d="M 378 30 L 382 150 L 338 286" />
          <rect
            x="322"
            y="276"
            width="34"
            height="20"
            rx="4"
            fill="url(#record-silver)"
            transform="rotate(-71 339 286)"
          />
          <circle cx="378" cy="30" r="20" fill="url(#record-silver)" />
          <circle cx="378" cy="30" r="9" fill="url(#record-label)" />
        </g>
      </svg>
      <figcaption>
        Every groove is a {{ singular() }}: one ring per year, {{ firstYear() }} on the outer edge,
        each as long as its track list. Hover to read one, click to play it.
      </figcaption>
    </figure>
  `,
  styles: `
    .record {
      margin: 0;
      max-inline-size: 24rem;
      inline-size: 100%;
    }
    svg {
      display: block;
      inline-size: 100%;
      block-size: auto;
      overflow: visible;
    }
    .shadow {
      fill: rgb(0 0 0 / 35%);
      filter: blur(8px);
    }
    .spin {
      transform-origin: 200px 200px;
      animation: spin 90s linear infinite;
    }
    .record:hover .spin {
      animation-play-state: paused;
    }
    @keyframes spin {
      to {
        transform: rotate(360deg);
      }
    }
    @media (prefers-reduced-motion: reduce) {
      .spin {
        animation: none;
      }
    }
    .fine {
      fill: none;
      stroke: rgb(255 255 255 / 5%);
      stroke-width: 0.6;
    }
    path {
      fill: none;
      opacity: 0.72;
      transition: opacity 0.15s;
      cursor: pointer;
    }
    path.story {
      opacity: 0.95;
    }
    .grooves:hover path {
      opacity: 0.35;
    }
    .grooves:hover path.active {
      opacity: 1;
    }
    .rim {
      fill: none;
      stroke: rgb(255 255 255 / 14%);
      stroke-width: 2;
    }
    .sheen,
    .tonearm {
      pointer-events: none;
    }
    .label-ring {
      fill: none;
      stroke: rgb(0 0 0 / 18%);
      stroke-width: 2;
    }
    text {
      fill: #0d1526;
      text-anchor: middle;
      font-family: var(--font);
      pointer-events: none;
    }
    .count {
      font-size: 30px;
      font-weight: 800;
    }
    .small {
      font-size: 11px;
      font-weight: 600;
      letter-spacing: 0.04em;
      text-transform: uppercase;
    }
    .title {
      font-size: 12.5px;
      font-weight: 700;
    }
    .arm,
    .arm-shadow {
      fill: none;
      stroke-width: 7;
      stroke-linecap: round;
      stroke-linejoin: round;
    }
    .arm {
      stroke: #c9cfdb;
    }
    .arm-shadow {
      stroke: rgb(0 0 0 / 30%);
      filter: blur(3px);
    }
    figcaption {
      margin-top: 0.5rem;
      font-size: 0.8rem;
      color: var(--text-muted);
      text-align: center;
    }
  `,
})
export class MixlistRecord {
  readonly mixlists = input.required<readonly MixlistSummary[]>();
  /** "mixlists" or "playlists", from the filter. */
  readonly noun = input.required<string>();
  readonly singular = input.required<string>();

  protected readonly c = CENTER;
  protected readonly disc = DISC;
  protected readonly label = LABEL;
  protected readonly fineGrooves = Array.from({ length: 40 }, (_, i) => LABEL + 6 + i * 3);
  protected readonly hovered = signal<MixlistSummary | null>(null);

  protected readonly rings = computed(() =>
    recordGrooves(this.mixlists(), DISC - 8, LABEL + 8).map((ring) => ({
      ...ring,
      segments: ring.segments.map((s) => ({
        ...s,
        path: arcPath(CENTER, CENTER, ring.radius, s.start, s.end),
      })),
    })),
  );
  protected readonly total = computed(() => this.mixlists().length);
  protected readonly firstYear = computed(() => this.rings()[0]?.year ?? '');

  protected short(title: string): string {
    return title.length > 20 ? `${title.slice(0, 19).trimEnd()}…` : title;
  }
}

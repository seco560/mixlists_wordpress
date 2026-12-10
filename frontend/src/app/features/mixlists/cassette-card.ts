import { DatePipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, computed, input } from '@angular/core';
import { DurationPipe } from '../../core/format';
import { MixlistDetail, Track } from '../../core/models';
import { GROOVE_COLORS } from '../home/record-grooves';
import { CassetteSides } from './cassette-sides';

/** Height of one tracklist row and of a J-card panel, in mm. */
const ROW_MM = 2.9;
const PANEL_MM = 65;
/** Side headers and padding in the tracklist, in mm. */
const CHROME_MM = 13;
/** A card with more fold-outs than this wouldn't fit on a page. */
const MAX_PANELS = 2;

/**
 * The J-card itself, to scale. Unfolded from top to bottom: the tracklist
 * (one fold-out panel, more for long lists), the front cover, the spine and
 * the back flap. Sized in millimetres through --u, which is 1mm in print
 * and scaled to fit on screen.
 */
@Component({
  selector: 'app-cassette-card',
  imports: [DatePipe, DurationPipe],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    @let m = mixlist();
    @let s = sides();
    <div class="jcard" [style.--panels]="panels()" [style.--row]="rowMm()">
      <section class="inside" aria-label="Tracklist">
        @for (fold of folds(); track fold) {
          <span class="fold" [style.--at]="fold" aria-hidden="true"></span>
        }
        @for (
          side of [
            { name: 'A', tracks: s.a, ms: s.aMs, start: 1 },
            { name: 'B', tracks: s.b, ms: s.bMs, start: s.a.length + 1 },
          ];
          track side.name
        ) {
          <div class="side">
            <h3>
              <span>Side {{ side.name }}</span>
              <small>{{ side.ms | duration }}</small>
            </h3>
            <ol [attr.start]="side.start">
              @for (t of side.tracks; track t.position; let i = $index) {
                <li>
                  <span class="n">{{ side.start + i }}</span>
                  <span class="t"
                    >{{ t.song.name }} <span class="by">· {{ t.song.artists }}</span></span
                  >
                  <span class="d">{{ t.song.duration_ms | duration }}</span>
                </li>
              }
            </ol>
          </div>
        }
      </section>

      <section class="front" aria-label="Front cover">
        <div class="mosaic" aria-hidden="true">
          @for (cover of mosaic(); track $index) {
            @if (cover) {
              <img [src]="cover" alt="" />
            } @else {
              <span></span>
            }
          }
        </div>
        <div class="cover-text">
          <p class="kicker">{{ m.is_mixlist ? 'Mixlist' : 'Playlist' }} No. {{ m.number }}</p>
          <p class="title">{{ m.title }}</p>
          @if (m.description) {
            <p class="desc">{{ m.description }}</p>
          }
        </div>
        <div class="stripes" aria-hidden="true">
          @for (color of stripes; track color) {
            <span [style.background]="color"></span>
          }
        </div>
      </section>

      <section class="spine" aria-label="Spine">
        <span class="no">{{ m.number }}</span>
        <span class="title">{{ m.title }}</span>
        <span class="tape">{{ s.tape }}</span>
      </section>

      <section class="flap" aria-label="Back flap">
        <span>
          <strong>A</strong> {{ s.aMs | duration }} · <strong>B</strong> {{ s.bMs | duration }} ·
          {{ m.tracks.length }} tracks
        </span>
        <span>{{ m.date_created | date: 'd MMM y' }} · The Mixlists Project</span>
      </section>
    </div>
  `,
  styles: `
    /* The card, in J-card millimetres: --u is 1mm on paper, scaled on screen. */
    .jcard {
      --u: min(5.2px, calc((100vw - 5rem) / 101.6));
      --navy: #142036;
      --paper: #f7f1e3;
      --ink: #1d2433;
      --hand: 'Marker Felt', 'Bradley Hand', 'Segoe Print', 'Chalkboard SE', cursive;
      inline-size: calc(101.6 * var(--u));
      margin-inline: auto;
      outline: 0.25mm solid #8a8f99;
      font-family: var(--font);
      color: var(--ink);
      line-height: 1.2;
      print-color-adjust: exact;
      break-inside: avoid;
      box-shadow: 0 10px 30px #0000004d;
    }
    .jcard > section {
      position: relative;
      overflow: hidden;
    }
    .jcard > section + section {
      border-top: 0.3mm dashed #8a8f99;
    }
    p,
    h3,
    ol {
      margin: 0;
    }

    .inside {
      block-size: calc(var(--panels) * 65 * var(--u));
      box-sizing: border-box;
      padding: calc(4 * var(--u)) calc(4 * var(--u));
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: calc(4 * var(--u));
      background: var(--paper);
    }
    .fold {
      position: absolute;
      inset-inline: 0;
      top: calc(var(--at) * 65 * var(--u));
      border-top: 0.3mm dashed #8a8f99;
    }
    .side h3 {
      display: flex;
      align-items: baseline;
      justify-content: space-between;
      block-size: calc(5 * var(--u));
      font-family: var(--hand);
      font-size: calc(3.8 * var(--u));
      font-weight: 400;
      color: #b2412c;
    }
    .side h3 small {
      font-family: var(--font);
      font-size: calc(2.2 * var(--u));
      color: var(--ink);
    }
    ol {
      list-style: none;
      padding: 0;
    }
    li {
      display: grid;
      grid-template-columns: calc(3.6 * var(--u)) minmax(0, 1fr) auto;
      gap: calc(0.8 * var(--u));
      block-size: calc(var(--row) * var(--u));
      align-items: center;
      font-size: calc(var(--row) * 0.7 * var(--u));
      border-bottom: 0.15mm solid rgb(64 110 180 / 22%);
    }
    .n {
      color: #8a8f99;
      font-variant-numeric: tabular-nums;
    }
    .t {
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      font-weight: 600;
    }
    .by {
      font-weight: 400;
      color: #5f6673;
    }
    .d {
      font-variant-numeric: tabular-nums;
      color: #5f6673;
    }

    .front {
      block-size: calc(65 * var(--u));
      background: var(--navy);
      color: #fff;
      display: flex;
      align-items: center;
      gap: calc(5 * var(--u));
      padding-inline: calc(6 * var(--u));
      box-sizing: border-box;
    }
    .mosaic {
      flex-shrink: 0;
      display: grid;
      grid-template-columns: 1fr 1fr;
      inline-size: calc(36 * var(--u));
      aspect-ratio: 1;
      border-radius: calc(1 * var(--u));
      overflow: hidden;
      box-shadow: 0 calc(1 * var(--u)) calc(3 * var(--u)) rgb(0 0 0 / 45%);
      position: relative;
      z-index: 1;
    }
    .mosaic img,
    .mosaic span {
      inline-size: 100%;
      block-size: 100%;
      object-fit: cover;
      background: #1e2b46;
    }
    .cover-text {
      position: relative;
      z-index: 1;
      min-inline-size: 0;
      margin-bottom: calc(10 * var(--u));
    }
    .kicker {
      font-size: calc(2.3 * var(--u));
      font-weight: 700;
      letter-spacing: 0.12em;
      text-transform: uppercase;
      color: #ffc15a;
    }
    .front .title {
      margin-top: calc(1.2 * var(--u));
      font-family: var(--hand);
      font-size: calc(6.2 * var(--u));
      line-height: 1.05;
      overflow-wrap: anywhere;
    }
    .desc {
      margin-top: calc(1.5 * var(--u));
      font-size: calc(2.3 * var(--u));
      color: #c9d1e3;
      display: -webkit-box;
      -webkit-line-clamp: 2;
      -webkit-box-orient: vertical;
      overflow: hidden;
    }
    .stripes {
      position: absolute;
      inset-inline: calc(30 * var(--u)) 0;
      bottom: calc(5 * var(--u));
      display: grid;
      clip-path: polygon(calc(8 * var(--u)) 0, 100% 0, 100% 100%, 0 100%);
    }
    .stripes span {
      block-size: calc(1.3 * var(--u));
    }

    .spine {
      block-size: calc(12.7 * var(--u));
      background: #0d1526;
      color: #fff;
      display: flex;
      align-items: center;
      gap: calc(3 * var(--u));
      padding-inline: calc(4 * var(--u));
      box-sizing: border-box;
    }
    .spine .no {
      display: grid;
      place-items: center;
      min-inline-size: calc(7.5 * var(--u));
      block-size: calc(7.5 * var(--u));
      border-radius: 50%;
      background: linear-gradient(135deg, #ffc15a, #ff6b5b);
      color: #0d1526;
      font-weight: 800;
      font-size: calc(3 * var(--u));
    }
    .spine .title {
      flex: 1;
      min-inline-size: 0;
      font-family: var(--hand);
      font-size: calc(4.6 * var(--u));
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .spine .tape {
      font-size: calc(2.3 * var(--u));
      font-weight: 700;
      padding: calc(0.6 * var(--u)) calc(1.5 * var(--u));
      border: 0.3mm solid #c9d1e3;
      border-radius: calc(1 * var(--u));
    }

    .flap {
      block-size: calc(16 * var(--u));
      background: var(--paper);
      display: flex;
      flex-direction: column;
      justify-content: center;
      gap: calc(1.2 * var(--u));
      padding-inline: calc(4 * var(--u));
      box-sizing: border-box;
      font-size: calc(2.3 * var(--u));
    }
    .flap span:last-child {
      color: #5f6673;
    }
    .flap strong {
      color: #b2412c;
    }

    @media print {
      .jcard {
        --u: 1mm;
        margin: 0;
        box-shadow: none;
      }
    }
  `,
})
export class CassetteCard {
  readonly mixlist = input.required<MixlistDetail>();
  readonly covers = input.required<(string | null)[]>();
  readonly sides = input.required<CassetteSides<Track>>();

  protected readonly stripes = GROOVE_COLORS;
  private readonly rows = computed(() => Math.max(this.sides().a.length, this.sides().b.length));
  /** Fold-out panels for the tracklist: one for most mixlists, two for the longest. */
  protected readonly panels = computed(() =>
    Math.min(MAX_PANELS, Math.max(1, Math.ceil((this.rows() * ROW_MM + CHROME_MM) / PANEL_MM))),
  );
  /** Row height in mm: full size, or smaller print for playlists too long for two panels. */
  protected readonly rowMm = computed(() =>
    Math.min(ROW_MM, (this.panels() * PANEL_MM - CHROME_MM) / Math.max(1, this.rows())),
  );
  protected readonly folds = computed(() =>
    Array.from({ length: this.panels() - 1 }, (_, i) => i + 1),
  );
  /** Always four tiles; a mixlist with fewer distinct covers repeats them. */
  protected readonly mosaic = computed(() => {
    const covers = this.covers().filter(Boolean);
    return covers.length
      ? [0, 1, 2, 3].map((i) => covers[i % covers.length])
      : [null, null, null, null];
  });
}

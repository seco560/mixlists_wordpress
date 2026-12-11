import { ChangeDetectionStrategy, Component, computed, input, signal } from '@angular/core';
import { Track } from '../../core/models';
import { FEATURE_FIELDS, FeatureField, FeatureSort, featureChart } from './audio-features';

/**
 * One bar per track for one audio feature at a time, in playback order or
 * sorted by value (ported from the Flutter app). Tracks without data get a
 * muted stub instead of a misleading zero. The bars are a real list, so screen
 * readers get every track and value in the order shown.
 */
@Component({
  selector: 'app-audio-feature-chart',
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <div class="controls">
      <label>
        <span class="visually-hidden">Audio feature</span>
        <select (change)="selectField($event)">
          @for (option of fields; track option.value) {
            <option [value]="option.value" [selected]="field() === option.value">
              {{ option.label }}
            </option>
          }
        </select>
      </label>
      <fieldset class="segmented">
        <legend class="visually-hidden">Sort tracks by</legend>
        @for (option of sorts(); track option.value) {
          <label [class.active]="sort() === option.value">
            <input
              type="radio"
              name="audio-feature-sort"
              [value]="option.value"
              [checked]="sort() === option.value"
              (change)="sort.set(option.value)"
            />
            {{ option.label }}
          </label>
        }
      </fieldset>
    </div>

    @if (chart().ticks.length) {
      <div class="chart">
        <div class="axis" aria-hidden="true">
          @for (tick of chart().ticks; track $index) {
            <span>{{ tick }}</span>
          }
        </div>
        <!-- Focusable, so the keyboard can scroll a long mixlist sideways. -->
        <div
          class="scroller"
          tabindex="0"
          role="group"
          [attr.aria-label]="fieldLabel() + ' by track'"
        >
          <ol>
            @for (bar of chart().bars; track bar.track.position) {
              <li
                [title]="
                  bar.track.song.name +
                  '\\n' +
                  bar.track.song.artists +
                  '\\n' +
                  (bar.value ?? 'No data')
                "
              >
                <span class="plot" aria-hidden="true">
                  <span
                    class="bar"
                    [class.empty]="bar.value === null"
                    [style.block-size.%]="bar.percent"
                  ></span>
                </span>
                <img
                  [src]="bar.track.album.cover_image_url"
                  alt=""
                  loading="lazy"
                  width="24"
                  height="24"
                />
                <span class="position">{{ bar.track.position }}</span>
                <span class="visually-hidden"
                  >{{ bar.track.song.name }}, {{ bar.track.song.artists }}:
                  {{ bar.value ?? 'no data' }}</span
                >
              </li>
            }
          </ol>
        </div>
      </div>
    } @else {
      <p class="muted">
        No {{ fieldLabel().toLowerCase() }} data for this {{ noun().toLowerCase() }} yet.
      </p>
    }
  `,
  styles: `
    :host {
      display: block;
      --plot-height: 7.5rem;
    }
    .controls {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 0.5rem 0.75rem;
      margin-bottom: 1rem;
    }
    .chart {
      display: flex;
    }
    .axis {
      flex: none;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      inline-size: 4.25rem;
      block-size: var(--plot-height);
      border-inline-end: 1px solid var(--border);
      font-size: 0.75rem;
      line-height: 1;
      text-align: end;
      color: var(--text-muted);
      font-variant-numeric: tabular-nums;
    }
    .axis span::after {
      content: '';
      display: inline-block;
      inline-size: 5px;
      margin-inline-start: 4px;
      border-top: 1px solid var(--border);
      vertical-align: middle;
    }
    .scroller {
      flex: 1;
      min-inline-size: 0;
      overflow-x: auto;
    }
    ol {
      display: flex;
      gap: 2px;
      list-style: none;
      margin: 0;
      padding: 0 0 0.6rem 2px;
    }
    li {
      /* Contains the absolutely positioned .visually-hidden text while scrolling. */
      position: relative;
      flex: none;
      display: flex;
      flex-direction: column;
      align-items: center;
      inline-size: 28px;
    }
    .plot {
      display: flex;
      align-items: flex-end;
      inline-size: 100%;
      block-size: var(--plot-height);
      margin-bottom: 4px;
    }
    .bar {
      inline-size: 100%;
      min-block-size: 2px;
      border-radius: 4px 4px 0 0;
      background: var(--accent);
    }
    .bar.empty {
      min-block-size: 6px;
      background: var(--surface-3);
    }
    img {
      border-radius: 3px;
      object-fit: cover;
      background: var(--surface-3);
    }
    .position {
      margin-top: 2px;
      font-size: 0.8rem;
      font-weight: 700;
      font-variant-numeric: tabular-nums;
    }
  `,
})
export class AudioFeatureChart {
  readonly tracks = input.required<Track[]>();
  /** What this playlist is called: "Mixlist" or "Playlist". */
  readonly noun = input('Mixlist');

  protected readonly fields = FEATURE_FIELDS;
  protected readonly field = signal<FeatureField>('danceability');
  protected readonly sort = signal<FeatureSort>('track');

  protected readonly sorts = computed<{ value: FeatureSort; label: string }[]>(() => [
    { value: 'track', label: `${this.noun()} order` },
    { value: 'ascending', label: 'Low → High' },
    { value: 'descending', label: 'High → Low' },
  ]);
  protected readonly fieldLabel = computed(
    () => FEATURE_FIELDS.find((f) => f.value === this.field())?.label ?? '',
  );
  protected readonly chart = computed(() => featureChart(this.tracks(), this.field(), this.sort()));

  protected selectField(event: Event): void {
    this.field.set((event.target as HTMLSelectElement).value as FeatureField);
  }
}

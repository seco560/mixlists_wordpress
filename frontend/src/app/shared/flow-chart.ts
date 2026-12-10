import { ChangeDetectionStrategy, Component, computed, input } from '@angular/core';
import { Track } from '../core/models';

type Feature = 'energy' | 'valence' | 'danceability';

interface Series {
  feature: Feature;
  label: string;
  path: string;
  points: { x: number; y: number; value: number; title: string }[];
}

const WIDTH = 600;
const HEIGHT = 140;
const PAD = 12;

/**
 * The "flow" of a mixlist: energy, mood (valence) and danceability per track,
 * in playback order. Tracks without audio features leave gaps. Screen
 * readers get a text summary; each dot has a tooltip with the exact value.
 */
@Component({
  selector: 'app-flow-chart',
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    @if (hasData()) {
      <figure class="flow">
        <svg
          [attr.viewBox]="'0 0 ' + width + ' ' + height"
          role="img"
          [attr.aria-label]="summary()"
        >
          <line
            class="axis"
            [attr.x1]="pad"
            [attr.x2]="width - pad"
            [attr.y1]="height / 2"
            [attr.y2]="height / 2"
          />
          @for (s of series(); track s.feature) {
            <path [class]="'line ' + s.feature" [attr.d]="s.path" />
            @for (p of s.points; track $index) {
              <circle [class]="'dot ' + s.feature" [attr.cx]="p.x" [attr.cy]="p.y" r="3">
                <title>{{ p.title }}</title>
              </circle>
            }
          }
        </svg>
        <figcaption>
          @for (s of series(); track s.feature) {
            <span class="key"
              ><span [class]="'swatch ' + s.feature" aria-hidden="true"></span>{{ s.label }}</span
            >
          }
          <span class="hint">across {{ tracks().length }} tracks, first to last</span>
        </figcaption>
      </figure>
    }
  `,
  styles: `
    .flow {
      margin: 0;
    }
    svg {
      inline-size: 100%;
      block-size: auto;
      display: block;
    }
    .axis {
      stroke: var(--border);
      stroke-dasharray: 4 4;
    }
    .line {
      fill: none;
      stroke-width: 2;
      stroke-linejoin: round;
    }
    .dot {
      stroke: var(--surface-1);
      stroke-width: 1;
    }
    .energy {
      stroke: var(--chart-1);
      fill: var(--chart-1);
      background: var(--chart-1);
    }
    .valence {
      stroke: var(--chart-2);
      fill: var(--chart-2);
      background: var(--chart-2);
    }
    .danceability {
      stroke: var(--chart-3);
      fill: var(--chart-3);
      background: var(--chart-3);
    }
    figcaption {
      display: flex;
      flex-wrap: wrap;
      gap: 0.25rem 1rem;
      font-size: 0.8rem;
      color: var(--text-muted);
      margin-top: 0.4rem;
    }
    .key {
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
    }
    .swatch {
      inline-size: 0.8rem;
      block-size: 0.25rem;
      border-radius: 2px;
      display: inline-block;
    }
  `,
})
export class FlowChart {
  readonly tracks = input.required<Track[]>();

  protected readonly width = WIDTH;
  protected readonly height = HEIGHT;
  protected readonly pad = PAD;

  protected readonly hasData = computed(
    () => this.tracks().filter((t) => t.audio_features?.energy != null).length >= 2,
  );

  protected readonly series = computed<Series[]>(() => {
    const tracks = this.tracks();
    const step = tracks.length > 1 ? (WIDTH - PAD * 2) / (tracks.length - 1) : 0;
    const features: { feature: Feature; label: string }[] = [
      { feature: 'energy', label: 'Energy' },
      { feature: 'valence', label: 'Mood (valence)' },
      { feature: 'danceability', label: 'Danceability' },
    ];
    return features.map(({ feature, label }) => {
      const points: Series['points'] = [];
      let path = '';
      let penUp = true;
      tracks.forEach((track, i) => {
        const value = track.audio_features?.[feature];
        if (value == null) {
          penUp = true;
          return;
        }
        const x = PAD + i * step;
        const y = PAD + (1 - value) * (HEIGHT - PAD * 2);
        path += `${penUp ? 'M' : 'L'}${x.toFixed(1)},${y.toFixed(1)} `;
        penUp = false;
        points.push({
          x,
          y,
          value,
          title: `${track.position}. ${track.song.name}: ${label} ${Math.round(value * 100)}%`,
        });
      });
      return { feature, label, path, points };
    });
  });

  protected readonly summary = computed(() => {
    const energy = this.series()[0].points;
    if (!energy.length) {
      return 'No audio features';
    }
    const first = Math.round(energy[0].value * 100);
    const last = Math.round(energy[energy.length - 1].value * 100);
    return `Energy, mood and danceability per track. Energy goes from ${first}% on the first track to ${last}% on the last.`;
  });
}

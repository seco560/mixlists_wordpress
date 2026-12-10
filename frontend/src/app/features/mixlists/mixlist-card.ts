import { DatePipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, input } from '@angular/core';
import { RouterLink } from '@angular/router';
import { MixlistSummary } from '../../core/models';
import { CoverMosaic } from '../../shared/cover-mosaic';
import { PluralPipe } from '../../core/format';

@Component({
  selector: 'app-mixlist-card',
  imports: [RouterLink, CoverMosaic, DatePipe, PluralPipe],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <a class="card mixlist-card" [routerLink]="['/mixlists', mixlist().slug]">
      <app-cover-mosaic [covers]="mixlist().cover_art" [size]="72" />
      <span class="body">
        <span class="number">#{{ mixlist().number }}</span>
        <span class="title">{{ mixlist().title }}</span>
        <span class="meta">
          {{ mixlist().date_created | date: 'MMM y' }} ·
          {{ mixlist().track_count | plural: 'track' }}
          @if (mixlist().has_story) {
            <span class="chip story">Story</span>
          }
        </span>
      </span>
    </a>
  `,
  styles: `
    .mixlist-card {
      display: flex;
      gap: 0.8rem;
      padding: 0.6rem;
      text-decoration: none;
      color: inherit;
      block-size: 100%;
      transition: border-color 0.15s;
    }
    .mixlist-card:hover {
      border-color: var(--accent);
    }
    .body {
      display: flex;
      flex-direction: column;
      min-inline-size: 0;
      gap: 0.1rem;
    }
    .number {
      font-size: 0.75rem;
      color: var(--text-muted);
      font-variant-numeric: tabular-nums;
    }
    .title {
      font-weight: 600;
      overflow-wrap: anywhere;
    }
    .meta {
      font-size: 0.8rem;
      color: var(--text-muted);
      display: flex;
      gap: 0.4rem;
      align-items: center;
      flex-wrap: wrap;
    }
    .story {
      color: var(--accent);
      border-color: currentColor;
      background: transparent;
    }
  `,
})
export class MixlistCard {
  readonly mixlist = input.required<MixlistSummary>();
}

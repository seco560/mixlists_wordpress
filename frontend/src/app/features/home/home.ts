import { ChangeDetectionStrategy, Component, computed, inject } from '@angular/core';
import { RouterLink } from '@angular/router';
import { apiResource } from '../../core/api-resource';
import { Api } from '../../core/api';
import { FilterStore } from '../../core/filter-store';
import { MixlistSummary } from '../../core/models';
import { pageTitle } from '../../core/page-title';
import { ResourceState } from '../../shared/resource-state';
import { MixlistCard } from '../mixlists/mixlist-card';
import { MixlistRecord } from './mixlist-record';

@Component({
  selector: 'app-home',
  imports: [RouterLink, MixlistCard, ResourceState, MixlistRecord],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <section class="hero">
      <div class="intro">
        <p class="eyebrow">The Mixlists Project</p>
        <h1>Sequenced playlists, not meant to be shuffled.</h1>
        <p class="lede">
          {{ mixlistCount() ?? '…' }} {{ filter.pluralNoun().toLowerCase() }} made since
          {{ sinceYear() ?? '…' }}, the stories behind them, and every song, artist and album that
          stitches them together.
        </p>
        <p class="actions">
          <a class="button primary" routerLink="/mixlists"
            >Browse {{ filter.pluralNoun().toLowerCase() }}</a
          >
          <a class="button" routerLink="/artists">Artists</a>
          <a class="button" routerLink="/genres">Genres</a>
        </p>
      </div>
      @if (mixlists.value(); as list) {
        <app-mixlist-record
          [mixlists]="list"
          [noun]="filter.pluralNoun().toLowerCase()"
          [singular]="filter.noun().toLowerCase()"
        />
      }
    </section>

    <section aria-labelledby="stories-heading">
      <h2 id="stories-heading">With a story</h2>
      <p class="muted">
        The write-ups are WordPress posts, edited in the block editor. That's the editorial layer
        the Flutter app never had.
      </p>
      <app-resource-state [ref]="mixlists" />
      <ul class="grid-list">
        @for (mixlist of withStories(); track mixlist.id) {
          <li><app-mixlist-card [mixlist]="mixlist" /></li>
        } @empty {
          @if (mixlists.value()) {
            <li class="muted">
              None of the {{ filter.pluralNoun().toLowerCase() }} has a write-up yet.
            </li>
          }
        }
      </ul>
    </section>
  `,
  styles: `
    .hero {
      padding-block: 1.5rem 1rem;
      display: grid;
      gap: 1.5rem 3rem;
      align-items: center;
      justify-items: center;
    }
    .intro {
      max-inline-size: 46rem;
      justify-self: start;
    }
    @media (min-width: 56rem) {
      .hero {
        grid-template-columns: minmax(0, 1fr) minmax(16rem, 24rem);
      }
    }
    .lede {
      font-size: 1.1rem;
      color: var(--text-muted);
    }
    .actions {
      display: flex;
      flex-wrap: wrap;
      gap: 0.5rem;
    }
    .button {
      display: inline-block;
      padding: 0.5rem 1rem;
      border-radius: 999px;
      border: 1px solid var(--border);
      background: var(--surface-2);
      color: var(--text);
      text-decoration: none;
    }
    .button.primary {
      background: var(--accent);
      color: var(--on-accent);
      border-color: var(--accent);
    }
  `,
})
export class Home {
  private readonly api = inject(Api);
  protected readonly filter = inject(FilterStore);

  protected readonly mixlists = apiResource<MixlistSummary[]>(() => this.api.url('mixlists'));
  protected readonly mixlistCount = computed(() => this.mixlists.value()?.length);
  /** The list is oldest first, so the first dated one sets the year. */
  protected readonly sinceYear = computed(() =>
    this.mixlists
      .value()
      ?.find((m) => m.date_created)
      ?.date_created?.slice(0, 4),
  );
  protected readonly withStories = computed(() =>
    (this.mixlists.value() ?? []).filter((m) => m.has_story),
  );

  constructor() {
    pageTitle(() => null);
  }
}

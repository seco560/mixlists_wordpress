import { ChangeDetectionStrategy, Component, computed, inject, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { apiResource } from '../../core/api-resource';
import { Api } from '../../core/api';
import { FilterStore } from '../../core/filter-store';
import { Genre } from '../../core/models';
import { pageTitle } from '../../core/page-title';
import { ResourceState } from '../../shared/resource-state';

/** Genre index; chips scale with how many artists carry the genre. */
@Component({
  selector: 'app-genre-list',
  imports: [RouterLink, ResourceState],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <header class="page-header">
      <div>
        <h1>Genres</h1>
        <p class="meta">
          {{ genres.value()?.length ?? '…' }} genres across artists on
          {{ filter.pluralNoun().toLowerCase() }}
        </p>
      </div>
      <button
        type="button"
        class="tools"
        (click)="byCount.set(!byCount())"
        [attr.aria-pressed]="byCount()"
      >
        {{ byCount() ? 'Sorted by artists' : 'Sorted A–Z' }}
      </button>
    </header>
    <app-resource-state [ref]="genres" />
    <ul class="cloud">
      @for (genre of shown(); track genre.slug) {
        <li>
          <a
            class="chip"
            [routerLink]="['/genres', genre.slug]"
            [style.font-size.rem]="size(genre.artist_count)"
          >
            {{ genre.name }} <span class="count">{{ genre.artist_count }}</span>
          </a>
        </li>
      }
    </ul>
  `,
  styles: `
    .tools {
      margin-inline-start: auto;
    }
    .cloud {
      display: flex;
      flex-wrap: wrap;
      gap: 0.5rem;
      list-style: none;
      padding: 0;
      margin: 0;
      align-items: center;
    }
    .count {
      opacity: 0.7;
      font-variant-numeric: tabular-nums;
    }
  `,
})
export class GenreList {
  private readonly api = inject(Api);
  protected readonly filter = inject(FilterStore);
  protected readonly byCount = signal(false);
  protected readonly genres = apiResource<Genre[]>(() => this.api.url('genres'));

  private readonly max = computed(() =>
    Math.max(1, ...(this.genres.value() ?? []).map((g) => g.artist_count)),
  );
  protected readonly shown = computed(() => {
    const list = this.genres.value() ?? [];
    return this.byCount() ? [...list].sort((a, b) => b.artist_count - a.artist_count) : list;
  });

  constructor() {
    pageTitle(() => 'Genres');
  }

  protected size(count: number): number {
    return 0.78 + 0.6 * Math.sqrt(count / this.max());
  }
}

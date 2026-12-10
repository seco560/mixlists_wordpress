import {
  ChangeDetectionStrategy,
  Component,
  computed,
  effect,
  inject,
  input,
  numberAttribute,
} from '@angular/core';
import { Router, RouterLink } from '@angular/router';
import { apiResource } from '../../core/api-resource';
import { Api } from '../../core/api';
import { DurationPipe, PluralPipe } from '../../core/format';
import { FilterStore } from '../../core/filter-store';
import { SongListItem } from '../../core/models';
import { pageTitle } from '../../core/page-title';
import { ResourceState } from '../../shared/resource-state';
import { ExplicitBadge } from '../../shared/explicit-badge';

type SongSort = 'name' | 'mixlist_count' | 'artist';
const PER_PAGE = 50;

/**
 * Server-paginated songs. Page and sort live in the URL (?page=&sort=), so
 * they survive reloads and back/forward; totals come from X-WP-Total headers.
 */
@Component({
  selector: 'app-song-list',
  imports: [RouterLink, DurationPipe, PluralPipe, ResourceState, ExplicitBadge],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <header class="page-header">
      <div>
        <h1>Songs</h1>
        <p class="meta">
          @if (total() !== undefined) {
            {{ total()! | plural: 'song' }}
          } @else {
            … songs
          }
          on {{ filter.pluralNoun().toLowerCase() }}
        </p>
      </div>
      <label class="tools">
        Sort
        <select [value]="sortKey()" (change)="go(1, $any($event.target).value)">
          <option value="name">Title</option>
          <option value="artist">Artist</option>
          <option value="mixlist_count">Most {{ filter.pluralNoun().toLowerCase() }}</option>
        </select>
      </label>
    </header>

    <app-resource-state [ref]="songs" />
    @if (songs.value(); as list) {
      <div class="table-scroll" [attr.aria-busy]="songs.isLoading()">
        <table class="data-table">
          <caption class="visually-hidden">
            Songs, page
            {{
              page()
            }}
            of
            {{
              totalPages()
            }}
          </caption>
          <thead>
            <tr>
              <th scope="col">Title</th>
              <th scope="col" class="hide-sm">Album</th>
              <th scope="col" class="num">{{ filter.pluralNoun() }}</th>
              <th scope="col" class="num hide-sm">Time</th>
            </tr>
          </thead>
          <tbody>
            @for (song of list; track song.id) {
              <tr>
                <td>
                  <a [routerLink]="['/songs', song.slug]" class="song">{{ song.name }}</a>
                  @if (song.explicit) {
                    <app-explicit-badge />
                  }
                  <div class="muted small">
                    <a [routerLink]="['/artists', song.artist_slug]">{{ song.artists }}</a>
                  </div>
                </td>
                <td class="hide-sm">
                  <a [routerLink]="['/albums', song.album.slug]">{{ song.album.name }}</a>
                </td>
                <td class="num">{{ song.mixlist_count }}</td>
                <td class="num hide-sm">{{ song.duration_ms | duration }}</td>
              </tr>
            }
          </tbody>
        </table>
      </div>

      <nav class="pager" aria-label="Pagination">
        <button type="button" [disabled]="page() <= 1" (click)="go(page() - 1)">Previous</button>
        <span aria-live="polite">Page {{ page() }} of {{ totalPages() }}</span>
        <button type="button" [disabled]="page() >= totalPages()" (click)="go(page() + 1)">
          Next
        </button>
      </nav>
    }
  `,
  styles: `
    .tools {
      margin-inline-start: auto;
    }
    .song {
      font-weight: 600;
      color: var(--text);
      text-decoration: none;
    }
    .small {
      font-size: 0.85rem;
    }
    .small a {
      color: inherit;
    }
    .pager {
      display: flex;
      gap: 1rem;
      align-items: center;
      justify-content: center;
      margin-top: 1rem;
    }
    @media (max-width: 40rem) {
      .hide-sm {
        display: none;
      }
    }
  `,
})
export class SongList {
  /** Bound from query params. */
  readonly page = input(1, { transform: toPage });
  readonly sort = input<string>();

  private readonly api = inject(Api);
  private readonly router = inject(Router);
  protected readonly filter = inject(FilterStore);

  protected readonly sortKey = computed<SongSort>(() => {
    const sort = this.sort();
    return sort === 'artist' || sort === 'mixlist_count' ? sort : 'name';
  });

  protected readonly songs = apiResource<SongListItem[]>(() =>
    this.api.url('songs', { page: this.page(), per_page: PER_PAGE, orderby: this.sortKey() }),
  );

  protected readonly total = computed(() => {
    const header = this.songs.headers()?.get('X-WP-Total');
    return header ? Number(header) : undefined;
  });
  protected readonly totalPages = computed(() =>
    Math.max(1, Math.ceil((this.total() ?? 0) / PER_PAGE)),
  );

  constructor() {
    pageTitle(() => 'Songs');
    // Past the last page (an old link, or a filter switch that shrank the
    // list): go to the last page instead of showing an empty table.
    effect(() => {
      const total = this.total();
      if (total !== undefined && this.page() > this.totalPages()) {
        this.go(this.totalPages(), this.sortKey(), true);
      }
    });
  }

  protected go(page: number, sort: string = this.sortKey(), replaceUrl = false): void {
    this.router.navigate([], {
      queryParams: { page, sort },
      queryParamsHandling: 'merge',
      replaceUrl,
    });
  }
}

/** `?page=` as a whole page number >= 1 ("2.5" -> 2, "abc" -> 1); the API rejects fractions. */
export function toPage(value: unknown): number {
  return Math.max(1, Math.floor(numberAttribute(value, 1)));
}

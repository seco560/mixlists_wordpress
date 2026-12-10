import { ChangeDetectionStrategy, Component, computed, inject, input, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { Api } from '../../core/api';
import { FilterStore } from '../../core/filter-store';
import { ArtistSummary, NameRef } from '../../core/models';
import { pageTitle } from '../../core/page-title';
import { canonicalSlug } from '../../core/slug';
import { ArtistAvatar } from '../../shared/artist-avatar';
import { ResourceState } from '../../shared/resource-state';
import { PluralPipe } from '../../core/format';
import { LowerCasePipe } from '@angular/common';
import { apiResource } from '../../core/api-resource';

type SortKey = 'name' | 'mixlist_count' | 'unique_song_count';

/** All artists, or one genre's artists when routed as /genres/:genre. */
@Component({
  selector: 'app-artist-list',
  imports: [RouterLink, FormsModule, ArtistAvatar, ResourceState, PluralPipe, LowerCasePipe],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    @if (!artists.error()) {
      <header class="page-header">
        <div>
          @if (genre()) {
            <p class="eyebrow"><a routerLink="/genres">Genres</a></p>
          }
          <h1>{{ genre() ? (genreName() ?? '…') : 'Artists' }}</h1>
          <p class="meta">
            {{ artists.value() ? (shown().length | plural: 'artist') : '…' }} on
            {{ filter.pluralNoun().toLowerCase() }}
          </p>
        </div>
        <div class="tools">
          <label>
            <span class="visually-hidden">Filter artists by name</span>
            <input
              type="search"
              placeholder="Filter by name"
              [ngModel]="query()"
              (ngModelChange)="query.set($event)"
            />
          </label>
          <label>
            Sort
            <select [ngModel]="sort()" (ngModelChange)="sort.set($event)">
              <option value="name">Name</option>
              <option value="mixlist_count">Most {{ filter.pluralNoun().toLowerCase() }}</option>
              <option value="unique_song_count">Most songs</option>
            </select>
          </label>
        </div>
      </header>
    }

    <app-resource-state [ref]="artists" />
    <ul class="grid-list">
      @for (artist of shown(); track artist.id) {
        <li>
          <a class="card artist" [routerLink]="['/artists', artist.slug]">
            <app-artist-avatar [name]="artist.name" [src]="artist.image_url" [size]="48" />
            <span>
              <span class="name">{{ artist.name }}</span>
              <span class="meta">
                {{ artist.mixlist_count | plural: filter.noun() : filter.pluralNoun() | lowercase }}
                · {{ artist.unique_song_count | plural: 'song' }}
              </span>
            </span>
          </a>
        </li>
      }
    </ul>
  `,
  styles: `
    .tools {
      display: flex;
      flex-wrap: wrap;
      gap: 0.75rem;
      align-items: center;
      margin-inline-start: auto;
    }
    .artist {
      display: flex;
      gap: 0.75rem;
      align-items: center;
      padding: 0.6rem;
      color: inherit;
      text-decoration: none;
    }
    .artist:hover {
      border-color: var(--accent);
    }
    .name {
      display: block;
      font-weight: 600;
    }
    .meta {
      font-size: 0.8rem;
      color: var(--text-muted);
    }
  `,
})
export class ArtistList {
  /** Bound from `/genres/:genre` (the genre's slug); undefined on `/artists`. */
  readonly genre = input<string>();

  private readonly api = inject(Api);
  protected readonly filter = inject(FilterStore);
  protected readonly query = signal('');
  protected readonly sort = signal<SortKey>('name');

  protected readonly artists = apiResource<ArtistSummary[]>(() =>
    this.api.url('artists', { genre: this.genre() }),
  );

  protected readonly shown = computed(() => {
    const q = this.query().trim().toLocaleLowerCase();
    const sort = this.sort();
    const list = (this.artists.value() ?? []).filter(
      (a) => !q || a.name.toLocaleLowerCase().includes(q),
    );
    return sort === 'name'
      ? list
      : [...list].sort((a, b) => b[sort] - a[sort] || a.name.localeCompare(b.name));
  });

  /** The genre as the artists carry it; the URL only has the slug (or, from an old link, the name). */
  private readonly genreRef = computed((): NameRef | undefined => {
    const genre = this.genre();
    for (const artist of genre === undefined ? [] : (this.artists.value() ?? [])) {
      const match = artist.genres.find((g) => g.slug === genre || g.name === genre);
      if (match) {
        return match;
      }
    }
    return undefined;
  });
  protected readonly genreName = computed(() =>
    this.genre() && this.artists.value() ? (this.genreRef()?.name ?? this.genre()) : undefined,
  );

  constructor() {
    pageTitle(() =>
      this.artists.error() ? 'Not found' : this.genre() ? this.genreName() : 'Artists',
    );
    // An old link held the name (/genres/pop%20punk): swap in the slug.
    canonicalSlug(() => this.genreRef()?.slug, 'genre');
  }
}

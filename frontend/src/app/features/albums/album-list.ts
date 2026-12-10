import { ChangeDetectionStrategy, Component, computed, inject, input, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { apiResource } from '../../core/api-resource';
import { Api } from '../../core/api';
import { PluralPipe, YearPipe } from '../../core/format';
import { FilterStore } from '../../core/filter-store';
import { AlbumSummary } from '../../core/models';
import { pageTitle } from '../../core/page-title';
import { canonicalSlug } from '../../core/slug';
import { ResourceState } from '../../shared/resource-state';

/** All albums as a cover grid, or one label's albums when routed as /labels/:label. */
@Component({
  selector: 'app-album-list',
  imports: [RouterLink, FormsModule, YearPipe, ResourceState, PluralPipe],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    @if (!albums.error()) {
      <header class="page-header">
        <div>
          @if (label()) {
            <p class="eyebrow"><a routerLink="/labels">Labels</a></p>
          }
          <h1>{{ label() ? (labelName() ?? '…') : 'Albums' }}</h1>
          <p class="meta">
            {{ albums.value() ? (shown().length | plural: 'album') : '…' }} with songs on
            {{ filter.pluralNoun().toLowerCase() }}
          </p>
        </div>
        <label class="tools">
          <span class="visually-hidden">Filter albums by name, artist or year</span>
          <input
            type="search"
            placeholder="Filter by name, artist, year"
            [ngModel]="query()"
            (ngModelChange)="query.set($event)"
          />
        </label>
      </header>
    }

    <app-resource-state [ref]="albums" />
    <ul class="covers">
      @for (album of shown(); track album.id) {
        <li>
          <a [routerLink]="['/albums', album.slug]">
            <img [src]="album.cover_image_url" alt="" loading="lazy" width="200" height="200" />
            <span class="name">{{ album.name }}</span>
            <span class="muted">{{ album.artist_name }} · {{ album.release_date | year }}</span>
          </a>
        </li>
      }
    </ul>
  `,
  styles: `
    .tools {
      margin-inline-start: auto;
    }
    .covers {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(min(45%, 10rem), 1fr));
      gap: 1.25rem 1rem;
      list-style: none;
      margin: 0;
      padding: 0;
    }
    a {
      display: flex;
      flex-direction: column;
      color: inherit;
      text-decoration: none;
      font-size: 0.85rem;
    }
    img {
      inline-size: 100%;
      block-size: auto;
      aspect-ratio: 1;
      object-fit: cover;
      border-radius: var(--radius-sm);
      background: var(--surface-3);
      margin-bottom: 0.4rem;
    }
    a:hover img {
      outline: 2px solid var(--accent);
    }
    .name {
      font-weight: 600;
    }
  `,
})
export class AlbumList {
  /** Bound from `/labels/:label` (the label's slug); undefined on `/albums`. */
  readonly label = input<string>();

  private readonly api = inject(Api);
  protected readonly filter = inject(FilterStore);
  protected readonly query = signal('');

  protected readonly albums = apiResource<AlbumSummary[]>(() =>
    this.api.url('albums', { label: this.label() }),
  );

  protected readonly shown = computed(() => {
    const q = this.query().trim().toLocaleLowerCase();
    const list = this.albums.value() ?? [];
    if (!q) {
      return list;
    }
    return list.filter(
      (a) =>
        a.name.toLocaleLowerCase().includes(q) ||
        a.artist_name.toLocaleLowerCase().includes(q) ||
        (a.release_date ?? '').startsWith(q),
    );
  });

  /** The label as its albums spell it; the URL only has the slug. */
  protected readonly labelName = computed(() => {
    const label = this.label();
    const albums = this.albums.value();
    if (label === undefined || albums === undefined) {
      return undefined;
    }
    const match = albums.find((a) => a.record_label_slug === label || a.record_label === label);
    return match?.record_label ?? label;
  });

  constructor() {
    pageTitle(() =>
      this.albums.error() ? 'Not found' : this.label() ? this.labelName() : 'Albums',
    );
    // An old link held the name (/labels/Big%20Scary%20Monsters): swap in the slug.
    canonicalSlug(() => {
      const label = this.label();
      return (
        this.albums.value()?.find((a) => a.record_label === label)?.record_label_slug ?? undefined
      );
    }, 'label');
  }
}

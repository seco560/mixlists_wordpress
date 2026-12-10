import { ChangeDetectionStrategy, Component, inject, input } from '@angular/core';
import { RouterLink } from '@angular/router';
import { apiResource } from '../../core/api-resource';
import { Api } from '../../core/api';
import { SpotifyUrlPipe, YearPipe } from '../../core/format';
import { FilterStore } from '../../core/filter-store';
import { AlbumDetail } from '../../core/models';
import { pageTitle } from '../../core/page-title';
import { AlsoOn } from '../../shared/also-on';
import { ResourceState } from '../../shared/resource-state';
import { ExplicitBadge } from '../../shared/explicit-badge';
import { canonicalSlug, idFromSlug } from '../../core/slug';

@Component({
  selector: 'app-album-detail',
  imports: [RouterLink, YearPipe, SpotifyUrlPipe, AlsoOn, ResourceState, ExplicitBadge],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <app-resource-state [ref]="album" />

    @if (album.value(); as a) {
      <article [attr.aria-busy]="album.isLoading()">
        <header class="page-header">
          <img
            class="cover"
            [src]="a.cover_image_url"
            alt="Cover of {{ a.name }}"
            width="180"
            height="180"
          />
          <div>
            <p class="eyebrow">Album · {{ a.release_date | year }}</p>
            <h1>{{ a.name }}</h1>
            <p class="meta">
              <a [routerLink]="['/artists', a.artist_slug]">{{ a.artist_name }}</a>
              @if (a.record_label_slug) {
                <a [routerLink]="['/labels', a.record_label_slug]">{{ a.record_label }}</a>
              }
              @if (a.spotify_uri | spotifyUrl; as url) {
                <a [href]="url" target="_blank" rel="noopener"
                  >Spotify<span class="visually-hidden"> (opens in a new tab)</span></a
                >
              }
            </p>
          </div>
        </header>

        <h2>Songs on {{ filter.pluralNoun().toLowerCase() }}</h2>
        @if (!a.songs.length) {
          <p class="muted">None under the current filter.</p>
        }
        <ol class="row-list">
          @for (song of a.songs; track song.id) {
            <li>
              <span class="track-no"
                ><span class="visually-hidden">Track </span>{{ song.track_number }}</span
              >
              <div>
                <a [routerLink]="['/songs', song.slug]" class="song">{{ song.name }}</a>
                @if (song.explicit) {
                  <app-explicit-badge />
                }
                @if (song.is_credited) {
                  <div class="muted small">
                    <a [routerLink]="['/artists', song.artist_slug]">{{ song.artists }}</a>
                  </div>
                }
                <app-also-on [mixlists]="song.mixlists" label="On" [songId]="song.id" />
              </div>
            </li>
          }
        </ol>
      </article>
    }
  `,
  styles: `
    .cover {
      border-radius: var(--radius);
      object-fit: cover;
      background: var(--surface-3);
      box-shadow: var(--shadow);
      max-inline-size: 45vw;
      block-size: auto;
    }
    .row-list li {
      align-items: flex-start;
    }
    .track-no {
      inline-size: 1.5rem;
      text-align: end;
      color: var(--text-muted);
      font-variant-numeric: tabular-nums;
    }
    .song {
      font-weight: 600;
      color: var(--text);
      text-decoration: none;
    }
    .small {
      font-size: 0.85rem;
    }
  `,
})
export class AlbumDetailPage {
  /** Bound from the `:id` route param, "{id}-{name}"; only the id is used. */
  readonly id = input.required({ transform: idFromSlug });

  private readonly api = inject(Api);
  protected readonly filter = inject(FilterStore);
  protected readonly album = apiResource<AlbumDetail>(() => this.api.url(`albums/${this.id()}`));

  constructor() {
    pageTitle(() => this.album.value()?.name ?? (this.album.error() ? 'Not found' : undefined));
    canonicalSlug(() => {
      const album = this.album.value();
      return album?.id === this.id() ? album.slug : undefined;
    });
  }
}

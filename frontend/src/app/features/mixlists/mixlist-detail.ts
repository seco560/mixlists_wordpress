import { DOCUMENT, DatePipe } from '@angular/common';
import {
  ChangeDetectionStrategy,
  Component,
  afterRenderEffect,
  computed,
  inject,
  input,
} from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { apiResource } from '../../core/api-resource';
import { APP_CONFIG } from '../../core/app-config';
import { Api } from '../../core/api';
import { DurationPipe, PluralPipe, SpotifyUrlPipe, YearPipe } from '../../core/format';
import { FilterStore } from '../../core/filter-store';
import { MixlistDetail } from '../../core/models';
import { pageTitle } from '../../core/page-title';
import { songAnchor } from '../../core/slug';
import { AlsoOn } from '../../shared/also-on';
import { CoverMosaic } from '../../shared/cover-mosaic';
import { ResourceState } from '../../shared/resource-state';
import { RouterLinks } from '../../shared/router-links';
import { ExplicitBadge } from '../../shared/explicit-badge';
import { AudioFeatureChart } from './audio-feature-chart';
import { CassetteJCard } from './cassette-jcard';

@Component({
  selector: 'app-mixlist-detail',
  imports: [
    RouterLink,
    DatePipe,
    DurationPipe,
    SpotifyUrlPipe,
    YearPipe,
    AlsoOn,
    CoverMosaic,
    AudioFeatureChart,
    ResourceState,
    RouterLinks,
    ExplicitBadge,
    PluralPipe,
    CassetteJCard,
  ],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './mixlist-detail.html',
  styleUrl: './mixlist-detail.scss',
})
export class MixlistDetailPage {
  /** Fragment for a song's row on a mixlist page; see {@link songAnchor}. */
  protected readonly anchor = songAnchor;

  /** Bound from the `:slug` route param. */
  readonly slug = input.required<string>();
  /** Bound from `?tape`: the cassette J-card is open (so it has a URL, and Back closes it). */
  readonly tape = input(false, {
    transform: (v: unknown) => v !== undefined && v !== null && v !== 'false',
  });

  private readonly router = inject(Router);

  private readonly api = inject(Api);
  protected readonly unlockUrl = inject(APP_CONFIG).unlockUrl;
  protected readonly filter = inject(FilterStore);

  protected readonly mixlist = apiResource<MixlistDetail>(() =>
    this.api.url(`mixlists/${encodeURIComponent(this.slug())}`),
  );

  protected readonly covers = computed(() => {
    const seen = new Set<string | null>();
    for (const track of this.mixlist.value()?.tracks ?? []) {
      seen.add(track.album.cover_image_url);
      if (seen.size === 4) {
        break;
      }
    }
    return [...seen];
  });

  protected readonly totalDuration = computed(() =>
    (this.mixlist.value()?.tracks ?? []).reduce((sum, t) => sum + (t.song.duration_ms ?? 0), 0),
  );

  protected closeTape(): void {
    if (this.tape()) {
      void this.router.navigate([], { queryParams: { tape: null }, queryParamsHandling: 'merge' });
    }
  }

  /** `#song-{id}` from links like the artist timeline's: that track is highlighted. */
  protected readonly fragment = toSignal(inject(ActivatedRoute).fragment);

  constructor() {
    pageTitle(
      () => this.mixlist.value()?.title ?? (this.mixlist.error() ? 'Not found' : undefined),
    );

    // The router's anchor scrolling runs before the tracks have loaded, so
    // scroll to the highlighted track once it's actually rendered.
    const document = inject(DOCUMENT);
    afterRenderEffect(() => {
      const fragment = this.fragment();
      if (fragment && this.mixlist.value()) {
        document.getElementById(fragment)?.scrollIntoView({ block: 'center' });
      }
    });
  }
}

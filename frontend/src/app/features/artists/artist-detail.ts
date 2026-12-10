import { DatePipe, LowerCasePipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, inject, input } from '@angular/core';
import { RouterLink } from '@angular/router';
import { apiResource } from '../../core/api-resource';
import { Api } from '../../core/api';
import { PluralPipe, SpotifyUrlPipe, YearPipe } from '../../core/format';
import { FilterStore } from '../../core/filter-store';
import { ArtistDetail } from '../../core/models';
import { pageTitle } from '../../core/page-title';
import { AlsoOn } from '../../shared/also-on';
import { ArtistTimelineStrip } from './artist-timeline';
import { AddedOverTime } from './added-over-time';
import { ArtistAvatar } from '../../shared/artist-avatar';
import { ResourceState } from '../../shared/resource-state';
import { canonicalSlug, idFromSlug, songAnchor } from '../../core/slug';

@Component({
  selector: 'app-artist-detail',
  imports: [
    RouterLink,
    DatePipe,
    LowerCasePipe,
    YearPipe,
    SpotifyUrlPipe,
    ArtistAvatar,
    AlsoOn,
    ArtistTimelineStrip,
    AddedOverTime,
    ResourceState,
    PluralPipe,
  ],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './artist-detail.html',
  styleUrl: './artist-detail.scss',
})
export class ArtistDetailPage {
  /** Fragment for a song's row on a mixlist page; see {@link songAnchor}. */
  protected readonly anchor = songAnchor;

  /** Bound from the `:id` route param, "{id}-{name}"; only the id is used. */
  readonly id = input.required({ transform: idFromSlug });

  private readonly api = inject(Api);
  protected readonly filter = inject(FilterStore);
  protected readonly artist = apiResource<ArtistDetail>(() => this.api.url(`artists/${this.id()}`));

  constructor() {
    pageTitle(() => this.artist.value()?.name ?? (this.artist.error() ? 'Not found' : undefined));
    canonicalSlug(() => {
      const artist = this.artist.value();
      return artist?.id === this.id() ? artist.slug : undefined;
    });
  }
}

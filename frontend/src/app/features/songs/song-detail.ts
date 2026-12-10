import { DatePipe, DecimalPipe, LowerCasePipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, computed, inject, input } from '@angular/core';
import { RouterLink } from '@angular/router';
import { apiResource } from '../../core/api-resource';
import { Api } from '../../core/api';
import { DurationPipe, PluralPipe, SpotifyUrlPipe, YearPipe } from '../../core/format';
import { FilterStore } from '../../core/filter-store';
import { SongDetail } from '../../core/models';
import { pageTitle } from '../../core/page-title';
import { ResourceState } from '../../shared/resource-state';
import { ExplicitBadge } from '../../shared/explicit-badge';
import { canonicalSlug, idFromSlug, songAnchor } from '../../core/slug';

const KEYS = ['C', 'C♯/D♭', 'D', 'D♯/E♭', 'E', 'F', 'F♯/G♭', 'G', 'G♯/A♭', 'A', 'A♯/B♭', 'B'];

@Component({
  selector: 'app-song-detail',
  imports: [
    RouterLink,
    DatePipe,
    DecimalPipe,
    DurationPipe,
    SpotifyUrlPipe,
    YearPipe,
    ResourceState,
    PluralPipe,
    LowerCasePipe,
    ExplicitBadge,
  ],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './song-detail.html',
  styleUrl: './song-detail.scss',
})
export class SongDetailPage {
  /** Fragment for a song's row on a mixlist page; see {@link songAnchor}. */
  protected readonly anchor = songAnchor;

  /** Bound from the `:id` route param, "{id}-{name}"; only the id is used. */
  readonly id = input.required({ transform: idFromSlug });

  private readonly api = inject(Api);
  protected readonly filter = inject(FilterStore);
  protected readonly song = apiResource<SongDetail>(() => this.api.url(`songs/${this.id()}`));

  protected readonly bars = computed(() => {
    const f = this.song.value()?.audio_features;
    if (!f) {
      return [];
    }
    const bars = [
      { label: 'Energy', value: f.energy },
      { label: 'Mood (valence)', value: f.valence },
      { label: 'Danceability', value: f.danceability },
      { label: 'Acousticness', value: f.acousticness },
      { label: 'Instrumentalness', value: f.instrumentalness },
      { label: 'Speechiness', value: f.speechiness },
    ];
    return bars.filter((b): b is { label: string; value: number } => b.value !== null);
  });

  protected readonly keyName = computed(() => {
    const f = this.song.value()?.audio_features;
    if (f?.musical_key == null || f.musical_key < 0) {
      return 'Unknown';
    }
    return `${KEYS[f.musical_key]} ${f.mode === 1 ? 'major' : 'minor'}`;
  });

  constructor() {
    pageTitle(() => this.song.value()?.name ?? (this.song.error() ? 'Not found' : undefined));
    canonicalSlug(() => {
      const song = this.song.value();
      return song?.id === this.id() ? song.slug : undefined;
    });
  }
}

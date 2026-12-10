import { LowerCasePipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, computed, inject, input } from '@angular/core';
import { RouterLink } from '@angular/router';
import { apiResource } from '../../core/api-resource';
import { Api } from '../../core/api';
import { FilterStore } from '../../core/filter-store';
import { SearchResults } from '../../core/models';
import { pageTitle } from '../../core/page-title';
import { ArtistAvatar } from '../../shared/artist-avatar';
import { ResourceState } from '../../shared/resource-state';
import { PluralPipe } from '../../core/format';

/** Grouped results for `?q=`. A four-digit query also matches album years. */
@Component({
  selector: 'app-search',
  imports: [RouterLink, ArtistAvatar, ResourceState, PluralPipe, LowerCasePipe],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './search.html',
  styleUrl: './search.scss',
})
export class SearchPage {
  /** Bound from `?q=`. */
  readonly q = input<string>();

  private readonly api = inject(Api);
  protected readonly filter = inject(FilterStore);
  protected readonly term = computed(() => this.q()?.trim() ?? '');

  /** Returning undefined from the request function leaves the resource idle. */
  protected readonly results = apiResource<SearchResults>(() =>
    this.term() ? this.api.url('search', { q: this.term() }) : undefined,
  );

  protected readonly total = computed(() => {
    const r = this.results.value();
    return r ? Object.values(r).reduce((sum, list) => sum + list.length, 0) : 0;
  });

  constructor() {
    pageTitle(() => (this.term() ? `Search: ${this.term()}` : 'Search'));
  }
}

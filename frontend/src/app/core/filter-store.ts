import { Injectable, computed, signal } from '@angular/core';
import { MixlistFilter } from './models';

/**
 * App-wide mixlist/playlist filter. In memory only (like the Flutter app):
 * it survives navigation but resets on reload. Every data resource reads
 * `filter()`, so changing it refetches whatever is on screen.
 */
@Injectable({ providedIn: 'root' })
export class FilterStore {
  readonly filter = signal<MixlistFilter>('mixlists');

  /** Generic UI says "Mixlist" under the default filter, "Playlist" otherwise. */
  readonly noun = computed(() => (this.filter() === 'mixlists' ? 'Mixlist' : 'Playlist'));
  readonly pluralNoun = computed(() => `${this.noun()}s`);

  set(filter: MixlistFilter): void {
    this.filter.set(filter);
  }
}

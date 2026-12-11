import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { FilterStore } from '../core/filter-store';
import { MixlistFilter } from '../core/models';

/** Segmented control for the app-wide filter, built on native radios for keyboard and screen-reader support. */
@Component({
  selector: 'app-filter-toggle',
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <fieldset class="segmented">
      <legend class="visually-hidden">Show</legend>
      @for (option of options; track option.value) {
        <label [class.active]="store.filter() === option.value">
          <input
            type="radio"
            name="mixlist-filter"
            [value]="option.value"
            [checked]="store.filter() === option.value"
            (change)="store.set(option.value)"
          />
          {{ option.label }}
        </label>
      }
    </fieldset>
  `,
})
export class FilterToggle {
  protected readonly store = inject(FilterStore);
  protected readonly options: { value: MixlistFilter; label: string }[] = [
    { value: 'mixlists', label: 'Mixlists' },
    { value: 'all', label: 'All' },
    { value: 'playlists', label: 'Other playlists' },
  ];
}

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
  styles: `
    .segmented {
      display: inline-flex;
      border: 1px solid var(--border);
      border-radius: 999px;
      padding: 2px;
      margin: 0;
      background: var(--surface-2);
    }
    label {
      position: relative;
      padding: 0.3rem 0.8rem;
      border-radius: 999px;
      font-size: 0.85rem;
      cursor: pointer;
      color: var(--text-muted);
      white-space: nowrap;
    }
    label.active {
      background: var(--accent);
      color: var(--on-accent);
    }
    input {
      position: absolute;
      opacity: 0;
      inset: 0;
      margin: 0;
      cursor: pointer;
    }
    label:has(input:focus-visible) {
      outline: 2px solid var(--focus);
      outline-offset: 2px;
    }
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

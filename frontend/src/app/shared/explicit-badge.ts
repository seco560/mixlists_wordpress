import { ChangeDetectionStrategy, Component } from '@angular/core';

/** The "E" badge. Screen readers hear "Explicit", not the letter. */
@Component({
  selector: 'app-explicit-badge',
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `<span class="badge-explicit" aria-hidden="true" title="Explicit">E</span
    ><span class="visually-hidden">Explicit</span>`,
})
export class ExplicitBadge {}

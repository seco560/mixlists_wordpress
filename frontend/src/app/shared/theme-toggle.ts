import { ChangeDetectionStrategy, Component, computed, inject } from '@angular/core';
import { ThemeStore } from '../core/theme-store';

@Component({
  selector: 'app-theme-toggle',
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <button
      type="button"
      class="icon-button"
      (click)="theme.toggle()"
      [attr.aria-label]="label()"
      [title]="label()"
    >
      <span aria-hidden="true">{{ theme.mode() === 'dark' ? '☀' : '☾' }}</span>
    </button>
  `,
})
export class ThemeToggle {
  protected readonly theme = inject(ThemeStore);
  protected readonly label = computed(
    () => `Switch to ${this.theme.mode() === 'dark' ? 'light' : 'dark'} mode`,
  );
}

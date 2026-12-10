import { ChangeDetectionStrategy, Component, computed, input } from '@angular/core';

/**
 * A playlist cover built from its first album covers: one image when there
 * are fewer than four, otherwise a 2x2 grid. Decorative, since the title is
 * always shown next to it.
 */
@Component({
  selector: 'app-cover-mosaic',
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <div class="mosaic" [class.grid]="grid()" [style.--size.px]="size()" aria-hidden="true">
      @for (src of shown(); track $index) {
        @if (src) {
          <img [src]="src" alt="" loading="lazy" decoding="async" />
        } @else {
          <span class="blank"></span>
        }
      } @empty {
        <span class="blank"></span>
      }
    </div>
  `,
  styles: `
    .mosaic {
      inline-size: var(--size);
      block-size: var(--size);
      border-radius: var(--radius-sm);
      overflow: hidden;
      background: var(--surface-3);
      display: grid;
      flex-shrink: 0;
    }
    .grid {
      grid-template-columns: 1fr 1fr;
    }
    img,
    .blank {
      inline-size: 100%;
      block-size: 100%;
      object-fit: cover;
      display: block;
    }
    .blank {
      background: var(--surface-3);
    }
  `,
})
export class CoverMosaic {
  readonly covers = input<(string | null)[]>([]);
  readonly size = input(64);

  protected readonly grid = computed(() => this.covers().length >= 4);
  protected readonly shown = computed(() => this.covers().slice(0, this.grid() ? 4 : 1));
}

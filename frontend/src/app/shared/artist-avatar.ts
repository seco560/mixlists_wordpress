import { ChangeDetectionStrategy, Component, computed, input } from '@angular/core';

/** Round artist photo, or initials when the importer found no image. */
@Component({
  selector: 'app-artist-avatar',
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    @if (src()) {
      <img [src]="src()" alt="" loading="lazy" [style.--size.px]="size()" />
    } @else {
      <span class="initials" aria-hidden="true" [style.--size.px]="size()">{{ initials() }}</span>
    }
  `,
  styles: `
    :host {
      display: inline-flex;
      flex-shrink: 0;
    }
    img,
    .initials {
      inline-size: var(--size);
      block-size: var(--size);
      border-radius: 50%;
      object-fit: cover;
      background: var(--surface-3);
    }
    .initials {
      display: grid;
      place-items: center;
      font-weight: 600;
      font-size: calc(var(--size) * 0.38);
      color: var(--text-muted);
    }
  `,
})
export class ArtistAvatar {
  readonly name = input.required<string>();
  readonly src = input<string | null>(null);
  readonly size = input(40);

  protected readonly initials = computed(
    () =>
      this.name()
        .replace(/[^\p{L}\p{N} ]/gu, '')
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((word) => word[0].toUpperCase())
        .join('') || '♪',
  );
}

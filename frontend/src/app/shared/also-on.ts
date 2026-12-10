import { ChangeDetectionStrategy, Component, computed, inject, input, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { FilterStore } from '../core/filter-store';
import { MixlistRef } from '../core/models';
import { PluralPipe } from '../core/format';
import { songAnchor } from '../core/slug';
import { LowerCasePipe } from '@angular/common';

let nextId = 0;

/**
 * "Also on N mixlists" disclosure listing the other mixlists a song appears
 * on. With `songId`, each link opens the mixlist scrolled to that song.
 */
@Component({
  selector: 'app-also-on',
  imports: [RouterLink, PluralPipe, LowerCasePipe],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    @if (mixlists().length) {
      <button
        type="button"
        class="chip"
        [attr.aria-expanded]="open()"
        [attr.aria-controls]="listId"
        (click)="open.set(!open())"
      >
        {{ label() }}
        {{ mixlists().length | plural: filter.noun() : filter.pluralNoun() | lowercase }}
      </button>
      <ul [id]="listId" class="list" [hidden]="!open()">
        @for (mixlist of mixlists(); track mixlist.id) {
          <li>
            <a [routerLink]="['/mixlists', mixlist.slug]" [fragment]="fragment()">{{
              mixlist.title
            }}</a>
          </li>
        }
      </ul>
    }
  `,
  styles: `
    .list {
      margin: 0.4rem 0 0;
      padding-left: 1.1rem;
      font-size: 0.85rem;
    }
  `,
})
export class AlsoOn {
  readonly mixlists = input.required<MixlistRef[]>();
  readonly label = input('Also on');
  /** The song these mixlists share; its row is highlighted on arrival. */
  readonly songId = input<number>();

  protected readonly fragment = computed(() => {
    const id = this.songId();
    return id === undefined ? undefined : songAnchor(id);
  });

  protected readonly filter = inject(FilterStore);
  protected readonly open = signal(false);
  protected readonly listId = `also-on-${nextId++}`;
}

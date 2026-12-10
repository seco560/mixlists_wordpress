import { ChangeDetectionStrategy, Component, computed, inject, signal } from '@angular/core';
import { apiResource } from '../../core/api-resource';
import { Api } from '../../core/api';
import { APP_CONFIG } from '../../core/app-config';
import { FilterStore } from '../../core/filter-store';
import { MixlistSummary } from '../../core/models';
import { pageTitle } from '../../core/page-title';
import { ResourceState } from '../../shared/resource-state';
import { MixlistCard } from './mixlist-card';

/**
 * All mixlists in chronological order (numbers never change when the display
 * is reversed). Editors also get a "Mark mixlists" mode: the app's only write.
 */
@Component({
  selector: 'app-mixlist-list',
  imports: [MixlistCard, ResourceState],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <header class="page-header">
      <div>
        <h1>{{ filter.pluralNoun() }}</h1>
        <p class="meta">{{ mixlists.value()?.length ?? '…' }} in chronological order</p>
      </div>
      <div class="tools">
        <button
          type="button"
          (click)="newestFirst.set(!newestFirst())"
          [attr.aria-pressed]="newestFirst()"
        >
          {{ newestFirst() ? 'Newest first' : 'Oldest first' }}
        </button>
        @if (config.canEdit) {
          <button type="button" (click)="toggleMarking()" [attr.aria-pressed]="marking()">
            {{ marking() ? 'Cancel marking' : 'Mark mixlists' }}
          </button>
        }
      </div>
    </header>

    @if (marking()) {
      <div class="marking card" role="region" aria-label="Mark mixlists">
        <p>Tick the playlists that are curated mixlists. {{ changedCount() }} unsaved change(s).</p>
        <button
          type="button"
          class="primary"
          [disabled]="!changedCount() || saving()"
          (click)="save()"
        >
          {{ saving() ? 'Saving…' : 'Save' }}
        </button>
        @if (saveError()) {
          <p role="alert" class="error">{{ saveError() }}</p>
        }
      </div>
    }

    <app-resource-state [ref]="mixlists" />
    <ul class="grid-list">
      @for (mixlist of shown(); track mixlist.id) {
        <li class="item">
          @if (marking()) {
            <span class="mark">
              <input
                type="checkbox"
                [attr.aria-label]="'Curated mixlist: ' + mixlist.title"
                [checked]="isMarked(mixlist)"
                (change)="mark(mixlist, $any($event.target).checked)"
              />
            </span>
          }
          <app-mixlist-card [mixlist]="mixlist" />
        </li>
      }
    </ul>
  `,
  styles: `
    .tools {
      display: flex;
      gap: 0.5rem;
      margin-inline-start: auto;
    }
    .marking {
      padding: 0.75rem 1rem;
      margin-bottom: 1rem;
      display: flex;
      gap: 1rem;
      align-items: center;
      flex-wrap: wrap;
    }
    .marking p {
      margin: 0;
    }
    .error {
      color: var(--danger);
    }
    .item {
      position: relative;
    }
    .mark {
      position: absolute;
      z-index: 1;
      inset-block-start: 0.4rem;
      inset-inline-end: 0.5rem;
    }
    .mark input {
      inline-size: 1.2rem;
      block-size: 1.2rem;
    }
  `,
})
export class MixlistList {
  private readonly api = inject(Api);
  protected readonly config = inject(APP_CONFIG);
  protected readonly filter = inject(FilterStore);

  protected readonly newestFirst = signal(false);
  protected readonly marking = signal(false);
  protected readonly saving = signal(false);
  protected readonly saveError = signal<string | null>(null);
  private readonly changes = signal<Record<number, boolean>>({});

  /** Marking needs every playlist visible, whatever the global filter says. */
  protected readonly mixlists = apiResource<MixlistSummary[]>(() =>
    this.marking() ? this.api.url('mixlists', { filter: 'all' }) : this.api.url('mixlists'),
  );

  protected readonly shown = computed(() => {
    const list = this.mixlists.value() ?? [];
    return this.newestFirst() ? [...list].reverse() : list;
  });
  protected readonly changedCount = computed(() => Object.keys(this.changes()).length);

  constructor() {
    pageTitle(() => this.filter.pluralNoun());
  }

  protected isMarked(mixlist: MixlistSummary): boolean {
    return this.changes()[mixlist.id] ?? mixlist.is_mixlist;
  }

  protected mark(mixlist: MixlistSummary, checked: boolean): void {
    this.changes.update((changes) => {
      const next = { ...changes };
      if (checked === mixlist.is_mixlist) {
        delete next[mixlist.id];
      } else {
        next[mixlist.id] = checked;
      }
      return next;
    });
  }

  protected toggleMarking(): void {
    this.marking.update((on) => !on);
    this.changes.set({});
    this.saveError.set(null);
  }

  protected save(): void {
    this.saving.set(true);
    this.saveError.set(null);
    this.api.setMixlistFlags(this.changes()).subscribe({
      next: () => {
        this.saving.set(false);
        this.changes.set({});
        this.mixlists.reload();
      },
      error: () => {
        this.saving.set(false);
        this.saveError.set('Could not save. Your session may have expired; reload and try again.');
      },
    });
  }
}

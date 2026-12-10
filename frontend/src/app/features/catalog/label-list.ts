import { ChangeDetectionStrategy, Component, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { apiResource } from '../../core/api-resource';
import { Api } from '../../core/api';
import { FilterStore } from '../../core/filter-store';
import { Label } from '../../core/models';
import { pageTitle } from '../../core/page-title';
import { ResourceState } from '../../shared/resource-state';
import { PluralPipe } from '../../core/format';

@Component({
  selector: 'app-label-list',
  imports: [RouterLink, FormsModule, ResourceState, PluralPipe],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <header class="page-header">
      <div>
        <h1>Record labels</h1>
        <p class="meta">{{ labels.value() ? (shown().length | plural: 'label') : '…' }}</p>
      </div>
      <label class="tools">
        <span class="visually-hidden">Filter labels</span>
        <input
          type="search"
          placeholder="Filter labels"
          [ngModel]="query()"
          (ngModelChange)="query.set($event)"
        />
      </label>
    </header>
    <app-resource-state [ref]="labels" />
    <ul class="columns">
      @for (label of shown(); track label.slug) {
        <li>
          <a [routerLink]="['/labels', label.slug]">{{ label.name }}</a>
          <span class="muted">{{ label.album_count }}</span>
        </li>
      }
    </ul>
  `,
  styles: `
    .tools {
      margin-inline-start: auto;
    }
    .columns {
      columns: 16rem;
      column-gap: 2rem;
      list-style: none;
      padding: 0;
      margin: 0;
    }
    li {
      break-inside: avoid;
      padding: 0.2rem 0;
      display: flex;
      justify-content: space-between;
      gap: 0.5rem;
    }
  `,
})
export class LabelList {
  private readonly api = inject(Api);
  protected readonly filter = inject(FilterStore);
  protected readonly query = signal('');
  protected readonly labels = apiResource<Label[]>(() => this.api.url('labels'));

  protected readonly shown = computed(() => {
    const q = this.query().trim().toLocaleLowerCase();
    return (this.labels.value() ?? []).filter((l) => !q || l.name.toLocaleLowerCase().includes(q));
  });

  constructor() {
    pageTitle(() => 'Record labels');
  }
}

import { DatePipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, computed, inject, input } from '@angular/core';
import { apiResource } from '../../core/api-resource';
import { Api } from '../../core/api';
import { htmlToText } from '../../core/format';
import { WpPage } from '../../core/models';
import { pageTitle } from '../../core/page-title';
import { ResourceState } from '../../shared/resource-state';
import { RouterLinks } from '../../shared/router-links';
import { NotFound } from '../home/not-found';

/**
 * Any WordPress Page (About, …) by slug: editors create and edit them in
 * wp-admin, and they appear here with no code change. Content comes from
 * core's REST API, already rendered by `the_content` (blocks → HTML).
 */
@Component({
  selector: 'app-content-page',
  imports: [DatePipe, ResourceState, RouterLinks, NotFound],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <app-resource-state [ref]="pages" />

    @if (page(); as p) {
      <article class="content-page" [attr.aria-busy]="pages.isLoading()">
        <h1 [innerHTML]="p.title.rendered"></h1>
        <div class="prose" appRouterLinks [innerHTML]="p.content.rendered"></div>
        <p class="muted small">Last updated {{ p.modified_gmt + 'Z' | date: 'd MMMM y' }}</p>
      </article>
    } @else if (pages.hasValue()) {
      <app-not-found />
    }
  `,
  styles: `
    .content-page {
      padding-block: 1.5rem 3rem;
    }
  `,
})
export class ContentPage {
  /** Bound from the `:slug` route param. */
  readonly slug = input.required<string>();

  private readonly api = inject(Api);

  /** core returns an array for `?slug=`; empty means no such page. */
  protected readonly pages = apiResource<WpPage[]>(() => this.api.pageUrl(this.slug()));
  protected readonly page = computed(() => this.pages.value()?.[0] ?? null);

  constructor() {
    pageTitle(() => {
      const page = this.page();
      return page
        ? htmlToText(page.title.rendered)
        : this.pages.hasValue()
          ? 'Page not found'
          : null;
    });
  }
}

import { DOCUMENT } from '@angular/common';
import { Directive, inject } from '@angular/core';
import { Router } from '@angular/router';
import { APP_CONFIG } from '../core/app-config';

/**
 * Makes plain `<a href>` links inside server-rendered HTML (stories, Pages)
 * navigate through the Angular router instead of reloading the app. Only
 * plain left-clicks on same-origin links under the app's base path are taken
 * over; new-tab clicks, downloads and external links behave normally.
 */
@Directive({
  selector: '[appRouterLinks]',
  host: { '(click)': 'onClick($event)' },
})
export class RouterLinks {
  private readonly router = inject(Router);
  private readonly location = inject(DOCUMENT).location;
  private readonly basePath = inject(APP_CONFIG).basePath;

  protected onClick(event: MouseEvent): void {
    if (
      event.defaultPrevented ||
      event.button !== 0 ||
      event.metaKey ||
      event.ctrlKey ||
      event.shiftKey ||
      event.altKey
    ) {
      return;
    }
    const link = (event.target as Element | null)?.closest('a');
    if (!link || (link.target && link.target !== '_self') || link.hasAttribute('download')) {
      return;
    }
    const url = new URL(link.href, this.location.href);
    if (
      url.origin !== this.location.origin ||
      !url.pathname.startsWith(this.basePath) ||
      url.pathname.includes('/wp-')
    ) {
      return;
    }
    event.preventDefault();
    this.router.navigateByUrl(
      '/' + url.pathname.slice(this.basePath.length) + url.search + url.hash,
    );
  }
}

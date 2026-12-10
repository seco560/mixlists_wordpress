import { ChangeDetectionStrategy, Component } from '@angular/core';
import { RouterLink } from '@angular/router';
import { pageTitle } from '../../core/page-title';

@Component({
  selector: 'app-not-found',
  imports: [RouterLink],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <h1>Page not found</h1>
    <p>That page isn't part of the library. <a routerLink="/">Back to the start</a>.</p>
  `,
})
export class NotFound {
  constructor() {
    pageTitle(() => 'Page not found');
  }
}

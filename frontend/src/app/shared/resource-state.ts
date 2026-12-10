import { HttpErrorResponse } from '@angular/common/http';
import { ChangeDetectionStrategy, Component, computed, input } from '@angular/core';
import { RouterLink } from '@angular/router';

/** The part of a Resource this component needs. */
interface ResourceLike {
  isLoading(): boolean;
  hasValue(): boolean;
  error(): unknown;
  reload(): boolean;
}

/**
 * Loading and error states for an `apiResource`. While refetching (e.g.
 * after a filter change) the previous value stays visible, so the loading
 * message only shows when there is nothing to show yet.
 */
@Component({
  selector: 'app-resource-state',
  imports: [RouterLink],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    @if (notFound()) {
      <h1>Not found</h1>
      <p>
        Nothing in the library matches this link; it may be out of date.
        <a routerLink="/">Back to the start</a>.
      </p>
    } @else if (ref().error()) {
      <div class="notice error" role="alert">
        <p>{{ message() }}</p>
        <button type="button" (click)="ref().reload()">Try again</button>
      </div>
    } @else if (ref().isLoading() && !ref().hasValue()) {
      <p class="notice" role="status">Loading…</p>
    }
  `,
  styles: `
    .notice {
      padding: 1rem;
      color: var(--text-muted);
    }
    .error {
      border: 1px solid var(--danger);
      border-radius: var(--radius);
      color: var(--text);
    }
    .error p {
      margin-top: 0;
    }
  `,
})
export class ResourceState {
  readonly ref = input.required<ResourceLike>();

  /**
   * A 404, or a 400 for a malformed id (/songs/0): the link is wrong, and
   * retrying can't fix it. The page's own header isn't shown, so this one
   * brings the heading.
   */
  readonly notFound = computed(() => {
    const error = this.ref().error();
    return error instanceof HttpErrorResponse && (error.status === 404 || error.status === 400);
  });

  protected readonly message = computed(() => {
    const error = this.ref().error();
    if (error instanceof HttpErrorResponse) {
      return error.error?.message ?? 'Could not load this page.';
    }
    return 'Could not load this page.';
  });
}

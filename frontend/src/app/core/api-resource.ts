import { HttpHeaders, httpResource } from '@angular/common/http';
import { Signal, computed } from '@angular/core';

/** The parts of an `httpResource` the pages use, with a non-throwing `value`. */
export interface ApiResource<T> {
  /** The loaded value; `undefined` while nothing has loaded yet or after an error. */
  readonly value: Signal<T | undefined>;
  readonly isLoading: Signal<boolean>;
  readonly error: Signal<unknown>;
  readonly headers: Signal<HttpHeaders | undefined>;
  hasValue(): boolean;
  reload(): boolean;
}

/**
 * `httpResource` for our GET endpoints. A plain resource's `value()` *throws*
 * once a request fails (e.g. a 404 for an unknown artist), which would crash
 * every template, computed and effect that reads it. Here `value()` is
 * undefined instead, and the failure stays on `error()` for ResourceState to
 * show. A request function returning undefined leaves the resource idle.
 */
export function apiResource<T>(url: () => string | undefined): ApiResource<T> {
  const resource = httpResource<T>(url);
  return {
    value: computed(() => (resource.hasValue() ? resource.value() : undefined)),
    isLoading: resource.isLoading,
    error: resource.error,
    headers: resource.headers,
    hasValue: () => resource.hasValue(),
    reload: () => resource.reload(),
  };
}

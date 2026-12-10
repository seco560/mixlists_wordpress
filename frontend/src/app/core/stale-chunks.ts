import { DOCUMENT, inject } from '@angular/core';
import { NavigationError } from '@angular/router';
import { APP_CONFIG } from './app-config';

const RELOAD_KEY = 'mixlists-stale-chunk-reload';
const LOOP_WINDOW_MS = 10_000;

/** Whether an error is a lazy chunk that failed to load (browsers word it differently). */
export function isStaleChunkError(error: unknown): boolean {
  const message = error instanceof Error ? error.message : String(error);
  return /dynamically imported module|Importing a module script failed/i.test(message);
}

/**
 * Router navigation-error handler. After a deploy, a tab still running the old
 * bundle asks for lazy chunks whose hashed files no longer exist, so the
 * navigation fails. Loading the target URL for real picks up the new build.
 * A short-lived sessionStorage marker stops a reload loop if the chunk is
 * genuinely missing. Runs in an injection context (withNavigationErrorHandler).
 */
export function reloadOnStaleChunk(error: NavigationError): void {
  if (!isStaleChunkError(error.error)) {
    return;
  }
  const doc = inject(DOCUMENT);
  const target = inject(APP_CONFIG).basePath.replace(/\/$/, '') + error.url;
  try {
    const last = JSON.parse(doc.defaultView?.sessionStorage.getItem(RELOAD_KEY) ?? 'null') as {
      url: string;
      at: number;
    } | null;
    if (last?.url === target && Date.now() - last.at < LOOP_WINDOW_MS) {
      return;
    }
    doc.defaultView?.sessionStorage.setItem(
      RELOAD_KEY,
      JSON.stringify({ url: target, at: Date.now() }),
    );
  } catch {
    // No sessionStorage: reload anyway; the worst case is one extra reload.
  }
  doc.location.assign(target);
}

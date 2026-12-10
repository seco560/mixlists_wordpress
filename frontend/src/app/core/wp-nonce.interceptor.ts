import { HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { APP_CONFIG } from './app-config';

const SAFE_METHODS = new Set(['GET', 'HEAD', 'OPTIONS']);

/**
 * WordPress cookie auth for REST requires the `wp_rest` nonce in X-WP-Nonce;
 * without it, core treats the request as logged out (CSRF protection).
 *
 * Only writes carry it. Reads are public, and a nonce expires after 12-24h:
 * an *expired* nonce makes core answer 403 instead of treating the request
 * as anonymous, so attaching it to reads would break a tab left open overnight.
 */
export const wpNonceInterceptor: HttpInterceptorFn = (req, next) => {
  const { nonce, apiRoot } = inject(APP_CONFIG);
  if (!nonce || SAFE_METHODS.has(req.method) || !req.url.startsWith(apiRoot)) {
    return next(req);
  }
  return next(req.clone({ setHeaders: { 'X-WP-Nonce': nonce } }));
};

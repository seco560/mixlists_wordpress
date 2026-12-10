import { APP_BASE_HREF } from '@angular/common';
import { provideHttpClient, withFetch, withInterceptors } from '@angular/common/http';
import { ApplicationConfig, provideBrowserGlobalErrorListeners } from '@angular/core';
import {
  provideRouter,
  withComponentInputBinding,
  withInMemoryScrolling,
  withNavigationErrorHandler,
} from '@angular/router';
import { APP_CONFIG, readAppConfig } from './core/app-config';
import { reloadOnStaleChunk } from './core/stale-chunks';
import { wpNonceInterceptor } from './core/wp-nonce.interceptor';
import { routes } from './app.routes';

const config = readAppConfig();

export const appConfig: ApplicationConfig = {
  providers: [
    provideBrowserGlobalErrorListeners(),
    { provide: APP_CONFIG, useValue: config },
    // Set from config rather than a <base> tag, so the WordPress theme's <head> stays untouched.
    { provide: APP_BASE_HREF, useValue: config.basePath },
    provideRouter(
      routes,
      withComponentInputBinding(),
      withNavigationErrorHandler(reloadOnStaleChunk),
      withInMemoryScrolling({ scrollPositionRestoration: 'enabled', anchorScrolling: 'enabled' }),
    ),
    provideHttpClient(withFetch(), withInterceptors([wpNonceInterceptor])),
  ],
};

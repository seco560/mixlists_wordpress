import { effect, inject } from '@angular/core';
import { Title } from '@angular/platform-browser';
import { APP_CONFIG } from './app-config';

/**
 * Keeps document.title in sync with a page's own title (call from a component
 * constructor/field initializer). Screen readers announce it on navigation.
 */
export function pageTitle(title: () => string | null | undefined): void {
  const titleService = inject(Title);
  const { siteName } = inject(APP_CONFIG);
  effect(() => {
    const value = title();
    titleService.setTitle(value ? `${value} · ${siteName}` : siteName);
  });
}

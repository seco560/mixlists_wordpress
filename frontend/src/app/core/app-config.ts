import { InjectionToken } from '@angular/core';

/**
 * Runtime config. When the app is served by the WordPress theme, the theme
 * prints it as script-module data (see themes/mixlists/functions.php); under
 * `ng serve` the defaults apply and /wp-json is proxied to `wp server`.
 */
export interface AppConfig {
  /** The plugin's REST namespace, `…/wp-json/mixlists/v1`. */
  apiRoot: string;
  /** Core's REST namespace, `…/wp-json/wp/v2` (Pages). */
  wpRoot: string;
  basePath: string;
  siteName: string;
  /** REST nonce for cookie auth; only present for logged-in users. */
  nonce: string | null;
  /** Whether the current user may mark mixlists. */
  canEdit: boolean;
  /** Core's post-password form action (`wp-login.php?action=postpass`). */
  unlockUrl: string;
}

export const APP_CONFIG = new InjectionToken<AppConfig>('APP_CONFIG');

const DEFAULTS: AppConfig = {
  apiRoot: '/wp-json/mixlists/v1',
  wpRoot: '/wp-json/wp/v2',
  basePath: '/',
  siteName: 'The Mixlists Project',
  nonce: null,
  canEdit: false,
  unlockUrl: '/wp-login.php?action=postpass',
};

/** Reads the theme's script-module data, using the pattern WordPress core recommends. */
export function readAppConfig(doc: Document = document): AppConfig {
  const el = doc.querySelector('script[id="wp-script-module-data-mixlists-app"]');
  if (!(el instanceof HTMLScriptElement)) {
    return DEFAULTS;
  }
  try {
    return { ...DEFAULTS, ...(JSON.parse(el.text) as Partial<AppConfig>) };
  } catch {
    return DEFAULTS;
  }
}

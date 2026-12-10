import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';
import { APP_CONFIG } from './app-config';
import { FilterStore } from './filter-store';

type Params = Record<string, string | number | null | undefined>;

/**
 * Builds request URLs for `apiResource` and performs writes. URL builders
 * read the filter signal, so a resource built from them tracks it.
 */
@Injectable({ providedIn: 'root' })
export class Api {
  private readonly config = inject(APP_CONFIG);
  private readonly filter = inject(FilterStore).filter;
  private readonly http = inject(HttpClient);

  /** `{apiRoot}/{path}?filter=…&…`, skipping null/empty params. */
  url(path: string, params: Params = {}): string {
    let query = new HttpParams().set('filter', this.filter());
    for (const [key, value] of Object.entries(params)) {
      if (value !== null && value !== undefined && value !== '') {
        query = query.set(key, String(value));
      }
    }
    return `${this.config.apiRoot}/${path}?${query.toString()}`;
  }

  /**
   * A WordPress Page by slug, from core's endpoint. `_fields` trims the
   * response to what the page view renders. The filter doesn't apply here.
   */
  pageUrl(slug: string): string {
    const query = new HttpParams()
      .set('slug', slug)
      .set('_fields', 'id,slug,title,content,excerpt,modified_gmt');
    return `${this.config.wpRoot}/pages?${query.toString()}`;
  }

  setMixlistFlags(flags: Record<number, boolean>): Observable<{ updated: number }> {
    return this.http.post<{ updated: number }>(`${this.config.apiRoot}/mixlists/flags`, { flags });
  }
}

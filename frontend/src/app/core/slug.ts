import { effect, inject } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';

/**
 * The id at the start of an "{id}-{name}" route param: "2-joyce-manor" -> 2.
 * Only the id is looked up, so a renamed artist's old links keep working.
 * NaN when there's no leading id; the API then answers 404.
 */
export function idFromSlug(value: unknown): number {
  const match = /^(\d+)(?:-|$)/.exec(String(value ?? ''));
  return match ? Number(match[1]) : NaN;
}

/**
 * URL fragment for a song's row on a mixlist page: links into a mixlist from
 * a song (also-on lists, the artist timeline...) scroll to and highlight it.
 */
export function songAnchor(songId: number): string {
  return `song-${songId}`;
}

/**
 * Once the item has loaded, replaces a non-canonical URL (/artists/2, or an
 * outdated name) with its slug URL, without adding a history entry. The
 * caller returns the slug only when the loaded item is the one requested, so
 * the previous item's data shown during a reload can't trigger a redirect.
 */
export function canonicalSlug(slug: () => string | undefined, param = 'id'): void {
  const router = inject(Router);
  const route = inject(ActivatedRoute);
  effect(() => {
    const canonical = slug();
    if (canonical && route.snapshot.paramMap.get(param) !== canonical) {
      void router.navigate(['..', canonical], {
        relativeTo: route,
        replaceUrl: true,
        queryParamsHandling: 'preserve',
        preserveFragment: true,
      });
    }
  });
}

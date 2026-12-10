import { Pipe, PipeTransform } from '@angular/core';

/** 217981 -> "3:38". */
@Pipe({ name: 'duration' })
export class DurationPipe implements PipeTransform {
  transform(ms: number | null | undefined): string {
    if (ms === null || ms === undefined) {
      return '';
    }
    const total = Math.round(ms / 1000);
    return `${Math.floor(total / 60)}:${String(total % 60).padStart(2, '0')}`;
  }
}

/** "spotify:track:abc" -> "https://open.spotify.com/track/abc". */
@Pipe({ name: 'spotifyUrl' })
export class SpotifyUrlPipe implements PipeTransform {
  transform(uri: string | null | undefined): string | null {
    const match = uri?.match(/^spotify:(track|album|artist|playlist):([A-Za-z0-9]+)$/);
    return match ? `https://open.spotify.com/${match[1]}/${match[2]}` : null;
  }
}

/** "1991-09-24" / "1991" -> "1991". */
@Pipe({ name: 'year' })
export class YearPipe implements PipeTransform {
  transform(date: string | null | undefined): string {
    return date?.slice(0, 4) ?? '';
  }
}

const countFormat = new Intl.NumberFormat('en');

/** `3 | plural: 'song'` -> "3 songs"; `1 | plural: 'mixlist'` -> "1 mixlist"; 2049 -> "2,049 songs". */
@Pipe({ name: 'plural' })
export class PluralPipe implements PipeTransform {
  transform(count: number, singular: string, plural = `${singular}s`): string {
    return `${countFormat.format(count)} ${count === 1 ? singular : plural}`;
  }
}

/**
 * Plain text from WordPress-rendered HTML ("It&#8217;s" -> "It’s"), e.g. for
 * document.title. DOMParser doesn't run scripts or load images.
 */
export function htmlToText(html: string): string {
  return (
    new DOMParser().parseFromString(html, 'text/html').documentElement.textContent?.trim() ?? ''
  );
}

import { MixlistSummary } from '../../core/models';

/** One mixlist's stretch of groove: degrees clockwise from 12 o'clock. */
export interface GrooveSegment {
  mixlist: MixlistSummary;
  start: number;
  end: number;
}

/** One year of mixlists, as one ring of the record. */
export interface GrooveRing {
  year: number;
  /** Centre line of the ring. */
  radius: number;
  /** Ring spacing; the stroke is drawn a little thinner so rings stay apart. */
  width: number;
  color: string;
  segments: GrooveSegment[];
}

/** Outer (oldest) to inner ring colours: the app icon's palette. */
export const GROOVE_COLORS = [
  '#ff5e7e',
  '#ff9f43',
  '#ffd24d',
  '#a6e35a',
  '#2ed3b7',
  '#4da8ff',
  '#8b7cff',
];

/** Gap between two mixlists on a ring, in degrees. */
export const GROOVE_GAP = 1.5;

/**
 * Lays mixlists out as the grooves of a record: one ring per year, the oldest
 * on the outside (a record plays from the edge in), each mixlist an arc as
 * long as its share of that year's tracks. Mixlists without a date are left out.
 */
export function recordGrooves(
  mixlists: readonly MixlistSummary[],
  outer: number,
  inner: number,
): GrooveRing[] {
  const byYear = new Map<number, MixlistSummary[]>();
  for (const mixlist of mixlists) {
    const year = Number(mixlist.date_created?.slice(0, 4));
    if (year) {
      byYear.set(year, [...(byYear.get(year) ?? []), mixlist]);
    }
  }
  const years = [...byYear.keys()].sort((a, b) => a - b);
  const width = years.length ? (outer - inner) / years.length : 0;

  return years.map((year, i) => {
    const list = byYear.get(year) ?? [];
    const tracks = (m: MixlistSummary) => Math.max(1, m.track_count);
    const total = list.reduce((sum, m) => sum + tracks(m), 0);
    const usable = 360 - GROOVE_GAP * list.length;
    let angle = GROOVE_GAP / 2;
    const segments = list.map((mixlist) => {
      const sweep = (usable * tracks(mixlist)) / total;
      const segment = { mixlist, start: angle, end: angle + sweep };
      angle += sweep + GROOVE_GAP;
      return segment;
    });
    const colorAt = years.length > 1 ? (i * (GROOVE_COLORS.length - 1)) / (years.length - 1) : 0;
    return {
      year,
      radius: outer - width * (i + 0.5),
      width,
      color: GROOVE_COLORS[Math.round(colorAt)],
      segments,
    };
  });
}

/** SVG path of a circular arc around (cx, cy); angles in degrees clockwise from 12 o'clock. */
export function arcPath(cx: number, cy: number, r: number, start: number, end: number): string {
  const at = (degrees: number) => {
    const radians = ((degrees - 90) * Math.PI) / 180;
    return `${(cx + r * Math.cos(radians)).toFixed(2)} ${(cy + r * Math.sin(radians)).toFixed(2)}`;
  };
  const largeArc = end - start > 180 ? 1 : 0;
  return `M ${at(start)} A ${r} ${r} 0 ${largeArc} 1 ${at(end)}`;
}

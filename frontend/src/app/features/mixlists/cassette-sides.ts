/** A tracklist dubbed onto a cassette: where side A ends, and which tape it needs. */
export interface CassetteSides<T> {
  a: T[];
  b: T[];
  aMs: number;
  bMs: number;
  /** "C60", or "3 × C120" when one tape can't hold it. */
  tape: string;
}

/** Standard cassette lengths, in minutes for both sides together. */
export const TAPE_LENGTHS = [46, 60, 90, 120];

const MINUTE = 60_000;

/**
 * Splits a running order between the two sides of a tape, without
 * reordering it (the sequence is the point): side A ends where the longer
 * side is shortest, so the sides come out as even as the order allows.
 * Ties, and tracks of unknown length, are settled by an even track count,
 * then by the longer side A.
 * The tape is the shortest standard one whose side fits the longer side.
 */
export function cassetteSides<T>(
  items: readonly T[],
  durationMs: (item: T) => number,
): CassetteSides<T> {
  const total = items.reduce((sum, item) => sum + durationMs(item), 0);
  let best = 0;
  let bestCost = [Infinity, Infinity];
  let elapsed = 0;
  for (let k = 0; k <= items.length; k++) {
    if (k > 0) {
      elapsed += durationMs(items[k - 1]);
    }
    const cost = [Math.max(elapsed, total - elapsed), Math.abs(items.length - 2 * k)];
    if (cost[0] < bestCost[0] || (cost[0] === bestCost[0] && cost[1] <= bestCost[1])) {
      best = k;
      bestCost = cost;
    }
  }
  const a = items.slice(0, best);
  const b = items.slice(best);
  const aMs = a.reduce((sum, item) => sum + durationMs(item), 0);
  const bMs = total - aMs;
  const side = Math.max(aMs, bMs);
  const fits = TAPE_LENGTHS.find((length) => (length / 2) * MINUTE >= side);
  const tape = fits
    ? `C${fits}`
    : `${Math.ceil(total / (TAPE_LENGTHS[TAPE_LENGTHS.length - 1] * MINUTE))} × C120`;
  return { a, b, aMs, bMs, tape };
}

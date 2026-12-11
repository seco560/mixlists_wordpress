import { AudioFeatures, Track } from '../../core/models';

export type FeatureField = keyof AudioFeatures;
export type FeatureSort = 'track' | 'ascending' | 'descending';

/** The charted stats, in picker order (the Flutter app's `AudioFeatureField`). */
export const FEATURE_FIELDS: { value: FeatureField; label: string }[] = [
  { value: 'danceability', label: 'Danceability' },
  { value: 'energy', label: 'Energy' },
  { value: 'valence', label: 'Valence' },
  { value: 'acousticness', label: 'Acousticness' },
  { value: 'instrumentalness', label: 'Instrumentalness' },
  { value: 'liveness', label: 'Liveness' },
  { value: 'speechiness', label: 'Speechiness' },
  { value: 'loudness', label: 'Loudness' },
  { value: 'tempo', label: 'Tempo' },
  { value: 'musical_key', label: 'Key' },
  { value: 'mode', label: 'Mode' },
  { value: 'time_signature', label: 'Time signature' },
];

const KEY_NAMES = ['C', 'C♯', 'D', 'D♯', 'E', 'F', 'F♯', 'G', 'G♯', 'A', 'A♯', 'B'];

/** Categories stored as numbers: halfway between two of them means nothing. */
const CATEGORICAL: ReadonlySet<FeatureField> = new Set(['musical_key', 'mode', 'time_signature']);

export interface FeatureBar {
  track: Track;
  /** The formatted value, or null when the track has no data for this stat. */
  value: string | null;
  /** Bar height, 0–100% of the plot. */
  percent: number;
}

export interface FeatureChart {
  bars: FeatureBar[];
  /** Y-axis labels, top to bottom; empty when no track has data. */
  ticks: string[];
}

export function formatFeature(field: FeatureField, value: number): string {
  switch (field) {
    case 'loudness':
      return `${value.toFixed(1)} dB`;
    case 'tempo':
      return `${value.toFixed(0)} BPM`;
    case 'musical_key':
      return KEY_NAMES[value] ?? '?';
    case 'mode':
      return value === 1 ? 'Major' : 'Minor';
    case 'time_signature':
      return `${value}/4`;
    default:
      return value.toFixed(2);
  }
}

/** One bar per track for a single stat. Tracks without data sort last in either direction. */
export function featureChart(
  tracks: Track[],
  field: FeatureField,
  sort: FeatureSort,
): FeatureChart {
  const rows = tracks.map((track) => ({ track, value: featureValue(track, field) }));
  if (sort !== 'track') {
    const direction = sort === 'ascending' ? 1 : -1;
    rows.sort((a, b) => {
      if (a.value === null || b.value === null) {
        return Number(a.value === null) - Number(b.value === null);
      }
      return (a.value - b.value) * direction;
    });
  }

  const values = rows.map((r) => r.value).filter((v) => v !== null);
  // Everything starts at 0 except loudness, which is nearly always below 0 dB:
  // it starts at the quietest track, so a taller bar still means "louder".
  const min = Math.min(0, ...values);
  const max = Math.max(0, ...values) || (min === 0 ? 1 : 0);
  const ticks = CATEGORICAL.has(field) ? [max, min] : [max, (min + max) / 2, min];

  return {
    bars: rows.map(({ track, value }) => ({
      track,
      value: value === null ? null : formatFeature(field, value),
      percent: value === null ? 0 : ((value - min) / (max - min)) * 100,
    })),
    ticks: values.length ? ticks.map((tick) => formatFeature(field, tick)) : [],
  };
}

function featureValue(track: Track, field: FeatureField): number | null {
  const value = track.audio_features?.[field] ?? null;
  // Spotify reports key -1 when it couldn't detect one.
  return field === 'musical_key' && value === -1 ? null : value;
}

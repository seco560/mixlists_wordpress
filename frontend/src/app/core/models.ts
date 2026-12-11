/** Response shapes of the `mixlists/v1` WordPress REST API (snake_case, as served). */

export type MixlistFilter = 'mixlists' | 'all' | 'playlists';

/** A WordPress Page from core's `/wp/v2/pages` (trimmed with `_fields`). */
export interface WpPage {
  id: number;
  slug: string;
  title: { rendered: string };
  content: { rendered: string };
  excerpt: { rendered: string };
  modified_gmt: string;
}

export interface MixlistRef {
  id: number;
  /** URL slug: the title's first six words, e.g. `minor-mix-1`. */
  slug: string;
  title: string;
}

export interface Appearance extends MixlistRef {
  date_added: string | null;
}

export interface AlbumRef {
  id: number;
  name: string;
  /** "{id}-{name}" URL slug, e.g. `1-blood-sugar-sex-magik-deluxe-edition`. */
  slug: string;
  cover_image_url: string | null;
}

export interface MixlistSummary extends MixlistRef {
  description: string | null;
  date_created: string | null;
  sequence: number;
  is_mixlist: boolean;
  image_url: string | null;
  has_story: boolean;
  /** 1-based position in chronological order under the current filter. */
  number: number;
  cover_art: (string | null)[];
  track_count: number;
}

export interface AudioFeatures {
  danceability: number | null;
  energy: number | null;
  valence: number | null;
  tempo: number | null;
  acousticness: number | null;
  instrumentalness: number | null;
  speechiness: number | null;
  liveness: number | null;
  loudness: number | null;
  /** Pitch class, 0 = C … 11 = B; -1 when Spotify couldn't detect one. */
  musical_key: number | null;
  /** 1 = major, 0 = minor. */
  mode: number | null;
  time_signature: number | null;
}

export interface Track {
  position: number;
  date_added: string | null;
  song: {
    id: number;
    name: string;
    slug: string;
    artists: string;
    artist_id: number;
    artist_slug: string;
    spotify_uri: string | null;
    duration_ms: number | null;
    explicit: boolean | null;
    popularity: number | null;
  };
  album: AlbumRef & { release_date: string | null };
  audio_features: AudioFeatures | null;
  /** Other mixlists (under the filter) this song also appears on. */
  also_on: MixlistRef[];
}

export interface MixlistDetail extends Omit<MixlistSummary, 'cover_art' | 'track_count'> {
  /** Rendered block-editor HTML of the write-up, or null. */
  story: string | null;
  /** Password-protected, and this visitor hasn't entered the password: story and description are withheld. */
  story_locked: boolean;
  previous: MixlistRef | null;
  next: MixlistRef | null;
  tracks: Track[];
}

/** A genre or record label as a link: its name and its `/genres/{slug}` or `/labels/{slug}` slug. */
export interface NameRef {
  name: string;
  /** The sanitized name, e.g. `pop-punk` or `big-scary-monsters-recording-company`. */
  slug: string;
}

export interface ArtistSummary {
  id: number;
  name: string;
  /** "{id}-{name}" URL slug, e.g. `2-joyce-manor`. */
  slug: string;
  image_url: string | null;
  unique_song_count: number;
  appearance_count: number;
  mixlist_count: number;
  album_count: number;
  genres: NameRef[];
}

export interface ArtistDetail {
  id: number;
  name: string;
  slug: string;
  image_url: string | null;
  spotify_uri: string | null;
  genres: NameRef[];
  unique_song_count: number;
  appearance_count: number;
  albums: (AlbumRef & { release_date: string | null; record_label: string | null })[];
  mixlists: (MixlistRef & {
    sequence: number;
    first_song: { id: number; name: string; slug: string };
  })[];
  songs: {
    id: number;
    name: string;
    slug: string;
    explicit: boolean | null;
    album: AlbumRef;
    mixlists: Appearance[];
  }[];
  timeline: ArtistTimeline;
}

/**
 * An artist on the axis of every mixlist under the filter. Positions run
 * 1..total, oldest first: the same numbers the mixlist pages show.
 */
export interface ArtistTimeline {
  total: number;
  /** The first mixlist of each year, for axis labels. */
  years: { position: number; year: number }[];
  /** Mixlists featuring the artist, by position. */
  points: TimelinePoint[];
}

export interface TimelinePoint {
  position: number;
  date: string | null;
  mixlist: MixlistRef;
  songs: { id: number; name: string; slug: string; cover_image_url: string | null }[];
}

export interface AlbumSummary {
  id: number;
  name: string;
  slug: string;
  release_date: string | null;
  cover_image_url: string | null;
  record_label: string | null;
  record_label_slug: string | null;
  artist_id: number;
  artist_name: string;
  artist_slug: string;
  song_count: number;
}

export interface AlbumDetail extends Omit<AlbumSummary, 'song_count'> {
  spotify_uri: string | null;
  songs: {
    id: number;
    name: string;
    slug: string;
    artists: string;
    artist_id: number;
    artist_slug: string;
    track_number: number | null;
    explicit: boolean | null;
    /** True on compilations/splits where the track's artist isn't the album artist. */
    is_credited: boolean;
    mixlists: Appearance[];
  }[];
}

export interface SongListItem {
  id: number;
  name: string;
  /** "{id}-{name}" URL slug, e.g. `1-give-it-away`. */
  slug: string;
  artists: string;
  artist_id: number;
  artist_slug: string;
  explicit: boolean | null;
  duration_ms: number | null;
  mixlist_count: number;
  album: AlbumRef;
}

export interface SongDetail {
  id: number;
  name: string;
  slug: string;
  artists: string;
  spotify_uri: string | null;
  isrc: string | null;
  disc_number: number | null;
  track_number: number | null;
  duration_ms: number | null;
  explicit: boolean | null;
  popularity: number | null;
  artist: { id: number; name: string; slug: string; image_url: string | null };
  album: AlbumRef & { release_date: string | null; record_label: string | null };
  audio_features: AudioFeatures | null;
  mixlists: (Appearance & { position: number })[];
}

export interface Genre extends NameRef {
  artist_count: number;
}

export interface Label extends NameRef {
  album_count: number;
}

export interface SearchResults {
  mixlists: (MixlistRef & { is_mixlist: boolean })[];
  artists: {
    id: number;
    name: string;
    slug: string;
    image_url: string | null;
    mixlist_count: number;
  }[];
  albums: (AlbumRef & {
    release_date: string | null;
    artist_id: number;
    artist_name: string;
    artist_slug: string;
  })[];
  songs: {
    id: number;
    name: string;
    slug: string;
    artists: string;
    album_id: number;
    album_name: string;
    cover_image_url: string | null;
    mixlist_count: number;
  }[];
  genres: Genre[];
  labels: Label[];
}

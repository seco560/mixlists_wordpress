import { TestBed } from '@angular/core/testing';
import { AudioFeatures, Track } from '../../core/models';
import { AudioFeatureChart } from './audio-feature-chart';
import { featureChart } from './audio-features';

function track(position: number, features: Partial<AudioFeatures> | null): Track {
  return {
    position,
    date_added: null,
    song: {
      id: position,
      name: `Track ${position}`,
      slug: `${position}-track`,
      artists: 'Artist',
      artist_id: 1,
      artist_slug: '1-artist',
      spotify_uri: null,
      duration_ms: null,
      explicit: null,
      popularity: null,
    },
    album: { id: 1, name: 'Album', slug: '1-album', cover_image_url: null, release_date: null },
    audio_features: features && {
      danceability: null,
      energy: null,
      valence: null,
      tempo: null,
      acousticness: null,
      instrumentalness: null,
      speechiness: null,
      liveness: null,
      loudness: null,
      musical_key: null,
      mode: null,
      time_signature: null,
      ...features,
    },
    also_on: [],
  };
}

const order = (chart: ReturnType<typeof featureChart>) => chart.bars.map((b) => b.track.position);

describe('featureChart', () => {
  const tracks = [
    track(1, { danceability: 0.4, loudness: -5 }),
    track(2, null),
    track(3, { danceability: 0.8, loudness: -20 }),
    track(4, { danceability: 0.2, loudness: -10 }),
  ];

  it('keeps the playback order, or sorts by value with missing data last both ways', () => {
    expect(order(featureChart(tracks, 'danceability', 'track'))).toEqual([1, 2, 3, 4]);
    expect(order(featureChart(tracks, 'danceability', 'ascending'))).toEqual([4, 1, 3, 2]);
    expect(order(featureChart(tracks, 'danceability', 'descending'))).toEqual([3, 1, 4, 2]);
  });

  it('scales bars from zero to the highest value present', () => {
    const { bars, ticks } = featureChart(tracks, 'danceability', 'track');
    expect(bars.map((b) => b.percent)).toEqual([50, 0, 100, 25]);
    expect(bars[1].value).toBeNull();
    expect(ticks).toEqual(['0.80', '0.40', '0.00']);
  });

  it('draws louder tracks taller, although decibels are negative', () => {
    const { bars, ticks } = featureChart(tracks, 'loudness', 'track');
    expect(bars.map((b) => b.percent)).toEqual([75, 0, 0, 50]);
    expect(ticks).toEqual(['0.0 dB', '-10.0 dB', '-20.0 dB']);
  });

  it('names keys and modes, with no tick halfway between two categories', () => {
    const keyed = [
      track(1, { musical_key: 1, mode: 1 }),
      track(2, { musical_key: 11, mode: 0 }),
      track(3, { musical_key: -1, mode: 0 }),
    ];
    const keys = featureChart(keyed, 'musical_key', 'track');
    expect(keys.bars.map((b) => b.value)).toEqual(['C♯', 'B', null]);
    expect(keys.ticks).toEqual(['B', 'C']);
    expect(featureChart(keyed, 'mode', 'track').ticks).toEqual(['Major', 'Minor']);
  });

  it('still has a scale when every value is zero, and no ticks without data', () => {
    const zero = featureChart([track(1, { instrumentalness: 0 })], 'instrumentalness', 'track');
    expect(zero.bars[0].percent).toBe(0);
    expect(zero.ticks).toEqual(['1.00', '0.50', '0.00']);
    expect(featureChart([track(1, null)], 'energy', 'track').ticks).toEqual([]);
  });
});

describe('AudioFeatureChart', () => {
  function render(tracks: Track[]) {
    const fixture = TestBed.createComponent(AudioFeatureChart);
    fixture.componentRef.setInput('tracks', tracks);
    fixture.detectChanges();
    const el: HTMLElement = fixture.nativeElement;
    const positions = () => [...el.querySelectorAll('.position')].map((p) => p.textContent);
    return { fixture, el, positions };
  }

  it('switches the stat and the order', () => {
    const { fixture, el, positions } = render([
      track(1, { danceability: 0.9, tempo: 90 }),
      track(2, { danceability: 0.1, tempo: 180 }),
    ]);
    expect(positions()).toEqual(['1', '2']);

    el.querySelector<HTMLInputElement>('input[value="ascending"]')!.click();
    fixture.detectChanges();
    expect(positions()).toEqual(['2', '1']);

    const select = el.querySelector('select')!;
    select.value = 'tempo';
    select.dispatchEvent(new Event('change'));
    fixture.detectChanges();
    expect(positions()).toEqual(['1', '2']);
    expect(el.querySelector('li')!.title).toBe('Track 1\nArtist\n90 BPM');
  });

  it('says so when no track has data', () => {
    const { el } = render([track(1, null)]);
    expect(el.querySelector('.chart')).toBeNull();
    expect(el.textContent).toContain('No danceability data for this mixlist yet.');
  });
});

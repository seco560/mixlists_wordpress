import { DurationPipe, PluralPipe, SpotifyUrlPipe, YearPipe, htmlToText } from './format';

describe('DurationPipe', () => {
  const pipe = new DurationPipe();

  it('formats milliseconds as m:ss', () => {
    expect(pipe.transform(217981)).toBe('3:38');
    expect(pipe.transform(5000)).toBe('0:05');
  });

  it('renders nothing for missing durations', () => {
    expect(pipe.transform(null)).toBe('');
  });
});

describe('SpotifyUrlPipe', () => {
  const pipe = new SpotifyUrlPipe();

  it('turns Spotify URIs into open.spotify.com links', () => {
    expect(pipe.transform('spotify:track:0uppYCG86ajpV2hSR3dJJ0')).toBe(
      'https://open.spotify.com/track/0uppYCG86ajpV2hSR3dJJ0',
    );
  });

  it('rejects anything that is not a well-formed URI', () => {
    expect(pipe.transform('javascript:alert(1)')).toBeNull();
    expect(pipe.transform(null)).toBeNull();
  });
});

describe('YearPipe', () => {
  it('takes the year from full and year-only dates', () => {
    const pipe = new YearPipe();
    expect(pipe.transform('1991-09-24')).toBe('1991');
    expect(pipe.transform('2008')).toBe('2008');
  });
});

describe('PluralPipe', () => {
  const pipe = new PluralPipe();

  it('picks the singular only for exactly one', () => {
    expect(pipe.transform(1, 'song')).toBe('1 song');
    expect(pipe.transform(0, 'song')).toBe('0 songs');
    expect(pipe.transform(2049, 'song')).toBe('2,049 songs');
    expect(pipe.transform(3, 'mixlist', 'mixlistz')).toBe('3 mixlistz');
  });
});

describe('htmlToText', () => {
  it('decodes entities and drops tags', () => {
    expect(htmlToText('It&#8217;s <em>here</em>')).toBe('It’s here');
  });
});

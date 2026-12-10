import { idFromSlug, songAnchor } from './slug';

describe('idFromSlug', () => {
  it('reads the leading id', () => {
    expect(idFromSlug('2-joyce-manor')).toBe(2);
    expect(idFromSlug('1242-greatest-hits')).toBe(1242);
    expect(idFromSlug('42')).toBe(42);
  });

  it('builds the fragment for a song on a mixlist page', () => {
    expect(songAnchor(2764)).toBe('song-2764');
  });

  it('rejects params without a leading id', () => {
    expect(idFromSlug('joyce-manor')).toBeNaN();
    expect(idFromSlug('2joyce')).toBeNaN();
    expect(idFromSlug(undefined)).toBeNaN();
  });
});

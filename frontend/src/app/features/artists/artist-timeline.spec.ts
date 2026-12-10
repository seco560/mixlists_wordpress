import { TimelinePoint } from '../../core/models';
import { tooltipLines, visibleYears, xPercent } from './artist-timeline';

describe('artist timeline layout', () => {
  it('centres each position in its column', () => {
    expect(xPercent(1, 4)).toBe(12.5);
    expect(xPercent(4, 4)).toBe(87.5);
    expect(xPercent(1, 0)).toBe(0);
  });

  it('skips year labels that would crowd the previous one', () => {
    const years = [
      { position: 1, year: 2017 },
      { position: 2, year: 2018 }, // 1 column later: too close at 100px wide
      { position: 50, year: 2019 },
    ];
    expect(visibleYears(years, 100, 100).map((y) => y.year)).toEqual([2017, 2019]);
    expect(visibleYears(years, 100, 10_000).map((y) => y.year)).toEqual([2017, 2018, 2019]);
  });

  it('lists up to six songs in a tooltip, then a count', () => {
    const point: TimelinePoint = {
      position: 26,
      date: '2018-11-02T00:00:00Z',
      mixlist: { id: 1, slug: 'setlisting', title: 'Setlisting' },
      songs: Array.from({ length: 8 }, (_, i) => ({
        id: i,
        name: `Song ${i}`,
        slug: `${i}-song`,
        cover_image_url: null,
      })),
    };
    const lines = tooltipLines(point, '2 Nov 2018');
    expect(lines[0]).toBe('#26 Setlisting · 2 Nov 2018');
    expect(lines.slice(1, 3)).toEqual(['♪ Song 0', '♪ Song 1']);
    expect(lines).toHaveLength(8);
    expect(lines[7]).toBe('+2 more');
  });
});

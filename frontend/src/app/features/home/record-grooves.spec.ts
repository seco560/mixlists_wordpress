import { MixlistSummary } from '../../core/models';
import { GROOVE_COLORS, GROOVE_GAP, arcPath, recordGrooves } from './record-grooves';

function mixlist(id: number, date: string | null, tracks: number): MixlistSummary {
  return {
    id,
    slug: `m-${id}`,
    title: `Mixlist ${id}`,
    description: null,
    date_created: date,
    sequence: id,
    is_mixlist: true,
    image_url: null,
    has_story: false,
    number: id,
    cover_art: [],
    track_count: tracks,
  };
}

describe('recordGrooves', () => {
  const list = [
    mixlist(1, '2018-02-01T00:00:00Z', 10),
    mixlist(2, '2018-05-01T00:00:00Z', 30),
    mixlist(3, '2019-01-01T00:00:00Z', 12),
    mixlist(4, null, 12),
  ];

  it('puts one ring per year, oldest on the outside', () => {
    const rings = recordGrooves(list, 100, 60);
    expect(rings.map((r) => r.year)).toEqual([2018, 2019]);
    expect(rings[0].radius).toBe(90);
    expect(rings[1].radius).toBe(70);
    expect(rings[0].width).toBe(20);
  });

  it('sizes each mixlist by its share of the year’s tracks', () => {
    const [ring] = recordGrooves(list, 100, 60);
    const [a, b] = ring.segments;
    const usable = 360 - 2 * GROOVE_GAP;
    expect(a.end - a.start).toBeCloseTo(usable / 4);
    expect(b.end - b.start).toBeCloseTo((usable * 3) / 4);
    expect(b.start - a.end).toBeCloseTo(GROOVE_GAP);
  });

  it('leaves out mixlists without a date', () => {
    const ids = recordGrooves(list, 100, 60).flatMap((r) => r.segments.map((s) => s.mixlist.id));
    expect(ids).toEqual([1, 2, 3]);
  });

  it('spans the icon palette from the outer ring to the inner one', () => {
    const rings = recordGrooves(list, 100, 60);
    expect(rings[0].color).toBe(GROOVE_COLORS[0]);
    expect(rings[1].color).toBe(GROOVE_COLORS[GROOVE_COLORS.length - 1]);
  });

  it('is empty without mixlists', () => {
    expect(recordGrooves([], 100, 60)).toEqual([]);
  });
});

describe('arcPath', () => {
  it('draws clockwise from 12 o’clock', () => {
    expect(arcPath(0, 0, 10, 0, 90)).toBe('M 0.00 -10.00 A 10 10 0 0 1 10.00 0.00');
  });

  it('sets the large-arc flag past half a turn', () => {
    expect(arcPath(0, 0, 10, 0, 270)).toContain('A 10 10 0 1 1');
  });
});

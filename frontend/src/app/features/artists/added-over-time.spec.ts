import { ArtistDetail } from '../../core/models';
import { addedByYear } from './added-over-time';

type Song = ArtistDetail['songs'][number];

function song(id: number, dates: (string | null)[]): Song {
  return {
    id,
    name: `Song ${id}`,
    slug: `${id}-song`,
    explicit: null,
    album: { id: 1, name: 'Album', slug: '1-album', cover_image_url: null },
    mixlists: dates.map((date_added, i) => ({
      id: i + 1,
      slug: `mixlist-${i + 1}`,
      title: `Mixlist ${i + 1}`,
      date_added,
    })),
  };
}

describe('addedByYear', () => {
  it('counts every appearance by the year it was added, keeping empty years', () => {
    const years = addedByYear([
      song(1, ['2018-02-01T00:00:00Z', '2021-06-01T00:00:00Z']),
      song(2, ['2018-11-02T00:00:00Z', null]),
    ]);
    expect(years.map((y) => [y.year, y.count])).toEqual([
      [2018, 2],
      [2019, 0],
      [2020, 0],
      [2021, 1],
    ]);
    expect(years[0].columns[0].map((e) => e.song.id)).toEqual([1, 2]);
    expect(years[1].columns).toEqual([]);
  });

  it('wraps a busy year into columns of six', () => {
    const [year] = addedByYear([song(1, Array(14).fill('2020-01-01T00:00:00Z'))]);
    expect(year.columns.map((c) => c.length)).toEqual([6, 6, 2]);
  });

  it('is empty when nothing has a date', () => {
    expect(addedByYear([song(1, [null])])).toEqual([]);
  });
});

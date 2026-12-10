import { toPage } from './song-list';

describe('toPage', () => {
  it('turns the ?page= query param into a whole page number', () => {
    expect(toPage('3')).toBe(3);
    expect(toPage('2.5')).toBe(2);
    expect(toPage('0')).toBe(1);
    expect(toPage('-4')).toBe(1);
    expect(toPage('abc')).toBe(1);
    expect(toPage(undefined)).toBe(1);
  });
});

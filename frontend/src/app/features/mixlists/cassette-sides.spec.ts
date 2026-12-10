import { cassetteSides } from './cassette-sides';

const min = (m: number) => m * 60_000;
const id = (ms: number) => ms;

describe('cassetteSides', () => {
  it('ends side A where the sides are most even, keeping the order', () => {
    const sides = cassetteSides([min(10), min(5), min(5), min(10)], id);
    expect(sides.a).toEqual([min(10), min(5)]);
    expect(sides.b).toEqual([min(5), min(10)]);
    expect(sides.aMs).toBe(min(15));
    expect(sides.bMs).toBe(min(15));
  });

  it('minimises the longer side when an even split is impossible', () => {
    const sides = cassetteSides([min(20), min(3), min(3), min(3)], id);
    expect(sides.a).toEqual([min(20)]);
    expect(sides.bMs).toBe(min(9));
  });

  it('splits tracks of unknown length by count', () => {
    const sides = cassetteSides([0, 0, 0, 0, 0], id);
    expect(sides.a.length).toBe(3);
    expect(sides.b.length).toBe(2);
  });

  it('picks the shortest tape whose side holds the longer side', () => {
    expect(cassetteSides([min(20), min(20)], id).tape).toBe('C46');
    expect(cassetteSides([min(25), min(25)], id).tape).toBe('C60');
    expect(cassetteSides([min(40), min(40)], id).tape).toBe('C90');
  });

  it('needs several tapes past a C120', () => {
    const long = Array.from({ length: 50 }, () => min(5));
    expect(cassetteSides(long, id).tape).toBe('3 × C120');
  });

  it('handles an empty or single-track list', () => {
    expect(cassetteSides([], id).a).toEqual([]);
    const one = cassetteSides([min(4)], id);
    expect(one.a.length).toBe(1);
    expect(one.tape).toBe('C46');
  });
});

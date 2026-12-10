import { isStaleChunkError } from './stale-chunks';

describe('isStaleChunkError', () => {
  it('recognises failed lazy-chunk imports in each browser wording', () => {
    expect(
      isStaleChunkError(
        new TypeError('Failed to fetch dynamically imported module: https://x/chunk-A.js'),
      ),
    ).toBe(true);
    expect(isStaleChunkError(new TypeError('Importing a module script failed.'))).toBe(true);
    expect(isStaleChunkError(new TypeError('error loading dynamically imported module'))).toBe(
      true,
    );
  });

  it('ignores other navigation errors', () => {
    expect(isStaleChunkError(new Error('NG04002: Cannot match any routes'))).toBe(false);
  });
});

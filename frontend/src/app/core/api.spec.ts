import { provideHttpClient } from '@angular/common/http';
import { TestBed } from '@angular/core/testing';
import { Api } from './api';
import { APP_CONFIG, readAppConfig } from './app-config';
import { FilterStore } from './filter-store';

describe('Api.url', () => {
  let api: Api;
  let filter: FilterStore;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), { provide: APP_CONFIG, useValue: readAppConfig() }],
    });
    api = TestBed.inject(Api);
    filter = TestBed.inject(FilterStore);
  });

  it('always carries the current filter', () => {
    expect(api.url('artists')).toBe('/wp-json/mixlists/v1/artists?filter=mixlists');
    filter.set('all');
    expect(api.url('artists')).toBe('/wp-json/mixlists/v1/artists?filter=all');
  });

  it('skips empty params and encodes values', () => {
    expect(api.url('artists', { genre: undefined })).toBe(
      '/wp-json/mixlists/v1/artists?filter=mixlists',
    );
    expect(api.url('artists', { genre: 'pop punk' })).toBe(
      '/wp-json/mixlists/v1/artists?filter=mixlists&genre=pop%20punk',
    );
  });

  it('lets an explicit filter override the global one', () => {
    expect(api.url('mixlists', { filter: 'all' })).toBe('/wp-json/mixlists/v1/mixlists?filter=all');
  });
});

describe('FilterStore wording', () => {
  it('says Mixlist under the default filter and Playlist otherwise', () => {
    const store = new FilterStore();
    expect(store.pluralNoun()).toBe('Mixlists');
    store.set('playlists');
    expect(store.noun()).toBe('Playlist');
  });
});

describe('readAppConfig', () => {
  it('merges the theme-provided JSON over the defaults', () => {
    const doc = document.implementation.createHTMLDocument();
    const script = doc.createElement('script');
    script.id = 'wp-script-module-data-mixlists-app';
    script.type = 'application/json';
    script.text = JSON.stringify({
      apiRoot: 'https://example.test/wp-json/mixlists/v1',
      canEdit: true,
    });
    doc.body.append(script);

    const config = readAppConfig(doc);
    expect(config.apiRoot).toBe('https://example.test/wp-json/mixlists/v1');
    expect(config.canEdit).toBe(true);
    expect(config.basePath).toBe('/');
  });

  it('falls back to defaults on malformed JSON', () => {
    const doc = document.implementation.createHTMLDocument();
    doc.body.innerHTML =
      '<script id="wp-script-module-data-mixlists-app" type="application/json">{nope</script>';
    expect(readAppConfig(doc).apiRoot).toBe('/wp-json/mixlists/v1');
  });
});

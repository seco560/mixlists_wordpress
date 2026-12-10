import { HttpClient, provideHttpClient, withInterceptors } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { APP_CONFIG, readAppConfig } from './app-config';
import { wpNonceInterceptor } from './wp-nonce.interceptor';

describe('wpNonceInterceptor', () => {
  let http: HttpClient;
  let backend: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [
        provideHttpClient(withInterceptors([wpNonceInterceptor])),
        provideHttpClientTesting(),
        { provide: APP_CONFIG, useValue: { ...readAppConfig(), nonce: 'abc123' } },
      ],
    });
    http = TestBed.inject(HttpClient);
    backend = TestBed.inject(HttpTestingController);
  });

  afterEach(() => backend.verify());

  it('signs writes to our API', () => {
    http.post('/wp-json/mixlists/v1/mixlists/flags', {}).subscribe();
    expect(
      backend.expectOne('/wp-json/mixlists/v1/mixlists/flags').request.headers.get('X-WP-Nonce'),
    ).toBe('abc123');
  });

  it('leaves reads and other hosts unsigned', () => {
    http.get('/wp-json/mixlists/v1/artists').subscribe();
    http.post('https://example.test/wp-json/mixlists/v1/x', {}).subscribe();
    expect(
      backend.expectOne('/wp-json/mixlists/v1/artists').request.headers.has('X-WP-Nonce'),
    ).toBe(false);
    expect(
      backend
        .expectOne('https://example.test/wp-json/mixlists/v1/x')
        .request.headers.has('X-WP-Nonce'),
    ).toBe(false);
  });
});

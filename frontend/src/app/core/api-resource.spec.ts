import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { ApplicationRef, Injector, runInInjectionContext } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { apiResource } from './api-resource';

describe('apiResource', () => {
  it('returns undefined instead of throwing after a failed request', async () => {
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()],
    });
    const resource = runInInjectionContext(TestBed.inject(Injector), () =>
      apiResource<{ id: number }>(() => '/wp-json/x/1'),
    );
    TestBed.inject(ApplicationRef).tick();

    TestBed.inject(HttpTestingController)
      .expectOne('/wp-json/x/1')
      .flush({ code: 'mixlists_not_found' }, { status: 404, statusText: 'Not Found' });
    await TestBed.inject(ApplicationRef).whenStable();

    expect(() => resource.value()).not.toThrow();
    expect(resource.value()).toBeUndefined();
    expect(resource.hasValue()).toBe(false);
    expect(resource.error()).toBeTruthy();
  });
});

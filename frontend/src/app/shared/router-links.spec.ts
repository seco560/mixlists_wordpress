import { Component } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { Router, provideRouter } from '@angular/router';
import { APP_CONFIG, readAppConfig } from '../core/app-config';
import { RouterLinks } from './router-links';

@Component({
  imports: [RouterLinks],
  template: `<div appRouterLinks>
    <a id="internal" href="/mixlists/minor-mix-1">in</a>
    <a id="external" href="https://open.spotify.com/track/x">out</a>
    <a id="admin" href="/wp-admin/">admin</a>
  </div>`,
})
class Host {}

describe('RouterLinks', () => {
  let navigate: ReturnType<typeof vi.spyOn>;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideRouter([]), { provide: APP_CONFIG, useValue: readAppConfig() }],
    });
    navigate = vi.spyOn(TestBed.inject(Router), 'navigateByUrl').mockResolvedValue(true);
  });

  function click(id: string, init: MouseEventInit = {}): MouseEvent {
    const fixture = TestBed.createComponent(Host);
    fixture.detectChanges();
    const event = new MouseEvent('click', { bubbles: true, cancelable: true, button: 0, ...init });
    fixture.nativeElement.querySelector(`#${id}`).dispatchEvent(event);
    return event;
  }

  it('routes same-origin app links in-app', () => {
    const event = click('internal');
    expect(event.defaultPrevented).toBe(true);
    expect(navigate).toHaveBeenCalledWith('/mixlists/minor-mix-1');
  });

  it('leaves external links, wp-admin and modified clicks to the browser', () => {
    expect(click('external').defaultPrevented).toBe(false);
    expect(click('admin').defaultPrevented).toBe(false);
    expect(click('internal', { metaKey: true }).defaultPrevented).toBe(false);
    expect(navigate).not.toHaveBeenCalled();
  });
});

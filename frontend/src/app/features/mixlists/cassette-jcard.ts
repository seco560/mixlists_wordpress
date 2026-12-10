import { DOCUMENT } from '@angular/common';
import {
  ChangeDetectionStrategy,
  Component,
  ElementRef,
  computed,
  effect,
  inject,
  input,
  output,
  viewChild,
} from '@angular/core';
import { MixlistDetail, Track } from '../../core/models';
import { CassetteCard } from './cassette-card';
import { cassetteSides } from './cassette-sides';

/**
 * A mixlist dubbed to tape: a printable cassette J-card ({@link CassetteCard})
 * in a modal <dialog>. The running order is split between side A and side B
 * where the sides come out most even (see {@link cassetteSides}). Printing
 * prints only the card: global print rules in styles.scss key off the
 * `jcard-open` class this sets on <html> while open.
 */
@Component({
  selector: 'app-cassette-jcard',
  imports: [CassetteCard],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <dialog #dialog aria-labelledby="jcard-heading" (close)="closed.emit()">
      <div class="tools">
        <div>
          <h2 id="jcard-heading">Dub it to tape</h2>
          <p>
            A J-card for a {{ sides().tape }} cassette. Print at 100%, cut along the outline, fold
            on the dashed lines.
          </p>
        </div>
        <button type="button" class="primary" (click)="print()">Print</button>
        <button type="button" (click)="dialog.close()">Close</button>
      </div>

      <app-cassette-card [mixlist]="mixlist()" [covers]="covers()" [sides]="sides()" />
    </dialog>
  `,
  styles: `
    dialog {
      inline-size: min(100vw - 2rem, 38rem);
      max-inline-size: none;
      max-block-size: calc(100dvh - 2rem);
      padding: 1.25rem;
      border: 1px solid var(--border);
      border-radius: var(--radius);
      background: var(--surface-1);
      color: var(--text);
    }
    dialog::backdrop {
      background: rgb(8 12 22 / 70%);
      backdrop-filter: blur(3px);
    }
    .tools {
      display: flex;
      align-items: flex-start;
      gap: 0.5rem;
      margin-bottom: 1rem;
    }
    .tools div {
      flex: 1;
    }
    h2 {
      margin: 0;
      font-size: 1.2rem;
    }
    .tools p {
      margin: 0.25rem 0 0;
      font-size: 0.85rem;
      color: var(--text-muted);
    }

    @media print {
      dialog {
        position: static;
        inline-size: auto;
        max-block-size: none;
        padding: 0;
        border: 0;
        background: none;
        overflow: visible;
      }
      dialog::backdrop {
        display: none;
      }
    }
  `,
})
export class CassetteJCard {
  readonly mixlist = input.required<MixlistDetail>();
  readonly covers = input.required<(string | null)[]>();
  readonly open = input(false);
  /** The dialog closed: Close, Escape, or the open input turning false. */
  readonly closed = output<void>();

  private readonly dialog = viewChild.required<ElementRef<HTMLDialogElement>>('dialog');
  private readonly document = inject(DOCUMENT);

  protected readonly sides = computed(() =>
    cassetteSides<Track>(this.mixlist().tracks, (t) => t.song.duration_ms ?? 0),
  );

  constructor() {
    effect((onCleanup) => {
      const dialog = this.dialog().nativeElement;
      const root = this.document.documentElement;
      if (this.open()) {
        if (!dialog.open) {
          dialog.showModal();
        }
        root.classList.add('jcard-open');
      } else if (dialog.open) {
        dialog.close();
      }
      onCleanup(() => root.classList.remove('jcard-open'));
    });
  }

  protected print(): void {
    this.document.defaultView?.print();
  }
}

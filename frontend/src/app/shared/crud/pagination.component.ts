import { Component, computed, input, output } from '@angular/core';

@Component({
  selector: 'app-pagination',
  template: `
    <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-3 text-xs text-slate-500 sm:flex-row">
      <span>
        Mostrando {{ total() ? (page() - 1) * perPage() + 1 : 0 }}–{{ min(page() * perPage(), total()) }} de {{ total() }}
      </span>
      <div class="flex items-center gap-1">
        <button class="btn-icon disabled:opacity-40" [disabled]="page() <= 1" (click)="go(page() - 1)">
          <span class="material-symbols-outlined text-[18px]">chevron_left</span>
        </button>
        @for (p of pages(); track $index) {
          @if (p === 0) {
            <span class="px-1">…</span>
          } @else {
            <button class="h-7 min-w-7 rounded px-2 text-xs font-semibold transition"
              [class]="p === page() ? 'bg-sky-700 text-white' : 'text-slate-600 hover:bg-slate-100'" (click)="go(p)">{{ p }}</button>
          }
        }
        <button class="btn-icon disabled:opacity-40" [disabled]="page() >= totalPages()" (click)="go(page() + 1)">
          <span class="material-symbols-outlined text-[18px]">chevron_right</span>
        </button>
      </div>
    </div>
  `,
})
export class PaginationComponent {
  page = input.required<number>();
  perPage = input.required<number>();
  total = input.required<number>();
  pageChange = output<number>();

  protected totalPages = computed(() => Math.max(1, Math.ceil(this.total() / this.perPage())));

  /** Números de página con elipsis (0 = "…") */
  protected pages = computed(() => {
    const t = this.totalPages();
    const c = this.page();
    if (t <= 7) return Array.from({ length: t }, (_, i) => i + 1);
    const set = new Set([1, 2, c - 1, c, c + 1, t - 1, t].filter((p) => p >= 1 && p <= t));
    const sorted = [...set].sort((a, b) => a - b);
    const out: number[] = [];
    sorted.forEach((p, i) => {
      if (i && p - sorted[i - 1] > 1) out.push(0);
      out.push(p);
    });
    return out;
  });

  protected min = Math.min;

  protected go(p: number): void {
    if (p >= 1 && p <= this.totalPages() && p !== this.page()) this.pageChange.emit(p);
  }
}

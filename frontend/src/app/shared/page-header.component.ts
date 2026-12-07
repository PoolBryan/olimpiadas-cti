import { Component, input } from '@angular/core';

@Component({
  selector: 'app-page-header',
  template: `
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <h1 class="text-xl font-bold text-slate-800">{{ title() }}</h1>
        @if (subtitle() || total() !== null) {
          <p class="mt-1 text-xs text-slate-500">
            {{ subtitle() }}
            @if (total() !== null) {
              <span class="ml-1 rounded-md bg-slate-100 px-2 py-0.5 font-semibold text-slate-600">{{ total() }} registros</span>
            }
          </p>
        }
      </div>
      <div class="flex flex-wrap items-center gap-2"><ng-content /></div>
    </div>
  `,
})
export class PageHeaderComponent {
  title = input.required<string>();
  subtitle = input<string | null>(null);
  total = input<number | null>(null);
}

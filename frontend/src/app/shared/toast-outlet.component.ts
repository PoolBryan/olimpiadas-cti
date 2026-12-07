import { Component, inject } from '@angular/core';

import { ToastService } from './toast.service';

@Component({
  selector: 'app-toast-outlet',
  template: `
    <div class="pointer-events-none fixed right-4 top-4 z-[100] flex w-[min(92vw,380px)] flex-col gap-2">
      @for (t of toast.toasts(); track t.id) {
        <div class="pointer-events-auto flex items-start gap-3 rounded-xl border bg-white px-4 py-3 text-sm shadow-lg"
          [class.border-emerald-200]="t.type === 'success'" [class.border-red-200]="t.type === 'error'"
          [class.border-amber-200]="t.type === 'warning'" [class.border-sky-200]="t.type === 'info'">
          <span class="material-symbols-outlined text-[20px]"
            [class.text-emerald-600]="t.type === 'success'" [class.text-red-600]="t.type === 'error'"
            [class.text-amber-600]="t.type === 'warning'" [class.text-sky-600]="t.type === 'info'">
            {{ icons[t.type] }}
          </span>
          <p class="flex-1 text-slate-700">{{ t.message }}</p>
          <button class="text-slate-400 hover:text-slate-600" (click)="toast.dismiss(t.id)">
            <span class="material-symbols-outlined text-[18px]">close</span>
          </button>
        </div>
      }
    </div>

    @if (toast.confirmState(); as c) {
      <div class="fixed inset-0 z-[90] flex items-center justify-center bg-slate-900/40 p-4" (click)="toast.resolveConfirm(false)">
        <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl" (click)="$event.stopPropagation()">
          <div class="mb-4 flex h-11 w-11 items-center justify-center rounded-full"
            [class.bg-red-50]="c.danger" [class.bg-sky-50]="!c.danger">
            <span class="material-symbols-outlined" [class.text-red-600]="c.danger" [class.text-sky-600]="!c.danger">
              {{ c.danger ? 'delete' : 'help' }}
            </span>
          </div>
          <h3 class="text-base font-bold text-slate-800">{{ c.title ?? 'Confirmar' }}</h3>
          <p class="mt-1.5 text-sm text-slate-500">{{ c.message }}</p>
          <div class="mt-6 flex justify-end gap-2">
            <button class="btn btn-secondary" (click)="toast.resolveConfirm(false)">{{ c.cancelText ?? 'Cancelar' }}</button>
            <button class="btn" [class.btn-danger]="c.danger" [class.btn-primary]="!c.danger" (click)="toast.resolveConfirm(true)">
              {{ c.confirmText ?? 'Aceptar' }}
            </button>
          </div>
        </div>
      </div>
    }
  `,
})
export class ToastOutletComponent {
  protected toast = inject(ToastService);
  protected icons = { success: 'check_circle', error: 'error', warning: 'warning', info: 'info' };
}

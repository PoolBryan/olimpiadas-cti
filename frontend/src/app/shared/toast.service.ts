import { Injectable, signal } from '@angular/core';

export type ToastType = 'success' | 'error' | 'info' | 'warning';

export interface Toast {
  id: number;
  type: ToastType;
  message: string;
}

export interface ConfirmOptions {
  title?: string;
  message: string;
  confirmText?: string;
  cancelText?: string;
  danger?: boolean;
}

interface PendingConfirm extends ConfirmOptions {
  resolve: (ok: boolean) => void;
}

/** Notificaciones (toasts) y diálogo de confirmación globales. */
@Injectable({ providedIn: 'root' })
export class ToastService {
  readonly toasts = signal<Toast[]>([]);
  readonly confirmState = signal<PendingConfirm | null>(null);
  private nextId = 1;

  show(message: string, type: ToastType = 'info', ms = 3500): void {
    const id = this.nextId++;
    this.toasts.update((t) => [...t, { id, type, message }]);
    setTimeout(() => this.dismiss(id), ms);
  }

  success(message: string): void { this.show(message, 'success'); }
  error(message: string): void { this.show(message, 'error', 5000); }
  warning(message: string): void { this.show(message, 'warning', 4500); }
  info(message: string): void { this.show(message, 'info'); }

  dismiss(id: number): void {
    this.toasts.update((t) => t.filter((x) => x.id !== id));
  }

  confirm(options: ConfirmOptions | string): Promise<boolean> {
    const opts = typeof options === 'string' ? { message: options } : options;
    return new Promise((resolve) => this.confirmState.set({ ...opts, resolve }));
  }

  /** Atajo para eliminar registros. */
  confirmDelete(what = 'este registro'): Promise<boolean> {
    return this.confirm({
      title: 'Eliminar registro',
      message: `¿Seguro que desea eliminar ${what}? Esta acción no se puede deshacer.`,
      confirmText: 'Sí, eliminar',
      danger: true,
    });
  }

  resolveConfirm(ok: boolean): void {
    this.confirmState()?.resolve(ok);
    this.confirmState.set(null);
  }
}

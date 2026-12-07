import { Component, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router } from '@angular/router';

import { errorMessage } from '../../core/api.service';
import { AuthService } from '../../core/auth.service';
import { ToastService } from '../../shared/toast.service';

@Component({
  selector: 'app-change-password',
  imports: [FormsModule],
  template: `
    <div class="mx-auto max-w-lg">
      @if (auth.user()?.must_change_password) {
        <div class="mb-4 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
          <span class="material-symbols-outlined text-[20px]">lock_clock</span>
          <p>Por seguridad debe cambiar su contraseña antes de continuar usando el sistema.</p>
        </div>
      }

      <form class="card p-6" (ngSubmit)="save()">
        <div class="mb-5 flex items-center gap-3">
          <div class="flex h-11 w-11 items-center justify-center rounded-full bg-sky-50 text-sky-700">
            <span class="material-symbols-outlined">key</span>
          </div>
          <div>
            <h1 class="text-lg font-bold text-slate-800">Cambiar contraseña</h1>
            <p class="text-xs text-slate-500">Mínimo 8 caracteres, con letras y números.</p>
          </div>
        </div>

        <div class="space-y-4">
          <div>
            <label class="form-label" for="current">Contraseña actual</label>
            <input id="current" name="current" type="password" class="form-input" [(ngModel)]="current" autocomplete="current-password" [class.invalid]="errors()['current_password']">
            @if (errors()['current_password']; as e) { <p class="form-error">{{ e }}</p> }
          </div>
          <div>
            <label class="form-label" for="password">Nueva contraseña</label>
            <input id="password" name="password" type="password" class="form-input" [(ngModel)]="password" (ngModelChange)="pwd.set($event)" autocomplete="new-password" [class.invalid]="errors()['password']">
            <div class="mt-2 flex gap-1">
              @for (i of [1, 2, 3, 4]; track i) {
                <div class="h-1 flex-1 rounded-full" [class]="strength() >= i ? strengthColor() : 'bg-slate-200'"></div>
              }
            </div>
            @if (errors()['password']; as e) { <p class="form-error">{{ e }}</p> }
          </div>
          <div>
            <label class="form-label" for="confirm">Confirmar nueva contraseña</label>
            <input id="confirm" name="confirm" type="password" class="form-input" [(ngModel)]="confirm" autocomplete="new-password">
          </div>
        </div>

        <div class="mt-6 flex justify-end gap-2">
          @if (!auth.user()?.must_change_password) {
            <button type="button" class="btn btn-secondary" (click)="router.navigateByUrl('/')">Cancelar</button>
          }
          <button class="btn btn-primary" [disabled]="saving()">
            <span class="material-symbols-outlined text-[18px]">save</span> {{ saving() ? 'Guardando...' : 'Actualizar contraseña' }}
          </button>
        </div>
      </form>
    </div>
  `,
})
export class ChangePasswordComponent {
  protected auth = inject(AuthService);
  protected router = inject(Router);
  private toast = inject(ToastService);

  protected current = '';
  protected password = '';
  protected confirm = '';
  protected pwd = signal('');
  protected saving = signal(false);
  protected errors = signal<Record<string, string>>({});

  protected strength = computed(() => {
    const p = this.pwd();
    return [p.length >= 8, /[a-z]/i.test(p) && /\d/.test(p), /[A-Z]/.test(p) && /[a-z]/.test(p), /[^A-Za-z0-9]/.test(p)].filter(Boolean).length;
  });
  protected strengthColor = computed(() => ['bg-red-400', 'bg-red-400', 'bg-amber-400', 'bg-sky-500', 'bg-emerald-500'][this.strength()]);

  protected async save(): Promise<void> {
    if (this.password !== this.confirm) {
      this.errors.set({ password: 'Las contraseñas no coinciden.' });
      return;
    }
    this.saving.set(true);
    this.errors.set({});
    try {
      const msg = await this.auth.changePassword(this.current, this.password, this.confirm);
      this.toast.success(msg);
      this.router.navigateByUrl('/');
    } catch (err: any) {
      const errs = err?.error?.errors ?? {};
      this.errors.set(Object.fromEntries(Object.entries(errs).map(([k, v]: any) => [k, v[0]])));
      this.toast.error(errorMessage(err));
    } finally {
      this.saving.set(false);
    }
  }
}

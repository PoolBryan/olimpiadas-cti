import { Component, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';

import { ApiService, errorMessage, toFormData } from '../../core/api.service';
import { ToastService } from '../toast.service';
import { CrudConfig, FieldDef, OptionSource } from './crud.types';

/**
 * Formulario genérico. Carga /{modulo}/form/{id} (los datos que recibía la vista
 * Blade: registro + catálogos) y guarda con POST /{modulo}/store/{id} (FormData).
 */
@Component({
  selector: 'app-crud-form',
  imports: [FormsModule, RouterLink],
  template: `
    <div class="mb-5 flex items-center gap-3">
      <a routerLink=".." class="btn-icon h-9 w-9 border border-slate-200 bg-white">
        <span class="material-symbols-outlined text-[20px]">arrow_back</span>
      </a>
      <div>
        <h1 class="text-xl font-bold text-slate-800">{{ id ? 'Editar' : 'Nuevo' }} {{ cfg.singular }}</h1>
        <p class="text-xs text-slate-500">{{ cfg.title }}</p>
      </div>
    </div>

    @if (loading()) {
      <div class="card flex min-h-[260px] items-center justify-center text-slate-400">
        <span class="material-symbols-outlined animate-spin">progress_activity</span>
      </div>
    } @else {
      <form class="card max-w-4xl p-5 md:p-6" (ngSubmit)="save()" novalidate>
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
          @for (f of visibleFields(); track f.name) {
            <div [style.grid-column]="f.full || f.type === 'textarea' || f.type === 'image' ? '1 / -1' : null">
              @if (f.type !== 'checkbox') {
                <label class="form-label" [for]="f.name">{{ f.label }} @if (f.required) {<span class="text-red-500">*</span>}</label>
              }

              @switch (f.type) {
                @case ('textarea') {
                  <textarea class="form-input min-h-[96px]" [id]="f.name" [name]="f.name" [(ngModel)]="model[f.name]"
                    [placeholder]="f.placeholder ?? ''" [class.invalid]="errors()[f.name]"></textarea>
                }
                @case ('select') {
                  <select class="form-input" [id]="f.name" [name]="f.name" [(ngModel)]="model[f.name]" [class.invalid]="errors()[f.name]">
                    <option [ngValue]="null">— Seleccione —</option>
                    @for (o of optionsFor(f); track o.value) {
                      <option [ngValue]="o.value">{{ o.label }}</option>
                    }
                  </select>
                }
                @case ('checkbox') {
                  <label class="flex cursor-pointer items-center gap-2.5 pt-6 text-sm text-slate-700">
                    <input type="checkbox" class="h-4 w-4 rounded border-slate-300 accent-sky-700" [name]="f.name" [(ngModel)]="model[f.name]">
                    {{ f.label }}
                  </label>
                }
                @case ('image') {
                  <div class="flex items-center gap-4">
                    <img [src]="previews()[f.name] || 'img/logo.png'" class="h-20 w-20 rounded-xl border border-slate-200 object-cover" alt="">
                    <div class="flex-1">
                      <input type="file" accept="image/png,image/jpeg,image/webp" [id]="f.name" (change)="onFile(f, $event)"
                        class="block w-full text-xs text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-sky-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-sky-700 hover:file:bg-sky-100">
                      <p class="mt-1 text-[11px] text-slate-400">{{ f.hint ?? 'JPG o PNG, máximo 2 MB. Se convierte a WebP.' }}</p>
                    </div>
                  </div>
                }
                @default {
                  <input class="form-input" [id]="f.name" [name]="f.name" [type]="f.type ?? 'text'" [(ngModel)]="model[f.name]"
                    [placeholder]="f.placeholder ?? ''" [attr.step]="f.step ?? null" [attr.min]="f.min ?? null" [attr.max]="f.max ?? null"
                    [attr.maxlength]="f.maxlength ?? null" [class.invalid]="errors()[f.name]" [attr.autocomplete]="f.type === 'password' ? 'new-password' : null">
                }
              }

              @if (errors()[f.name]; as e) {
                <p class="form-error">{{ e }}</p>
              } @else if (f.hint && f.type !== 'image') {
                <p class="mt-1 text-[11px] text-slate-400">{{ f.hint }}</p>
              }
            </div>
          }
        </div>

        <div class="mt-6 flex justify-end gap-2 border-t border-slate-100 pt-5">
          <a routerLink=".." class="btn btn-secondary">Cancelar</a>
          <button type="submit" class="btn btn-primary" [disabled]="saving()">
            @if (saving()) {
              <span class="material-symbols-outlined animate-spin text-[18px]">progress_activity</span> Guardando...
            } @else {
              <span class="material-symbols-outlined text-[18px]">save</span> Guardar
            }
          </button>
        </div>
      </form>
    }
  `,
})
export class CrudFormComponent {
  private route = inject(ActivatedRoute);
  private router = inject(Router);
  private api = inject(ApiService);
  private toast = inject(ToastService);

  protected cfg: CrudConfig = this.route.snapshot.data['crud'];
  protected id = this.route.snapshot.paramMap.get('id');

  protected loading = signal(true);
  protected saving = signal(false);
  protected errors = signal<Record<string, string>>({});
  protected previews = signal<Record<string, string>>({});
  protected data = signal<Record<string, any>>({});
  protected model: Record<string, any> = {};
  private files: Record<string, File> = {};

  protected visibleFields = computed(() =>
    (this.cfg.fields ?? []).filter((f) => !f.only || (f.only === 'edit' ? !!this.id : !this.id)),
  );

  constructor() {
    this.load();
  }

  private async load(): Promise<void> {
    try {
      const data = await this.api.view(`${this.cfg.module}/form${this.id ? '/' + this.id : ''}`);
      this.data.set(data ?? {});
      const record = (this.cfg.recordKey && data?.[this.cfg.recordKey]) || null;

      for (const f of this.cfg.fields ?? []) {
        if (f.type === 'image') {
          if (record?.[f.previewKey ?? f.name + '_url']) this.previews.update((p) => ({ ...p, [f.name]: record[f.previewKey ?? f.name + '_url'] }));
          continue;
        }
        if (f.type === 'password') {
          this.model[f.name] = '';
          continue;
        }
        let value = record ? record[f.name] : (f.default ?? null);
        if (f.type === 'date' && typeof value === 'string') value = value.substring(0, 10);
        if (f.type === 'checkbox') value = value === true || value === 1 || value === '1' || value === 'Y' || value === 'A';
        if (f.type === 'select' && value !== null && value !== undefined && /^\d+$/.test(String(value))) value = Number(value);
        this.model[f.name] = value ?? (f.type === 'checkbox' ? false : null);
      }
    } catch (err) {
      this.toast.error(errorMessage(err, 'No se pudo cargar el formulario'));
      this.router.navigate(['..'], { relativeTo: this.route });
    } finally {
      this.loading.set(false);
    }
  }

  protected optionsFor(f: FieldDef): { value: any; label: string }[] {
    if (!f.options) return [];
    if (Array.isArray(f.options)) return f.options;
    const src = f.options as OptionSource;
    const list = this.data()[src.from];
    const items: any[] = Array.isArray(list) ? list : list ? Object.values(list) : [];
    return items.map((o) => ({
      value: o[src.value],
      label: typeof src.label === 'function' ? src.label(o) : o[src.label],
    }));
  }

  protected onFile(f: FieldDef, ev: Event): void {
    const file = (ev.target as HTMLInputElement).files?.[0];
    if (!file) return;
    this.files[f.name] = file;
    this.previews.update((p) => ({ ...p, [f.name]: URL.createObjectURL(file) }));
  }

  protected async save(): Promise<void> {
    const missing = this.visibleFields().filter(
      (f) => f.required && f.type !== 'image' && f.type !== 'checkbox' && (this.model[f.name] === null || this.model[f.name] === undefined || this.model[f.name] === ''),
    );
    if (missing.length) {
      this.errors.set(Object.fromEntries(missing.map((f) => [f.name, 'Este campo es obligatorio.'])));
      this.toast.warning('Complete los campos obligatorios.');
      return;
    }

    this.saving.set(true);
    this.errors.set({});
    try {
      const values: Record<string, any> = { ...this.model, ...this.files };
      for (const f of this.visibleFields()) {
        if (f.type === 'password' && !values[f.name]) delete values[f.name];
        if (values[f.name] === null) values[f.name] = '';
      }
      const res = await this.api.post<{ success: boolean; message?: string; errors?: any }>(
        `${this.cfg.module}/store${this.id ? '/' + this.id : ''}`,
        toFormData(values),
      );
      if (res.success === false) throw { error: res };
      this.toast.success(res.message ?? 'Guardado correctamente');
      this.router.navigate([this.id ? '../..' : '..'], { relativeTo: this.route });
    } catch (err: any) {
      const errs = err?.error?.errors as Record<string, string[]> | undefined;
      if (errs) this.errors.set(Object.fromEntries(Object.entries(errs).map(([k, v]) => [k, Array.isArray(v) ? v[0] : String(v)])));
      this.toast.error(errorMessage(err, 'No se pudo guardar'));
    } finally {
      this.saving.set(false);
    }
  }
}

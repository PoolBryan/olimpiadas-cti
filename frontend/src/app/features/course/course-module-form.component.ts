import { Component, OnInit, inject, input, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';

import { ApiService, errorMessage } from '../../core/api.service';
import { ToastService } from '../../shared/toast.service';

interface ModuleRow {
  codcourse_module?: number | null;
  name: string;
  status: 'A' | 'I';
}

/** Edición de todos los módulos de un curso a la vez (POST course_module/store/{codcourse}). */
@Component({
  selector: 'app-course-module-form',
  imports: [FormsModule, RouterLink],
  template: `
    <div class="mb-5 flex items-center gap-3">
      <a routerLink="/course_module" class="btn-icon h-9 w-9 border border-slate-200 bg-white">
        <span class="material-symbols-outlined text-[20px]">arrow_back</span>
      </a>
      <div>
        <h1 class="text-xl font-bold text-slate-800">Módulos del curso</h1>
        <p class="text-xs text-slate-500">Agregue, ordene o quite módulos. Los cambios se guardan juntos.</p>
      </div>
    </div>

    <div class="card max-w-3xl p-5 md:p-6">
      <label class="form-label">Curso <span class="text-red-500">*</span></label>
      <select class="form-input mb-5" [ngModel]="codcourse()" (ngModelChange)="selectCourse($event)">
        <option [ngValue]="null">— Seleccione —</option>
        @for (c of courses(); track c.codcourse) { <option [ngValue]="c.codcourse">{{ c.name }}</option> }
      </select>

      @if (codcourse()) {
        @if (loading()) {
          <div class="flex min-h-[120px] items-center justify-center text-slate-400">
            <span class="material-symbols-outlined animate-spin">progress_activity</span>
          </div>
        } @else {
          <div class="space-y-2">
            @for (m of modules(); track $index; let i = $index; let first = $first; let last = $last) {
              <div class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white p-2">
                <span class="w-7 text-center text-sm font-bold text-sky-700">{{ i + 1 }}</span>
                <input class="form-input flex-1 py-1.5" maxlength="100" placeholder="Nombre del módulo" [(ngModel)]="m.name"
                  [class.invalid]="submitted() && !m.name.trim()">
                <select class="form-input w-28 py-1.5" [(ngModel)]="m.status">
                  <option value="A">Activo</option>
                  <option value="I">Inactivo</option>
                </select>
                <button class="btn-icon" title="Subir" [disabled]="first" (click)="move(i, -1)">
                  <span class="material-symbols-outlined text-[18px]">arrow_upward</span>
                </button>
                <button class="btn-icon" title="Bajar" [disabled]="last" (click)="move(i, 1)">
                  <span class="material-symbols-outlined text-[18px]">arrow_downward</span>
                </button>
                <button class="btn-icon btn-icon-danger" title="Quitar" (click)="remove(i)">
                  <span class="material-symbols-outlined text-[18px]">delete</span>
                </button>
              </div>
            } @empty {
              <p class="rounded-xl bg-slate-50 p-4 text-center text-sm text-slate-400">Este curso aún no tiene módulos.</p>
            }
          </div>

          <button class="btn btn-secondary mt-3" (click)="add()">
            <span class="material-symbols-outlined text-[18px]">add</span> Agregar módulo
          </button>

          <div class="mt-6 flex justify-end gap-2 border-t border-slate-100 pt-4">
            <a routerLink="/course_module" class="btn btn-secondary">Cancelar</a>
            <button class="btn btn-primary" (click)="save()" [disabled]="saving()">
              <span class="material-symbols-outlined text-[18px]" [class.animate-spin]="saving()">{{ saving() ? 'progress_activity' : 'save' }}</span>
              Guardar
            </button>
          </div>
        }
      }
    </div>
  `,
})
export class CourseModuleFormComponent implements OnInit {
  private api = inject(ApiService);
  private toast = inject(ToastService);
  private router = inject(Router);

  /** :id de la ruta = codcourse */
  id = input<string>();

  protected courses = signal<any[]>([]);
  protected codcourse = signal<number | null>(null);
  protected modules = signal<ModuleRow[]>([]);
  protected loading = signal(false);
  protected saving = signal(false);
  protected submitted = signal(false);

  ngOnInit(): void {
    const id = this.id() ? Number(this.id()) : null;
    this.api.view(`course_module/form${id ? '/' + id : ''}`).then((d) => {
      this.courses.set(d['courses'] ?? []);
      if (id) {
        this.codcourse.set(id);
        this.modules.set((d['modules'] ?? []).map((m: any) => ({ codcourse_module: m.codcourse_module, name: m.name, status: m.status ?? 'A' })));
      }
    });
  }

  protected async selectCourse(id: number | null): Promise<void> {
    this.codcourse.set(id);
    this.submitted.set(false);
    this.modules.set([]);
    if (!id) return;
    this.router.navigate(['/course_module/form', id], { replaceUrl: true });
    this.loading.set(true);
    try {
      const res = await this.api.get<any>(`course_module/modules/${id}`);
      this.modules.set((res.data ?? []).map((m: any) => ({ codcourse_module: m.codcourse_module, name: m.name, status: m.status ?? 'A' })));
    } catch (err) {
      this.toast.error(errorMessage(err, 'No se pudieron cargar los módulos'));
    } finally {
      this.loading.set(false);
    }
  }

  protected add(): void {
    this.modules.update((m) => [...m, { name: '', status: 'A' }]);
  }

  protected remove(i: number): void {
    this.modules.update((m) => m.filter((_, idx) => idx !== i));
  }

  protected move(i: number, dir: -1 | 1): void {
    this.modules.update((m) => {
      const copy = [...m];
      [copy[i], copy[i + dir]] = [copy[i + dir], copy[i]];
      return copy;
    });
  }

  protected async save(): Promise<void> {
    this.submitted.set(true);
    if (this.modules().some((m) => !m.name.trim())) {
      this.toast.warning('Todos los módulos deben tener nombre');
      return;
    }
    this.saving.set(true);
    try {
      const modules = this.modules().map((m, i) => ({ codcourse_module: m.codcourse_module ?? null, name: m.name.trim(), order: i + 1, status: m.status }));
      const res = await this.api.post<any>(`course_module/store/${this.codcourse()}`, { modules });
      this.toast.success(res.message ?? 'Módulos guardados');
      this.router.navigate(['/course_module']);
    } catch (err) {
      this.toast.error(errorMessage(err, 'No se pudieron guardar los módulos'));
    } finally {
      this.saving.set(false);
    }
  }
}

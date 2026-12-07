import { Component, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';

import { ApiService, errorMessage } from '../../core/api.service';
import { ToastService } from '../../shared/toast.service';

interface ManualStudent {
  codstudent: number;
  dni: string;
  name: string;
  status: 'present' | 'absent';
}

/** Registro manual de una sesión pasada (solo superadministrador). */
@Component({
  selector: 'app-assistance-manual',
  imports: [FormsModule, RouterLink],
  template: `
    <div class="mb-5 flex items-center gap-3">
      <a routerLink=".." class="btn-icon h-9 w-9 border border-slate-200 bg-white">
        <span class="material-symbols-outlined text-[20px]">arrow_back</span>
      </a>
      <div>
        <h1 class="text-xl font-bold text-slate-800">Asistencia manual</h1>
        <p class="text-xs text-slate-500">Crea una sesión cerrada para una fecha en la que no se tomó asistencia.</p>
      </div>
    </div>

    <div class="card mb-4 grid max-w-4xl grid-cols-1 gap-4 p-5 md:grid-cols-3">
      <div>
        <label class="form-label">Fecha <span class="text-red-500">*</span></label>
        <input type="date" class="form-input" [max]="today" [(ngModel)]="date" (ngModelChange)="loadCourses()">
      </div>
      <div>
        <label class="form-label">Curso <span class="text-red-500">*</span></label>
        <select class="form-input" [(ngModel)]="codcourse" (ngModelChange)="loadStudents()" [disabled]="!date">
          <option [ngValue]="null">{{ date ? '— Seleccione —' : 'Elija la fecha primero' }}</option>
          @for (c of courses(); track c.codcourse) { <option [ngValue]="c.codcourse">{{ c.code }} — {{ c.name }}</option> }
        </select>
        @if (date && !courses().length) { <p class="form-error">Todos los cursos ya tienen sesión ese día.</p> }
      </div>
      <div>
        <label class="form-label">Hora de entrada <span class="text-red-500">*</span></label>
        <input type="time" class="form-input" [(ngModel)]="timeEntry">
      </div>
    </div>

    @if (codcourse) {
      <div class="card max-w-4xl overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 p-4">
          <p class="text-sm text-slate-600"><b>{{ presentCount() }}</b> presentes de <b>{{ students().length }}</b></p>
          <div class="flex gap-2">
            <button class="btn btn-secondary px-3 py-1.5 text-xs" (click)="setAll('present')">Todos presentes</button>
            <button class="btn btn-secondary px-3 py-1.5 text-xs" (click)="setAll('absent')">Todos ausentes</button>
          </div>
        </div>
        @if (loading()) {
          <div class="flex min-h-[160px] items-center justify-center text-slate-400"><span class="material-symbols-outlined animate-spin">progress_activity</span></div>
        } @else {
          <ul class="divide-y divide-slate-100">
            @for (s of students(); track s.codstudent; let i = $index) {
              <li class="flex items-center gap-3 px-4 py-2.5">
                <span class="w-6 text-xs text-slate-400">{{ i + 1 }}</span>
                <span class="flex-1 text-sm font-medium text-slate-700">{{ s.name }}</span>
                <span class="hidden font-mono text-xs text-slate-400 sm:inline">{{ s.dni }}</span>
                <button class="badge cursor-pointer" (click)="toggle(s)"
                  [class.bg-emerald-50]="s.status === 'present'" [class.text-emerald-700]="s.status === 'present'"
                  [class.bg-red-50]="s.status === 'absent'" [class.text-red-700]="s.status === 'absent'">
                  {{ s.status === 'present' ? 'Presente' : 'Ausente' }}
                </button>
              </li>
            } @empty {
              <li class="p-6 text-center text-sm text-slate-400">No hay matriculados en este curso.</li>
            }
          </ul>
        }
        <div class="flex justify-end gap-2 border-t border-slate-100 p-4">
          <a routerLink=".." class="btn btn-secondary">Cancelar</a>
          <button class="btn btn-primary" (click)="save()" [disabled]="saving() || !students().length">
            <span class="material-symbols-outlined text-[18px]" [class.animate-spin]="saving()">{{ saving() ? 'progress_activity' : 'save' }}</span>
            Guardar sesión
          </button>
        </div>
      </div>
    }
  `,
})
export class AssistanceManualComponent {
  private api = inject(ApiService);
  private toast = inject(ToastService);
  private router = inject(Router);

  protected today = new Date().toISOString().slice(0, 10);
  protected courses = signal<any[]>([]);
  protected students = signal<ManualStudent[]>([]);
  protected loading = signal(false);
  protected saving = signal(false);
  protected presentCount = computed(() => this.students().filter((s) => s.status === 'present').length);

  protected date: string | null = null;
  protected codcourse: number | null = null;
  protected timeEntry = '08:00';

  protected async loadCourses(): Promise<void> {
    this.codcourse = null;
    this.students.set([]);
    this.courses.set([]);
    if (!this.date) return;
    try {
      const res = await this.api.get<any>('assistance/manual/available-courses', { date: this.date });
      this.courses.set(res.data ?? []);
    } catch (err) {
      this.toast.error(errorMessage(err));
    }
  }

  protected async loadStudents(): Promise<void> {
    this.students.set([]);
    if (!this.codcourse) return;
    this.loading.set(true);
    try {
      const res = await this.api.get<any>('assistance/manual/students', { codcourse: this.codcourse });
      this.students.set((res.data ?? []).map((s: any) => ({ ...s, status: 'present' })));
    } catch (err) {
      this.toast.error(errorMessage(err));
    } finally {
      this.loading.set(false);
    }
  }

  protected toggle(s: ManualStudent): void {
    s.status = s.status === 'present' ? 'absent' : 'present';
    this.students.update((l) => [...l]);
  }

  protected setAll(status: ManualStudent['status']): void {
    this.students.update((l) => l.map((s) => ({ ...s, status })));
  }

  protected async save(): Promise<void> {
    if (!this.date || !this.codcourse || !this.timeEntry) {
      this.toast.warning('Complete fecha, curso y hora');
      return;
    }
    const attendance = Object.fromEntries(this.students().map((s) => [s.codstudent, s.status]));
    this.saving.set(true);
    try {
      const res = await this.api.post<any>('assistance/manual/store', {
        codcourse: this.codcourse,
        date: this.date,
        time_entry: this.timeEntry.slice(0, 5),
        attendance,
      });
      this.toast.success(res.message ?? 'Sesión creada');
      this.router.navigate(['/assistance']);
    } catch (err) {
      this.toast.error(errorMessage(err));
    } finally {
      this.saving.set(false);
    }
  }
}

import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';

import { ApiService, errorMessage } from '../../core/api.service';
import { PageHeaderComponent } from '../../shared/page-header.component';
import { ToastService } from '../../shared/toast.service';

interface NoteRow {
  n: number;
  codenrollment: number;
  dni: string;
  name: string;
  scores: Record<string, { codnote: number | null; score: number | string | null }>;
}

/** Registro de notas por curso (0–20) en una grilla estudiante × módulo. */
@Component({
  selector: 'app-note-take',
  imports: [FormsModule, PageHeaderComponent],
  template: `
    <app-page-header title="Registro de notas" subtitle="Seleccione uno de sus cursos y registre las notas por módulo (0 a 20).">
      <select class="form-input w-72 py-2 text-xs" [ngModel]="codcourse()" (ngModelChange)="load($event)">
        <option [ngValue]="null">— Seleccione un curso —</option>
        @for (c of courses(); track c.codcourse) { <option [ngValue]="c.codcourse">{{ c.name }}</option> }
      </select>
    </app-page-header>

    @if (!codcourse()) {
      <div class="card flex min-h-[220px] flex-col items-center justify-center gap-2 text-sm text-slate-400">
        <span class="material-symbols-outlined text-4xl">grading</span>
        {{ courses().length ? 'Seleccione un curso.' : 'No tiene cursos asignados.' }}
      </div>
    } @else if (loading()) {
      <div class="card flex min-h-[220px] items-center justify-center text-slate-400">
        <span class="material-symbols-outlined animate-spin">progress_activity</span>
      </div>
    } @else if (!modules().length) {
      <div class="card p-6 text-center text-sm text-slate-500">Este curso no tiene módulos activos. Regístrelos en <b>Módulos de curso</b>.</div>
    } @else {
      <div class="card overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead>
              <tr>
                <th class="table-th w-10">#</th>
                <th class="table-th min-w-[220px]">Estudiante</th>
                @for (m of modules(); track m.codcourse_module) {
                  <th class="table-th w-24 text-center" [title]="m.name">{{ m.name }}</th>
                }
                <th class="table-th w-20 text-center">Prom.</th>
              </tr>
            </thead>
            <tbody>
              @for (r of rows(); track r.codenrollment) {
                <tr class="border-t border-slate-100">
                  <td class="table-td text-slate-400">{{ r.n }}</td>
                  <td class="table-td">
                    <p class="font-medium text-slate-700">{{ r.name }}</p>
                    <p class="font-mono text-xs text-slate-400">{{ r.dni }}</p>
                  </td>
                  @for (m of modules(); track m.codcourse_module) {
                    <td class="table-td text-center">
                      <input type="number" min="0" max="20" step="0.5" class="form-input w-20 py-1.5 text-center"
                        [class.invalid]="invalid(r.scores[m.codcourse_module].score)"
                        [(ngModel)]="r.scores[m.codcourse_module].score" (ngModelChange)="dirty.set(true)">
                    </td>
                  }
                  <td class="table-td text-center font-bold" [class.text-red-600]="avg(r) !== null && avg(r)! < 11" [class.text-sky-700]="avg(r) !== null && avg(r)! >= 11">
                    {{ avg(r) ?? '-' }}
                  </td>
                </tr>
              } @empty {
                <tr><td class="table-td py-8 text-center text-slate-400" [attr.colspan]="modules().length + 3">No hay matriculados.</td></tr>
              }
            </tbody>
          </table>
        </div>
        <div class="flex items-center justify-between gap-3 border-t border-slate-100 p-4">
          <p class="text-xs text-slate-500">{{ dirty() ? 'Hay cambios sin guardar.' : 'Sin cambios.' }}</p>
          <button class="btn btn-primary" (click)="save()" [disabled]="saving() || !rows().length">
            <span class="material-symbols-outlined text-[18px]" [class.animate-spin]="saving()">{{ saving() ? 'progress_activity' : 'save' }}</span>
            Guardar notas
          </button>
        </div>
      </div>
    }
  `,
})
export class NoteTakeComponent implements OnInit {
  private api = inject(ApiService);
  private toast = inject(ToastService);

  protected courses = signal<any[]>([]);
  protected codcourse = signal<number | null>(null);
  protected modules = signal<any[]>([]);
  protected rows = signal<NoteRow[]>([]);
  protected loading = signal(false);
  protected saving = signal(false);
  protected dirty = signal(false);
  private hasRows = computed(() => this.rows().length > 0);

  ngOnInit(): void {
    this.api.view('note/take').then((d) => this.courses.set(d['courses'] ?? []));
  }

  protected async load(codcourse: number | null): Promise<void> {
    if (this.dirty() && this.hasRows() && !(await this.toast.confirm('Hay notas sin guardar. ¿Cambiar de curso de todas formas?'))) return;
    this.codcourse.set(codcourse);
    this.dirty.set(false);
    this.rows.set([]);
    this.modules.set([]);
    if (!codcourse) return;
    this.loading.set(true);
    try {
      const d = await this.api.view('note/take', { codcourse });
      this.modules.set(d['modules'] ?? []);
      this.rows.set(d['rows'] ?? []);
    } catch (err) {
      this.toast.error(errorMessage(err));
    } finally {
      this.loading.set(false);
    }
  }

  protected invalid(v: unknown): boolean {
    if (v === null || v === undefined || v === '') return false;
    const n = Number(v);
    return isNaN(n) || n < 0 || n > 20;
  }

  protected avg(r: NoteRow): number | null {
    const values = this.modules()
      .map((m) => r.scores[m.codcourse_module]?.score)
      .filter((v) => v !== null && v !== undefined && v !== '')
      .map(Number);
    if (!values.length) return null;
    return Math.round((values.reduce((a, b) => a + b, 0) / values.length) * 100) / 100;
  }

  protected async save(): Promise<void> {
    const notes = this.rows().flatMap((r) =>
      this.modules().map((m) => ({
        codenrollment: r.codenrollment,
        codcourse_module: m.codcourse_module,
        score: r.scores[m.codcourse_module]?.score === '' ? null : (r.scores[m.codcourse_module]?.score ?? null),
      })),
    );
    if (notes.some((n) => this.invalid(n.score))) {
      this.toast.warning('Las notas deben estar entre 0 y 20');
      return;
    }
    this.saving.set(true);
    try {
      const res = await this.api.post<any>('note/store', { codcourse: this.codcourse(), notes });
      this.toast.success(res.message ?? 'Notas guardadas');
      this.dirty.set(false);
    } catch (err) {
      this.toast.error(errorMessage(err, 'No se pudieron guardar las notas'));
    } finally {
      this.saving.set(false);
    }
  }
}

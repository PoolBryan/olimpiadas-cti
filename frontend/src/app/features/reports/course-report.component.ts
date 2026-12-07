import { Component, OnInit, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';

import { ApiService, errorMessage } from '../../core/api.service';
import { AuthService } from '../../core/auth.service';
import { PageHeaderComponent } from '../../shared/page-header.component';
import { ToastService } from '../../shared/toast.service';
import { personName } from '../crud-modules';

const REQUIRED = ['informe_num', 'informe_ini', 'fecha_informe', 'al_nombre', 'al_cargo', 'de_nombre', 'de_cargo', 'codcourse', 'fecha_inicio', 'fecha_fin', 'aula'] as const;

/** Informe del curso en PDF (notas + asistencia + evidencias), como course_report/list.blade. */
@Component({
  selector: 'app-course-report',
  imports: [FormsModule, PageHeaderComponent],
  template: `
    <app-page-header title="Generar informe" subtitle="Informe de notas y asistencia del curso en PDF." />

    <form class="max-w-5xl space-y-4" (ngSubmit)="generate()" novalidate>
      <div class="card p-5">
        <h2 class="mb-4 text-sm font-bold text-slate-700">Datos del informe</h2>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
          <div>
            <label class="form-label">N° de informe <span class="text-red-500">*</span></label>
            <input class="form-input" name="informe_num" maxlength="30" placeholder="002-2026" [(ngModel)]="f.informe_num" [class.invalid]="err('informe_num')">
          </div>
          <div>
            <label class="form-label">Iniciales <span class="text-red-500">*</span></label>
            <input class="form-input" name="informe_ini" maxlength="10" placeholder="LJHR" [(ngModel)]="f.informe_ini" [class.invalid]="err('informe_ini')">
          </div>
          <div>
            <label class="form-label">Fecha del informe <span class="text-red-500">*</span></label>
            <input type="date" class="form-input" name="fecha_informe" [(ngModel)]="f.fecha_informe" [class.invalid]="err('fecha_informe')">
          </div>
          <div class="md:col-span-3">
            <label class="form-label">Lema del año</label>
            <input class="form-input" name="anio_lema" maxlength="200" [(ngModel)]="f.anio_lema">
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div class="card p-5">
          <h2 class="mb-4 text-sm font-bold text-slate-700">Dirigido a</h2>
          <label class="form-label">Nombre <span class="text-red-500">*</span></label>
          <input class="form-input mb-3" name="al_nombre" maxlength="200" [(ngModel)]="f.al_nombre" [class.invalid]="err('al_nombre')">
          <label class="form-label">Cargo <span class="text-red-500">*</span></label>
          <input class="form-input" name="al_cargo" maxlength="200" [(ngModel)]="f.al_cargo" [class.invalid]="err('al_cargo')">
        </div>
        <div class="card p-5">
          <h2 class="mb-4 text-sm font-bold text-slate-700">Remitente</h2>
          <label class="form-label">Nombre <span class="text-red-500">*</span></label>
          <input class="form-input mb-3" name="de_nombre" maxlength="200" placeholder="Nombre completo" [(ngModel)]="f.de_nombre" [class.invalid]="err('de_nombre')">
          <label class="form-label">Cargo <span class="text-red-500">*</span></label>
          <input class="form-input" name="de_cargo" maxlength="200" [(ngModel)]="f.de_cargo" [class.invalid]="err('de_cargo')">
        </div>
      </div>

      <div class="card p-5">
        <h2 class="mb-4 text-sm font-bold text-slate-700">Curso</h2>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
          <div class="md:col-span-3">
            <label class="form-label">Curso <span class="text-red-500">*</span></label>
            <select class="form-input" name="codcourse" [(ngModel)]="f.codcourse" [class.invalid]="err('codcourse')">
              <option [ngValue]="null">Seleccione un curso...</option>
              @for (c of courses(); track c.codcourse) { <option [ngValue]="c.codcourse">{{ c.code }} — {{ c.name }}</option> }
            </select>
          </div>
          <div>
            <label class="form-label">Fecha de inicio <span class="text-red-500">*</span></label>
            <input type="date" class="form-input" name="fecha_inicio" [(ngModel)]="f.fecha_inicio" [class.invalid]="err('fecha_inicio')">
          </div>
          <div>
            <label class="form-label">Fecha de fin <span class="text-red-500">*</span></label>
            <input type="date" class="form-input" name="fecha_fin" [(ngModel)]="f.fecha_fin" [class.invalid]="err('fecha_fin')">
          </div>
          <div>
            <label class="form-label">Horario</label>
            <input class="form-input" name="horario" maxlength="100" placeholder="9H A 11H – MAR, JUE Y SAB" [(ngModel)]="f.horario">
          </div>
          <div class="md:col-span-3">
            <label class="form-label">Aula <span class="text-red-500">*</span></label>
            <input class="form-input" name="aula" maxlength="100" [(ngModel)]="f.aula" [class.invalid]="err('aula')">
          </div>
        </div>
      </div>

      <div class="card p-5">
        <h2 class="mb-1 text-sm font-bold text-slate-700">Evidencias</h2>
        <p class="mb-4 text-xs text-slate-500">Hasta 6 fotos PNG/JPG de 5 MB como máximo.</p>
        <div class="grid grid-cols-3 gap-3 md:grid-cols-6">
          @for (slot of slots; track slot; let i = $index) {
            <label class="relative flex aspect-square cursor-pointer items-center justify-center overflow-hidden rounded-xl border-2 border-dashed border-slate-200 bg-slate-50 hover:border-sky-400">
              @if (previews()[i]) {
                <img [src]="previews()[i]" class="h-full w-full object-cover" alt="">
                <button type="button" class="absolute right-1 top-1 rounded-full bg-white/90 p-0.5 shadow" (click)="clear(i, $event)">
                  <span class="material-symbols-outlined text-[16px] text-red-600">close</span>
                </button>
              } @else {
                <span class="text-center text-[11px] text-slate-400"><span class="material-symbols-outlined block">add_photo_alternate</span>Foto {{ i + 1 }}</span>
              }
              <input type="file" class="hidden" accept="image/png,image/jpeg" (change)="pick(i, $event)">
            </label>
          }
        </div>
      </div>

      <div class="flex justify-end">
        <button class="btn btn-primary" type="submit" [disabled]="busy()">
          <span class="material-symbols-outlined text-[18px]" [class.animate-spin]="busy()">{{ busy() ? 'progress_activity' : 'picture_as_pdf' }}</span>
          Generar informe PDF
        </button>
      </div>
    </form>
  `,
})
export class CourseReportComponent implements OnInit {
  private api = inject(ApiService);
  private auth = inject(AuthService);
  private toast = inject(ToastService);

  protected slots = [0, 1, 2, 3, 4, 5];
  protected courses = signal<any[]>([]);
  protected files: (File | null)[] = Array(6).fill(null);
  protected previews = signal<(string | null)[]>(Array(6).fill(null));
  protected busy = signal(false);
  protected submitted = signal(false);

  protected f = {
    informe_num: '',
    informe_ini: '',
    fecha_informe: new Date().toISOString().slice(0, 10),
    asunto: 'INFORME DE NOTAS',
    anio_lema: '"Año de la Esperanza y el Fortalecimiento de la Democracia"',
    al_nombre: 'Ing. Dr. John Antony Ruiz Cueva',
    al_cargo: 'Coordinador del CTI',
    de_nombre: '',
    de_cargo: 'Docente responsable',
    codcourse: null as number | null,
    fecha_inicio: '',
    fecha_fin: '',
    horario: '',
    aula: 'Laboratorio N° 02 del CTI',
  };

  ngOnInit(): void {
    const person = (this.auth.user() as any)?.person;
    if (person) this.f.de_nombre = personName(person);
    this.api.view('course_report/list').then((d) => this.courses.set(d['courses'] ?? []));
  }

  protected err(key: string): boolean {
    return this.submitted() && !(this.f as Record<string, unknown>)[key];
  }

  protected pick(i: number, ev: Event): void {
    const file = (ev.target as HTMLInputElement).files?.[0] ?? null;
    if (!file) return;
    if (file.size > 5 * 1024 * 1024) {
      this.toast.warning('La imagen supera los 5 MB');
      return;
    }
    this.files[i] = file;
    const url = URL.createObjectURL(file);
    this.previews.update((p) => p.map((v, idx) => (idx === i ? url : v)));
  }

  protected clear(i: number, ev: Event): void {
    ev.preventDefault();
    ev.stopPropagation();
    this.files[i] = null;
    this.previews.update((p) => p.map((v, idx) => (idx === i ? null : v)));
  }

  protected async generate(): Promise<void> {
    this.submitted.set(true);
    if (REQUIRED.some((k) => !this.f[k])) {
      this.toast.warning('Complete los campos obligatorios');
      return;
    }
    if (this.f.fecha_fin < this.f.fecha_inicio) {
      this.toast.warning('La fecha de fin no puede ser anterior a la de inicio');
      return;
    }
    const fd = new FormData();
    Object.entries(this.f).forEach(([k, v]) => v !== null && v !== undefined && fd.append(k, String(v)));
    this.files.filter(Boolean).forEach((file) => fd.append('evidencias[]', file!));

    this.busy.set(true);
    try {
      await this.api.download('course_report/export/pdf', undefined, 'POST', fd);
    } catch (err) {
      this.toast.error(errorMessage(err, 'No se pudo generar el informe'));
    } finally {
      this.busy.set(false);
    }
  }
}

import { Component, OnInit, inject, signal, viewChild } from '@angular/core';
import { FormsModule } from '@angular/forms';

import { ApiService, errorMessage } from '../../core/api.service';
import { CrudListComponent } from '../../shared/crud/crud-list.component';
import { CrudConfig } from '../../shared/crud/crud.types';
import { ToastService } from '../../shared/toast.service';
import { personName } from '../crud-modules';

export const SCHOLARSHIP_BADGE = (type: string) =>
  ({
    BC: { label: 'Beca completa', cls: 'bg-emerald-50 text-emerald-700' },
    BM: { label: 'Media beca', cls: 'bg-amber-50 text-amber-700' },
  })[type] ?? { label: 'Sin beca', cls: 'bg-slate-100 text-slate-500' };

export const RESULT_LIST_TEMPLATE = `
    <app-crud-list [config]="config" [params]="filters">
      <div headerActions class="flex gap-2">
        @if (!scholarshipMode) {
        <button class="btn btn-secondary" (click)="export('excel')" [disabled]="exporting()">
          <span class="material-symbols-outlined text-[18px] text-emerald-600">table_view</span> Excel
        </button>
        }
        <button class="btn btn-secondary" (click)="export('pdf')" [disabled]="exporting()">
          <span class="material-symbols-outlined text-[18px] text-red-600">picture_as_pdf</span> PDF
        </button>
      </div>

      <div filters class="grid w-full grid-cols-2 gap-2 sm:w-auto sm:grid-cols-4">
        <select class="form-input py-2 text-xs" [(ngModel)]="olympic" (ngModelChange)="onOlympic()">
          <option [ngValue]="null">Todas las olimpiadas</option>
          @for (o of olympics(); track o.codolympic) { <option [ngValue]="o.codolympic">{{ o.period?.name ? o.period.name + ' - ' : '' }}{{ o.name }}</option> }
        </select>
        <select class="form-input py-2 text-xs" [(ngModel)]="school" (ngModelChange)="apply()">
          <option [ngValue]="null">Todos los colegios</option>
          @for (s of schools(); track s.codschool) { <option [ngValue]="s.codschool">{{ s.name }}</option> }
        </select>
        <select class="form-input py-2 text-xs" [(ngModel)]="grade" (ngModelChange)="apply()">
          <option [ngValue]="null">Todos los grados</option>
          @for (g of grades(); track g.codgrade) { <option [ngValue]="g.codgrade">{{ g.name_large }} {{ g.level?.name_large ?? '' }}</option> }
        </select>
        <select class="form-input py-2 text-xs" [(ngModel)]="section" (ngModelChange)="apply()">
          <option [ngValue]="null">Todas las secciones</option>
          @for (s of sections(); track s.codsection) { <option [ngValue]="s.codsection">{{ s.name_large }}</option> }
        </select>
        @if (scholarshipMode) {
          <select class="form-input py-2 text-xs" [(ngModel)]="scholarship" (ngModelChange)="apply()">
            <option [ngValue]="null">BC y BM</option>
            <option ngValue="BC">Beca completa</option>
            <option ngValue="BM">Media beca</option>
          </select>
        }
      </div>
    </app-crud-list>
`;

export const RESULT_CONFIG: CrudConfig = {
  module: 'result',
  title: 'Resultados',
  singular: 'resultado',
  idKey: 'codresult',
  createLabel: 'Registrar resultados',
  searchPlaceholder: 'Buscar por DNI o nombre...',
  perPage: 15,
  columns: [
    { label: 'Pos.', key: 'position', class: 'font-bold text-sky-700' },
    { label: 'Estudiante', value: (r) => personName(r.student?.person), class: 'font-semibold' },
    { label: 'DNI', key: 'student.person.identify_number' },
    { label: 'Colegio', key: 'olympic_school.school.name' },
    { label: 'Grado', value: (r) => `${r.grade?.name_large ?? '-'} ${r.grade?.level?.name_large ?? ''}`.trim(), hideMobile: true },
    { label: 'Sección', key: 'section.name_large', hideMobile: true },
    { label: 'Puntaje', value: (r) => Number(r.score).toFixed(2), class: 'font-semibold' },
    { label: 'Beca', type: 'badge', badge: (r) => SCHOLARSHIP_BADGE(r.type_scholarship) },
  ],
};

@Component({
  selector: 'app-result-list',
  imports: [FormsModule, CrudListComponent],
  template: RESULT_LIST_TEMPLATE,
})
export class ResultListComponent implements OnInit {
  private api = inject(ApiService);
  private toast = inject(ToastService);
  private list = viewChild(CrudListComponent);

  protected config = RESULT_CONFIG;
  protected scholarshipMode = false;
  protected scholarship: string | null = null;
  protected olympics = signal<any[]>([]);
  protected schools = signal<any[]>([]);
  protected grades = signal<any[]>([]);
  protected sections = signal<any[]>([]);
  protected exporting = signal(false);

  protected olympic: number | null = null;
  protected school: number | null = null;
  protected grade: number | null = null;
  protected section: number | null = null;

  protected filters = () => ({ olympic: this.olympic, school: this.school, grade: this.grade, section: this.section, scholarship: this.scholarshipMode ? this.scholarship : null });

  ngOnInit(): void {
    this.api.view(`${this.config.module}/list`).then((d) => {
      this.olympics.set(d['olympics'] ?? []);
      this.grades.set(d['grades'] ?? []);
      this.sections.set(d['sections'] ?? []);
      if (d['defaultOlympic']?.codolympic) {
        this.olympic = d['defaultOlympic'].codolympic;
        this.onOlympic();
      }
    });
  }

  protected async onOlympic(): Promise<void> {
    this.school = null;
    this.schools.set([]);
    if (this.olympic) {
      try {
        const res = await this.api.get<any>(`olympic_school/by-olympic/${this.olympic}`);
        this.schools.set((res.data ?? []).map((os: any) => ({ codschool: os.codschool, name: os.school?.name })));
      } catch {
        /* sin colegios */
      }
    }
    this.apply();
  }

  protected apply(): void {
    this.list()?.reload();
  }

  protected async export(type: 'excel' | 'pdf'): Promise<void> {
    this.exporting.set(true);
    try {
      await this.api.download(`${this.config.module}/export/${type}`, this.filters());
    } catch (err) {
      this.toast.error(errorMessage(err, 'No se pudo exportar'));
    } finally {
      this.exporting.set(false);
    }
  }
}

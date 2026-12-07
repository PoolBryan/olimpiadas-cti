import { Component } from '@angular/core';
import { FormsModule } from '@angular/forms';

import { CrudListComponent } from '../../shared/crud/crud-list.component';
import { CrudConfig } from '../../shared/crud/crud.types';
import { personName } from '../crud-modules';
import { CourseReportBase } from './report-base';

const CONFIG: CrudConfig = {
  module: 'note_report',
  title: 'Notas General',
  singular: 'nota',
  idKey: 'codnote',
  readonly: true,
  searchPlaceholder: 'Buscar estudiante o DNI...',
  perPage: 20,
  columns: [
    { label: 'Estudiante', value: (r) => personName(r.enrollment?.student?.person), class: 'font-semibold' },
    { label: 'DNI', key: 'enrollment.student.person.identify_number', hideMobile: true },
    { label: 'Curso', key: 'module.course.name' },
    { label: 'Módulo', key: 'module.name' },
    {
      label: 'Nota',
      type: 'badge',
      badge: (r) =>
        r.score === null || r.score === undefined
          ? { label: '-', cls: 'bg-slate-100 text-slate-500' }
          : { label: String(Number(r.score)), cls: Number(r.score) >= 11 ? 'bg-sky-50 text-sky-700' : 'bg-red-50 text-red-700' },
    },
  ],
};

@Component({
  selector: 'app-note-report',
  imports: [FormsModule, CrudListComponent],
  template: `
    <app-crud-list [config]="config" [params]="filters">
      <div headerActions class="flex gap-2">
        <button class="btn btn-secondary" (click)="export('pdf')" [disabled]="exporting()">
          <span class="material-symbols-outlined text-[18px] text-red-600">picture_as_pdf</span> PDF
        </button>
        <button class="btn btn-secondary" (click)="export('excel')" [disabled]="exporting()">
          <span class="material-symbols-outlined text-[18px] text-emerald-600">table_view</span> Excel
        </button>
      </div>
      <div filters class="w-full sm:w-64">
        <select class="form-input py-2 text-xs" [(ngModel)]="codcourse" (ngModelChange)="apply()">
          <option [ngValue]="null">Todos los cursos</option>
          @for (c of courses(); track c.codcourse) { <option [ngValue]="c.codcourse">{{ c.name }}</option> }
        </select>
      </div>
    </app-crud-list>
  `,
})
export class NoteReportComponent extends CourseReportBase {
  protected config = CONFIG;
}

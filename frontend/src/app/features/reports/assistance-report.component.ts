import { Component } from '@angular/core';
import { FormsModule } from '@angular/forms';

import { CrudListComponent } from '../../shared/crud/crud-list.component';
import { CrudConfig } from '../../shared/crud/crud.types';
import { ASSISTANCE_STATUS } from '../assistance/assistance-list.component';
import { personName } from '../crud-modules';
import { CourseReportBase } from './report-base';

const time = (v: string | null) => (v ? new Date(v).toLocaleTimeString('es-PE', { hour: '2-digit', minute: '2-digit' }) : '-');

const CONFIG: CrudConfig = {
  module: 'assistance_report',
  title: 'Asistencia General',
  singular: 'asistencia',
  idKey: 'codassistance',
  readonly: true,
  searchPlaceholder: 'Buscar estudiante o DNI...',
  perPage: 20,
  columns: [
    { label: 'Estudiante', value: (r) => personName(r.student?.person), class: 'font-semibold' },
    { label: 'DNI', key: 'student.person.identify_number', hideMobile: true },
    { label: 'Curso', key: 'assistance_session.course.name' },
    { label: 'Fecha', key: 'assistance_session.date', type: 'date' },
    { label: 'Entrada', value: (r) => time(r.time_entry), hideMobile: true },
    { label: 'Salida', value: (r) => time(r.time_exit), hideMobile: true },
    { label: 'Estado', type: 'badge', badge: (r) => ASSISTANCE_STATUS[r.status] ?? null },
    { label: 'Observación', key: 'observation', hideMobile: true },
  ],
};

@Component({
  selector: 'app-assistance-report',
  imports: [FormsModule, CrudListComponent],
  template: `
    <app-crud-list [config]="config" [params]="filters">
      <div headerActions class="flex flex-wrap items-center gap-2">
        <input class="form-input w-40 py-2 text-xs" placeholder="Horario (para el PDF)" [(ngModel)]="horario">
        <button class="btn btn-secondary" (click)="export('pdf', { horario })" [disabled]="exporting()">
          <span class="material-symbols-outlined text-[18px] text-red-600">picture_as_pdf</span> PDF
        </button>
        <button class="btn btn-secondary" (click)="export('excel')" [disabled]="exporting()">
          <span class="material-symbols-outlined text-[18px] text-emerald-600">table_view</span> Excel
        </button>
      </div>

      <div filters class="grid w-full grid-cols-2 gap-2 sm:w-auto sm:grid-cols-4">
        <select class="form-input py-2 text-xs" [(ngModel)]="codcourse" (ngModelChange)="apply()">
          <option [ngValue]="null">Todos los cursos</option>
          @for (c of courses(); track c.codcourse) { <option [ngValue]="c.codcourse">{{ c.name }}</option> }
        </select>
        <input type="date" class="form-input py-2 text-xs" title="Desde" [(ngModel)]="dateFrom" (ngModelChange)="apply()">
        <input type="date" class="form-input py-2 text-xs" title="Hasta" [(ngModel)]="dateTo" (ngModelChange)="apply()">
        <select class="form-input py-2 text-xs" [(ngModel)]="status" (ngModelChange)="apply()">
          <option [ngValue]="null">Todos los estados</option>
          <option value="present">Presente</option>
          <option value="late">Tardanza</option>
          <option value="absent">Falta</option>
          <option value="justify">Justificada</option>
        </select>
      </div>
    </app-crud-list>
  `,
})
export class AssistanceReportComponent extends CourseReportBase {
  protected config = CONFIG;
  protected dateFrom: string | null = null;
  protected dateTo: string | null = null;
  protected status: string | null = null;
  protected horario = '';

  protected override filters = () => ({ codcourse: this.codcourse, date_from: this.dateFrom, date_to: this.dateTo, status: this.status });
}

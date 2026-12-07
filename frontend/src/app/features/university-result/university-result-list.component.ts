import { Component, OnInit, inject, signal, viewChild } from '@angular/core';
import { FormsModule } from '@angular/forms';

import { ApiService, errorMessage } from '../../core/api.service';
import { CrudListComponent } from '../../shared/crud/crud-list.component';
import { CrudConfig } from '../../shared/crud/crud.types';
import { ToastService } from '../../shared/toast.service';
import { personName } from '../crud-modules';
import { SCHOLARSHIP_BADGE } from '../result/result-list.component';

const CONFIG: CrudConfig = {
  module: 'university_result',
  title: 'Resultados Universitarios',
  singular: 'resultado universitario',
  idKey: 'coduniversity_result',
  createLabel: 'Registrar resultados',
  editable: false,
  searchPlaceholder: 'Buscar por DNI o nombre...',
  perPage: 15,
  columns: [
    { label: 'Pos.', key: 'position', class: 'font-bold text-sky-700' },
    { label: 'Documento', key: 'person.identify_number' },
    { label: 'Nombre completo', value: (r) => personName(r.person), class: 'font-semibold' },
    { label: 'Carrera', key: 'career.name_large', hideMobile: true },
    { label: 'Ciclo', key: 'cycle.name_large', hideMobile: true },
    { label: 'Puntaje', value: (r) => Number(r.score).toFixed(2), class: 'font-semibold' },
    { label: 'Beca', type: 'badge', badge: (r) => SCHOLARSHIP_BADGE(r.type_scholarship) },
  ],
  rowActions: [
    {
      icon: 'mail',
      title: 'Enviar correo de beca',
      ability: 'editar',
      visible: (r) => r.type_scholarship === 'BC' || r.type_scholarship === 'BM',
      run: async (row, ctx) => {
        const ok = await ctx.toast.confirm({
          title: 'Enviar correo',
          message: `¿Enviar el correo de felicitación a ${personName(row.person)}${row.person?.email ? ' (' + row.person.email + ')' : ''}?`,
          confirmText: 'Enviar',
        });
        if (!ok) return;
        try {
          const res = await ctx.api.post<any>(`university_result/send-email/${row.coduniversity_result}`);
          ctx.toast.success(res.message ?? 'Correo enviado');
        } catch (err) {
          ctx.toast.error(errorMessage(err, 'No se pudo enviar el correo'));
        }
      },
    },
  ],
};

@Component({
  selector: 'app-university-result-list',
  imports: [FormsModule, CrudListComponent],
  template: `
    <app-crud-list [config]="config" [params]="filters">
      <div headerActions class="flex flex-wrap gap-2">
        <button class="btn btn-secondary" (click)="export('pdf')" [disabled]="exporting()">
          <span class="material-symbols-outlined text-[18px] text-red-600">picture_as_pdf</span> PDF
        </button>
        <button class="btn btn-secondary" (click)="export('excel')" [disabled]="exporting()">
          <span class="material-symbols-outlined text-[18px] text-emerald-600">table_view</span> Excel
        </button>
        <button class="btn btn-secondary" (click)="export('scholarships-excel')" [disabled]="exporting()">
          <span class="material-symbols-outlined text-[18px] text-amber-600">workspace_premium</span> Becados
        </button>
      </div>

      <div filters class="grid w-full grid-cols-1 gap-2 sm:w-auto sm:grid-cols-3">
        <select class="form-input py-2 text-xs" [(ngModel)]="olympic" (ngModelChange)="apply()">
          <option [ngValue]="null">Todas las olimpiadas</option>
          @for (o of olympics(); track o.codolympic) { <option [ngValue]="o.codolympic">{{ o.name }}</option> }
        </select>
        <select class="form-input py-2 text-xs" [(ngModel)]="career" (ngModelChange)="apply()">
          <option [ngValue]="null">Todas las carreras</option>
          @for (c of careers(); track c.codcareer) { <option [ngValue]="c.codcareer">{{ c.name_large }}</option> }
        </select>
        <select class="form-input py-2 text-xs" [(ngModel)]="cycle" (ngModelChange)="apply()">
          <option [ngValue]="null">Todos los ciclos</option>
          @for (c of cycles(); track c.codcycle) { <option [ngValue]="c.codcycle">{{ c.name_large }}</option> }
        </select>
      </div>
    </app-crud-list>
  `,
})
export class UniversityResultListComponent implements OnInit {
  private api = inject(ApiService);
  private toast = inject(ToastService);
  private list = viewChild(CrudListComponent);

  protected config = CONFIG;
  protected olympics = signal<any[]>([]);
  protected careers = signal<any[]>([]);
  protected cycles = signal<any[]>([]);
  protected exporting = signal(false);

  protected olympic: number | null = null;
  protected career: number | null = null;
  protected cycle: number | null = null;

  protected filters = () => ({ olympic: this.olympic, career: this.career, cycle: this.cycle });

  ngOnInit(): void {
    this.api.view('university_result/list').then((d) => {
      this.olympics.set(d['olympics'] ?? []);
      this.careers.set(d['careers'] ?? []);
      this.cycles.set(d['cycles'] ?? []);
    });
  }

  protected apply(): void {
    this.list()?.reload();
  }

  protected async export(type: string): Promise<void> {
    this.exporting.set(true);
    try {
      await this.api.download(`university_result/export/${type}`, this.filters());
    } catch (err) {
      this.toast.error(errorMessage(err, 'No se pudo exportar'));
    } finally {
      this.exporting.set(false);
    }
  }
}

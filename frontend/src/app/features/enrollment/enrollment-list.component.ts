import { Component, OnInit, inject, signal, viewChild } from '@angular/core';
import { FormsModule } from '@angular/forms';

import { ApiService, errorMessage } from '../../core/api.service';
import { AuthService } from '../../core/auth.service';
import { CrudListComponent } from '../../shared/crud/crud-list.component';
import { CrudConfig } from '../../shared/crud/crud.types';
import { ToastService } from '../../shared/toast.service';
import { personName } from '../crud-modules';

const CONFIG: CrudConfig = {
  module: 'enrollment',
  title: 'Matrículas',
  singular: 'matrícula',
  idKey: 'codstudent',
  createLabel: 'Nueva matrícula',
  editable: true,
  searchPlaceholder: 'Buscar por nombre, DNI o celular...',
  perPage: 15,
  columns: [
    { label: 'Foto', key: 'person.photo_url', type: 'image' },
    { label: 'Estudiante', value: (r) => personName(r.person), class: 'font-semibold' },
    { label: 'DNI', key: 'person.identify_number' },
    { label: 'Celular', key: 'person.phone', hideMobile: true },
    { label: 'Cursos', value: (r) => (r.enrollments ?? []).map((e: any) => e.course?.code || e.course?.name).join(', ') || '-' },
    { label: 'Periodo', key: 'period.name', hideMobile: true },
  ],
  rowActions: [
    {
      icon: 'badge',
      title: 'Carnet PDF',
      ability: 'listar',
      run: async (row, ctx) => {
        try {
          await ctx.api.download(`enrollment/carnet/${row.codstudent}`);
        } catch (err) {
          ctx.toast.error(errorMessage(err, 'No se pudo generar el carnet'));
        }
      },
    },
    {
      icon: 'image',
      title: 'Ver carnet',
      ability: 'listar',
      visible: (r) => !!r.carnet_url,
      run: (row) => {
        window.open(row.carnet_url, '_blank', 'noopener');
      },
    },
  ],
};

@Component({
  selector: 'app-enrollment-list',
  imports: [FormsModule, CrudListComponent],
  template: `
    <app-crud-list [config]="config" [params]="filters">
      <div headerActions class="flex flex-wrap gap-2">
        <button class="btn btn-secondary" (click)="export('excel')" [disabled]="busy()">
          <span class="material-symbols-outlined text-[18px] text-emerald-600">table_view</span> Excel
        </button>
        <button class="btn btn-secondary" (click)="export('pdf')" [disabled]="busy()">
          <span class="material-symbols-outlined text-[18px] text-red-600">picture_as_pdf</span> PDF
        </button>
        <button class="btn btn-secondary" (click)="massiveCarnets()" [disabled]="busy()">
          <span class="material-symbols-outlined text-[18px] text-sky-700">badge</span> Carnets
        </button>
        @if (canEdit) {
          <button class="btn btn-secondary" (click)="regenerate()" [disabled]="busy()">
            <span class="material-symbols-outlined text-[18px]" [class.animate-spin]="busy()">autorenew</span> Regenerar carnets
          </button>
        }
      </div>

      <div filters class="grid w-full grid-cols-2 gap-2 sm:w-auto">
        <select class="form-input py-2 text-xs" [(ngModel)]="codperiod" (ngModelChange)="apply()">
          <option [ngValue]="null">Todos los periodos</option>
          @for (p of periods(); track p.codperiod) { <option [ngValue]="p.codperiod">{{ p.name }}</option> }
        </select>
        <select class="form-input py-2 text-xs" [(ngModel)]="codcourse" (ngModelChange)="apply()">
          <option [ngValue]="null">Todos los cursos</option>
          @for (c of courses(); track c.codcourse) { <option [ngValue]="c.codcourse">{{ c.code }} — {{ c.name }}</option> }
        </select>
      </div>
    </app-crud-list>
  `,
})
export class EnrollmentListComponent implements OnInit {
  private api = inject(ApiService);
  private toast = inject(ToastService);
  private auth = inject(AuthService);
  private list = viewChild(CrudListComponent);

  protected config = CONFIG;
  protected periods = signal<any[]>([]);
  protected courses = signal<any[]>([]);
  protected busy = signal(false);
  protected canEdit = this.auth.can('enrollment', 'editar');

  protected codperiod: number | null = null;
  protected codcourse: number | null = null;

  protected filters = () => ({ codperiod: this.codperiod, codcourse: this.codcourse });

  ngOnInit(): void {
    this.api.view('enrollment/list').then((d) => {
      this.periods.set(d['periods'] ?? []);
      this.courses.set(d['courses'] ?? []);
    });
  }

  protected apply(): void {
    this.list()?.reload();
  }

  private keyword(): string {
    return this.list()?.keyword() ?? '';
  }

  protected async export(type: 'excel' | 'pdf'): Promise<void> {
    await this.run(() => this.api.download(`enrollment/export/${type}`, { ...this.filters(), keyword: this.keyword() }), 'No se pudo exportar');
  }

  /** Carnets de todos los estudiantes que cumplen los filtros actuales. */
  protected async massiveCarnets(): Promise<void> {
    await this.run(
      () => this.api.download('enrollment/carnet-masivo', undefined, 'POST', { select_all: 1, search: this.keyword(), ...this.filters() }),
      'No se pudieron generar los carnets',
    );
  }

  protected async regenerate(): Promise<void> {
    const ok = await this.toast.confirm({
      title: 'Regenerar carnets',
      message: 'Se volverán a generar los carnets de los estudiantes que cumplen los filtros actuales. Puede tardar varios minutos.',
      confirmText: 'Regenerar',
    });
    if (!ok) return;
    await this.run(async () => {
      const res = await this.api.post<any>('enrollment/regenerar-carnets', { select_all: 1, search: this.keyword(), ...this.filters() });
      this.toast.success(res.message ?? 'Carnets regenerados');
      this.apply();
    }, 'No se pudieron regenerar los carnets');
  }

  private async run(fn: () => Promise<unknown>, fallback: string): Promise<void> {
    this.busy.set(true);
    try {
      await fn();
    } catch (err) {
      this.toast.error(errorMessage(err, fallback));
    } finally {
      this.busy.set(false);
    }
  }
}

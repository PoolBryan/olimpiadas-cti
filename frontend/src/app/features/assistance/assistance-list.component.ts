import { DatePipe } from '@angular/common';
import { Component, OnInit, computed, inject, signal, viewChild } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';

import { ApiService, errorMessage } from '../../core/api.service';
import { AuthService } from '../../core/auth.service';
import { CrudListComponent } from '../../shared/crud/crud-list.component';
import { BadgeValue, CrudConfig } from '../../shared/crud/crud.types';
import { ToastService } from '../../shared/toast.service';
import { personName } from '../crud-modules';

export const ASSISTANCE_STATUS: Record<string, BadgeValue> = {
  present: { label: 'Presente', cls: 'bg-emerald-50 text-emerald-700' },
  late: { label: 'Tardanza', cls: 'bg-amber-50 text-amber-700' },
  absent: { label: 'Falta', cls: 'bg-red-50 text-red-700' },
  justify: { label: 'Justificada', cls: 'bg-sky-50 text-sky-700' },
};

const time = (v: string | null) => (v ? new Date(v).toLocaleTimeString('es-PE', { hour: '2-digit', minute: '2-digit' }) : '-');

const CONFIG: CrudConfig = {
  module: 'assistance',
  title: 'Asistencias',
  singular: 'asistencia',
  idKey: 'codassistance',
  editable: false,
  searchPlaceholder: 'Buscar estudiante o DNI...',
  perPage: 15,
  columns: [
    { label: 'Estudiante', value: (r) => personName(r.student?.person), class: 'font-semibold' },
    { label: 'DNI', key: 'student.person.identify_number', hideMobile: true },
    { label: 'Curso', key: 'assistance_session.course.name' },
    { label: 'Fecha', key: 'assistance_session.date', type: 'date' },
    { label: 'Entrada', value: (r) => time(r.time_entry), hideMobile: true },
    { label: 'Salida', value: (r) => time(r.time_exit), hideMobile: true },
    { label: 'Estado', type: 'badge', badge: (r) => ASSISTANCE_STATUS[r.status] ?? null },
  ],
  rowActions: [
    {
      icon: 'task_alt',
      title: 'Marcar presente',
      ability: 'editar',
      visible: (r) => r.status === 'absent' && r.assistance_session?.mode === 'closed',
      run: async (row, ctx) => {
        if (!(await ctx.toast.confirm({ title: 'Marcar presente', message: `¿Marcar como presente a ${personName(row.student?.person)}?`, confirmText: 'Marcar' }))) return;
        try {
          const res = await ctx.api.patch<any>(`assistance/mark-present/${row.codassistance}`);
          ctx.toast.success(res.message ?? 'Actualizado');
          ctx.reload();
        } catch (err) {
          ctx.toast.error(errorMessage(err));
        }
      },
    },
    {
      icon: 'edit_note',
      title: 'Justificar falta',
      ability: 'editar',
      visible: (r) => r.status === 'absent',
      run: async (row, ctx) => {
        const observation = window.prompt(`Motivo de la justificación para ${personName(row.student?.person)}:`)?.trim();
        if (!observation) return;
        try {
          const res = await ctx.api.patch<any>(`assistance/justify/${row.codassistance}`, { observation });
          ctx.toast.success(res.message ?? 'Falta justificada');
          ctx.reload();
        } catch (err) {
          ctx.toast.error(errorMessage(err));
        }
      },
    },
  ],
};

/** Sesiones del profesor (aperturar / salida / cerrar) y listado de asistencias. */
@Component({
  selector: 'app-assistance-list',
  imports: [FormsModule, RouterLink, DatePipe, CrudListComponent],
  template: `
    <!-- Sesiones por curso -->
    <div class="mb-6">
      <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-sm font-bold uppercase tracking-wide text-slate-500">Mis cursos de hoy</h2>
        <div class="flex flex-wrap gap-2">
          <a routerLink="take" class="btn btn-primary"><span class="material-symbols-outlined text-[18px]">qr_code_scanner</span> Tomar asistencia</a>
          @if (isSuper()) {
            <a routerLink="manual" class="btn btn-secondary"><span class="material-symbols-outlined text-[18px]">edit_calendar</span> Manual</a>
          }
          <!-- Notas e informe no están en el menú: se abren desde aquí -->
          @if (canNotes()) {
            <a routerLink="/note/take" class="btn btn-secondary"><span class="material-symbols-outlined text-[18px]">grading</span> Registrar notas</a>
          }
          @if (canReport()) {
            <a routerLink="/course_report" class="btn btn-secondary"><span class="material-symbols-outlined text-[18px]">description</span> Generar informe</a>
          }
        </div>
      </div>

      <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
        @for (c of courses(); track c.codcourse) {
          @let s = sessionOf(c.codcourse);
          <div class="card flex items-center gap-3 p-4">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl"
              [class.bg-emerald-50]="s" [class.text-emerald-700]="s" [class.bg-slate-100]="!s" [class.text-slate-500]="!s">
              <span class="material-symbols-outlined">{{ s ? (s.mode === 'exit' ? 'logout' : 'login') : 'event' }}</span>
            </div>
            <div class="min-w-0 flex-1">
              <p class="truncate font-semibold text-slate-800">{{ c.name }}</p>
              <p class="text-xs text-slate-500">
                @if (s) { {{ s.mode === 'exit' ? 'Registrando salida' : 'Registrando entrada' }} · desde {{ s.time_opening | date: 'shortTime' }} }
                @else { Sin sesión abierta }
              </p>
            </div>
            @if (busy() === c.codcourse) {
              <span class="material-symbols-outlined animate-spin text-slate-400">progress_activity</span>
            } @else if (!s) {
              <button class="btn btn-primary px-3 py-1.5 text-xs" (click)="open(c)">Aperturar</button>
            } @else {
              <div class="flex gap-1">
                @if (s.mode === 'entry') {
                  <button class="btn btn-secondary px-3 py-1.5 text-xs" (click)="startExit(c)">Salida</button>
                }
                <button class="btn btn-danger px-3 py-1.5 text-xs" (click)="close(c, s)">Cerrar</button>
              </div>
            }
          </div>
        } @empty {
          <p class="card p-4 text-sm text-slate-400">No tiene cursos asignados.</p>
        }
      </div>
    </div>

    <app-crud-list [config]="config" [params]="filters">
      <div filters class="grid w-full grid-cols-2 gap-2 sm:w-auto">
        <select class="form-input py-2 text-xs" [(ngModel)]="codcourse" (ngModelChange)="apply()">
          <option [ngValue]="null">Todos mis cursos</option>
          @for (c of courses(); track c.codcourse) { <option [ngValue]="c.codcourse">{{ c.name }}</option> }
        </select>
        <input type="date" class="form-input py-2 text-xs" [(ngModel)]="date" (ngModelChange)="apply()">
      </div>
    </app-crud-list>
  `,
})
export class AssistanceListComponent implements OnInit {
  private api = inject(ApiService);
  private auth = inject(AuthService);
  private toast = inject(ToastService);
  private list = viewChild(CrudListComponent);

  protected config = CONFIG;
  protected courses = signal<any[]>([]);
  protected sessions = signal<any[]>([]);
  protected busy = signal<number | null>(null);
  protected isSuper = computed(() => this.auth.user()?.profile?.codprofile === 1);
  protected canNotes = computed(() => this.auth.can('note'));
  protected canReport = computed(() => this.auth.can('course_report'));

  protected codcourse: number | null = null;
  protected date: string | null = null;
  protected filters = () => ({ codcourse: this.codcourse, date: this.date });

  ngOnInit(): void {
    this.loadSessions();
  }

  private async loadSessions(): Promise<void> {
    const d = await this.api.view('assistance/list');
    this.courses.set(d['courses'] ?? []);
    this.sessions.set(d['openSessions'] ?? []);
  }

  protected sessionOf(codcourse: number): any {
    return this.sessions().find((s) => s.codcourse === codcourse) ?? null;
  }

  protected apply(): void {
    this.list()?.reload();
  }

  protected async open(c: any): Promise<void> {
    const today = new Date().toLocaleDateString('es-PE', { weekday: 'long', day: 'numeric', month: 'long' });
    if (!(await this.toast.confirm({ title: 'Aperturar sesión', message: `¿Aperturar la asistencia de "${c.name}" para hoy, ${today}?`, confirmText: 'Aperturar' }))) return;
    await this.action(c.codcourse, 'assistance/opening');
  }

  protected async startExit(c: any): Promise<void> {
    if (!(await this.toast.confirm({ title: 'Iniciar salida', message: `Desde ahora los escaneos de "${c.name}" registrarán la salida.`, confirmText: 'Iniciar salida' }))) return;
    await this.action(c.codcourse, 'assistance/start-exit');
  }

  protected async close(c: any, s: any): Promise<void> {
    const ok = await this.toast.confirm({
      title: 'Cerrar sesión',
      message: `Se cerrará la sesión de "${c.name}" y los matriculados sin registro quedarán como falta.`,
      confirmText: 'Cerrar sesión',
      danger: true,
    });
    if (!ok) return;
    await this.action(c.codcourse, 'assistance/closing');
  }

  private async action(codcourse: number, path: string): Promise<void> {
    this.busy.set(codcourse);
    try {
      const res = await this.api.post<any>(path, { codcourse });
      this.toast.success(res.message ?? 'Listo');
      await this.loadSessions();
      this.list()?.reload(false);
    } catch (err) {
      this.toast.error(errorMessage(err));
    } finally {
      this.busy.set(null);
    }
  }
}

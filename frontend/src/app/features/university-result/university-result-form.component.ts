import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';

import { ApiService, errorMessage } from '../../core/api.service';
import { ToastService } from '../../shared/toast.service';

interface Row {
  coduniversity_result?: number | null;
  dni: string;
  fullname: string;
  phone: string;
  email: string;
  score: number | null;
  oe: boolean;
  type_scholarship: 'SB' | 'BC' | 'BM';
  searching?: boolean;
  locked?: boolean;
}

const emptyRow = (): Row => ({ dni: '', fullname: '', phone: '', email: '', score: null, oe: false, type_scholarship: 'SB' });
const joinName = (p: any) => [p?.firstname, p?.lastname_father, p?.lastname_mom].map((x) => (x ?? '').trim()).join(', ');

/** Registro masivo de resultados universitarios por olimpiada / carrera / ciclo. */
@Component({
  selector: 'app-university-result-form',
  imports: [FormsModule, RouterLink],
  template: `
    <div class="mb-5 flex items-center gap-3">
      <a routerLink=".." class="btn-icon h-9 w-9 border border-slate-200 bg-white">
        <span class="material-symbols-outlined text-[20px]">arrow_back</span>
      </a>
      <div>
        <h1 class="text-xl font-bold text-slate-800">Registrar resultados universitarios</h1>
        <p class="text-xs text-slate-500">Seleccione la olimpiada, carrera y ciclo para cargar o registrar puntajes.</p>
      </div>
    </div>

    <div class="card mb-4 grid grid-cols-1 gap-4 p-5 md:grid-cols-4">
      <div class="md:col-span-2">
        <label class="form-label">Olimpiada <span class="text-red-500">*</span></label>
        <select class="form-input" [(ngModel)]="codolympic" (ngModelChange)="load()">
          <option [ngValue]="null">— Seleccione —</option>
          @for (o of olympics(); track o.codolympic) { <option [ngValue]="o.codolympic">{{ o.name }}</option> }
        </select>
      </div>
      <div>
        <label class="form-label">Carrera <span class="text-red-500">*</span></label>
        <select class="form-input" [(ngModel)]="codcareer" (ngModelChange)="load()">
          <option [ngValue]="null">— Seleccione —</option>
          @for (c of careers(); track c.codcareer) { <option [ngValue]="c.codcareer">{{ c.name_large }}</option> }
        </select>
      </div>
      <div>
        <label class="form-label">Ciclo <span class="text-red-500">*</span></label>
        <select class="form-input" [(ngModel)]="codcycle" (ngModelChange)="load()">
          <option [ngValue]="null">— Seleccione —</option>
          @for (c of cycles(); track c.codcycle) { <option [ngValue]="c.codcycle">{{ c.name_large }}</option> }
        </select>
      </div>
    </div>

    @if (!ready()) {
      <div class="card flex min-h-[200px] flex-col items-center justify-center gap-2 text-sm text-slate-400">
        <span class="material-symbols-outlined text-4xl">filter_alt</span>
        Seleccione olimpiada, carrera y ciclo.
      </div>
    } @else if (loading()) {
      <div class="card flex min-h-[200px] items-center justify-center text-slate-400">
        <span class="material-symbols-outlined animate-spin">progress_activity</span>
      </div>
    } @else {
      <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 p-4">
          <p class="text-sm text-slate-600"><b>{{ rows().length }}</b> filas · <b>{{ filled() }}</b> con puntaje</p>
          <button class="btn btn-secondary" (click)="addRows(5)">
            <span class="material-symbols-outlined text-[18px]">add</span> Agregar filas
          </button>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full min-w-[1080px] text-sm">
            <thead>
              <tr>
                <th class="table-th w-10">#</th>
                <th class="table-th w-40">DNI</th>
                <th class="table-th">Nombres, Ap. paterno, Ap. materno</th>
                <th class="table-th w-36">Celular</th>
                <th class="table-th w-48">Correo</th>
                <th class="table-th w-28">Puntaje</th>
                <th class="table-th w-56">Beca</th>
                <th class="table-th w-14 text-center" title="Participó en la Olimpiada Escolar">OE</th>
                <th class="table-th w-12"></th>
              </tr>
            </thead>
            <tbody>
              @for (r of rows(); track $index; let i = $index) {
                <tr class="border-t border-slate-100" [class.bg-sky-50]="r.coduniversity_result">
                  <td class="table-td text-slate-400">{{ i + 1 }}</td>
                  <td class="table-td">
                    <div class="flex gap-1">
                      <input class="form-input py-1.5" maxlength="12" [(ngModel)]="r.dni" [disabled]="!!r.locked"
                        (keydown.enter)="lookup(r)" (blur)="r.dni.length === 8 && !r.fullname && lookup(r)">
                      @if (!r.locked) {
                        <button class="btn-icon" title="Buscar DNI" (click)="lookup(r)" [disabled]="r.searching">
                          <span class="material-symbols-outlined text-[18px]" [class.animate-spin]="r.searching">{{ r.searching ? 'progress_activity' : 'search' }}</span>
                        </button>
                      }
                    </div>
                  </td>
                  <td class="table-td"><input class="form-input py-1.5" [(ngModel)]="r.fullname" [disabled]="!!r.locked" placeholder="Juan, Pérez, García"></td>
                  <td class="table-td"><input class="form-input py-1.5" maxlength="20" [(ngModel)]="r.phone"></td>
                  <td class="table-td"><input class="form-input py-1.5" type="email" maxlength="250" [(ngModel)]="r.email"></td>
                  <td class="table-td"><input class="form-input py-1.5" type="number" min="0" max="200" step="0.01" [(ngModel)]="r.score"></td>
                  <td class="table-td">
                    <div class="flex gap-1 text-xs">
                      @for (t of scholarships; track t) {
                        <label class="flex cursor-pointer items-center gap-1 rounded-md border px-2 py-1"
                          [class.border-sky-600]="r.type_scholarship === t" [class.bg-sky-50]="r.type_scholarship === t" [class.border-slate-200]="r.type_scholarship !== t">
                          <input type="radio" class="accent-sky-700" [name]="'sch' + i" [value]="t" [(ngModel)]="r.type_scholarship"> {{ t }}
                        </label>
                      }
                    </div>
                  </td>
                  <td class="table-td text-center"><input type="checkbox" class="h-4 w-4 accent-sky-700" [(ngModel)]="r.oe"></td>
                  <td class="table-td">
                    @if (!r.coduniversity_result) {
                      <button class="btn-icon btn-icon-danger" title="Quitar fila" (click)="removeRow(i)">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                      </button>
                    }
                  </td>
                </tr>
              }
            </tbody>
          </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 p-4">
          <p class="text-xs text-slate-500">SB: sin beca · BC: beca completa · BM: media beca · OE: participó en la Olimpiada Escolar.</p>
          <div class="flex gap-2">
            <a routerLink=".." class="btn btn-secondary">Cancelar</a>
            <button class="btn btn-primary" (click)="save()" [disabled]="saving()">
              <span class="material-symbols-outlined text-[18px]" [class.animate-spin]="saving()">{{ saving() ? 'progress_activity' : 'save' }}</span>
              Guardar resultados
            </button>
          </div>
        </div>
      </div>
    }
  `,
})
export class UniversityResultFormComponent {
  private api = inject(ApiService);
  private toast = inject(ToastService);

  protected scholarships = ['SB', 'BC', 'BM'] as const;

  protected olympics = signal<any[]>([]);
  protected careers = signal<any[]>([]);
  protected cycles = signal<any[]>([]);
  protected rows = signal<Row[]>([]);
  protected loading = signal(false);
  protected saving = signal(false);

  protected codolympic: number | null = null;
  protected codcareer: number | null = null;
  protected codcycle: number | null = null;

  constructor() {
    this.api.view('university_result/form').then((d) => {
      this.olympics.set(d['olympics'] ?? []);
      this.careers.set(d['careers'] ?? []);
      this.cycles.set(d['cycles'] ?? []);
    });
  }

  protected ready(): boolean {
    return !!(this.codolympic && this.codcareer && this.codcycle);
  }

  protected filled(): number {
    return this.rows().filter((r) => r.score !== null && (r.score as any) !== '').length;
  }

  private block() {
    return { codolympic: this.codolympic, codcareer: this.codcareer, codcycle: this.codcycle };
  }

  protected async load(): Promise<void> {
    if (!this.ready()) return;
    this.loading.set(true);
    try {
      const res = await this.api.get<any>('university_result/by-context', this.block());
      const rows: Row[] = (res.data ?? []).map((r: any) => ({
        coduniversity_result: r.coduniversity_result,
        dni: r.person?.identify_number ?? '',
        fullname: joinName(r.person),
        phone: r.person?.phone ?? '',
        email: r.person?.email ?? '',
        score: r.score !== null ? Number(r.score) : null,
        oe: !!r.participated_school_olympic,
        type_scholarship: r.type_scholarship ?? 'SB',
        locked: true,
      }));
      this.rows.set(rows.length ? rows : Array.from({ length: 10 }, emptyRow));
    } catch (err) {
      this.toast.error(errorMessage(err, 'No se pudieron cargar los resultados'));
    } finally {
      this.loading.set(false);
    }
  }

  protected addRows(n: number): void {
    this.rows.update((r) => [...r, ...Array.from({ length: n }, emptyRow)]);
  }

  protected removeRow(i: number): void {
    this.rows.update((r) => r.filter((_, idx) => idx !== i));
  }

  protected async lookup(r: Row): Promise<void> {
    const dni = r.dni.trim();
    if (!/^\d{8}$/.test(dni)) {
      this.toast.warning('El DNI debe tener 8 dígitos');
      return;
    }
    if (this.rows().some((x) => x !== r && x.dni.trim() === dni)) {
      this.toast.warning('Ese DNI ya está en la lista');
      return;
    }
    r.searching = true;
    this.rows.update((x) => [...x]);
    try {
      const res = await this.api.get<any>('actions/person', { td: 'DNI', identify_number: dni });
      if (res.success && res.data) r.fullname = joinName(res.data);
      else this.toast.warning(res.message ?? 'No se encontraron datos');
    } catch (err) {
      this.toast.error(errorMessage(err, 'No se pudo consultar el DNI'));
    } finally {
      r.searching = false;
      this.rows.update((x) => [...x]);
    }
  }

  protected async save(): Promise<void> {
    const participants = this.rows()
      .filter((r) => r.fullname.trim() && r.score !== null && (r.score as any) !== '')
      .map((r) => ({
        coduniversity_result: r.coduniversity_result ?? null,
        dni: r.dni.trim(),
        fullname: r.fullname.trim(),
        phone: r.phone?.trim() || null,
        email: r.email?.trim() || null,
        score: r.score,
        type_scholarship: r.type_scholarship,
        oe: r.oe,
      }));

    if (!participants.length) {
      this.toast.warning('No hay filas con nombre y puntaje');
      return;
    }

    this.saving.set(true);
    try {
      const res = await this.api.post<any>('university_result/store', { ...this.block(), participants });
      this.toast.success(res.message ?? 'Resultados guardados');
      await this.load();
    } catch (err) {
      this.toast.error(errorMessage(err, 'Error al guardar los resultados'));
    } finally {
      this.saving.set(false);
    }
  }
}

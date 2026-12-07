import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';

import { ApiService, errorMessage } from '../../core/api.service';
import { ToastService } from '../../shared/toast.service';

interface Row {
  codresult?: number | null;
  codstudent?: number | null;
  dni: string;
  fullname: string;
  phone: string;
  score: number | null;
  type_scholarship: 'SB' | 'BC' | 'BM';
  searching?: boolean;
  locked?: boolean;
}

const emptyRow = (): Row => ({ dni: '', fullname: '', phone: '', score: null, type_scholarship: 'SB' });
const hasScore = (r: Row) => r.score !== null && r.score !== undefined && (r.score as any) !== '';
const joinName =(p: any) => [p?.firstname, p?.lastname_father, p?.lastname_mom].map((x) => (x ?? '').trim()).join(', ');

/** Registro masivo de resultados por colegio / grado / sección (igual que result/form.blade). */
@Component({
  selector: 'app-result-form',
  imports: [FormsModule, RouterLink],
  template: `
    <div class="mb-5 flex items-center gap-3">
      <a routerLink=".." class="btn-icon h-9 w-9 border border-slate-200 bg-white">
        <span class="material-symbols-outlined text-[20px]">arrow_back</span>
      </a>
      <div>
        <h1 class="text-xl font-bold text-slate-800">Registrar resultados</h1>
        <p class="text-xs text-slate-500">Seleccione el colegio, grado y sección para cargar o registrar puntajes.</p>
      </div>
    </div>

    <div class="card mb-4 grid grid-cols-1 gap-4 p-5 md:grid-cols-4">
      <div class="md:col-span-2">
        <label class="form-label">Olimpiada - Colegio <span class="text-red-500">*</span></label>
        <select class="form-input" [(ngModel)]="codolympicSchool" (ngModelChange)="load()">
          <option [ngValue]="null">— Seleccione —</option>
          @for (os of olympicSchools(); track os.codolympic_school) {
            <option [ngValue]="os.codolympic_school">{{ os.olympic?.name }} — {{ os.school?.name }}</option>
          }
        </select>
      </div>
      <div>
        <label class="form-label">Grado <span class="text-red-500">*</span></label>
        <select class="form-input" [(ngModel)]="codgrade" (ngModelChange)="load()">
          <option [ngValue]="null">— Seleccione —</option>
          @for (g of grades(); track g.codgrade) { <option [ngValue]="g.codgrade">{{ g.name_large }} {{ g.level?.name_large ?? '' }}</option> }
        </select>
      </div>
      <div>
        <label class="form-label">Sección <span class="text-red-500">*</span></label>
        <select class="form-input" [(ngModel)]="codsection" (ngModelChange)="load()">
          <option [ngValue]="null">— Seleccione —</option>
          @for (s of sections(); track s.codsection) { <option [ngValue]="s.codsection">{{ s.name_large }}</option> }
        </select>
      </div>
    </div>

    @if (!ready()) {
      <div class="card flex min-h-[200px] flex-col items-center justify-center gap-2 text-sm text-slate-400">
        <span class="material-symbols-outlined text-4xl">filter_alt</span>
        Seleccione colegio, grado y sección.
      </div>
    } @else if (loading()) {
      <div class="card flex min-h-[200px] items-center justify-center text-slate-400">
        <span class="material-symbols-outlined animate-spin">progress_activity</span>
      </div>
    } @else {
      <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 p-4">
          <p class="text-sm text-slate-600"><b>{{ savedCount() }}</b> ya registrados · <b>{{ newCount() }}</b> nuevos por guardar</p>
          <div class="flex flex-wrap gap-2">
            <button class="btn btn-secondary" (click)="importExternal()" [disabled]="importing()">
              <span class="material-symbols-outlined text-[18px]">cloud_download</span> Importar del colegio
            </button>
            <button class="btn btn-secondary" (click)="addRows(5)">
              <span class="material-symbols-outlined text-[18px]">add</span> Agregar filas
            </button>
          </div>
        </div>

        @if (savedCount()) {
          <div class="flex items-start gap-2 border-b border-sky-100 bg-sky-50/60 px-4 py-2.5 text-xs text-sky-800">
            <span class="material-symbols-outlined text-[17px]">info</span>
            <span>Esta sección ya tiene {{ savedCount() }} alumno(s) registrados (filas celestes): puede corregir su celular, puntaje o beca.
              Para agregar alumnos nuevos use las filas vacías de abajo.</span>
          </div>
        }

        <div class="overflow-x-auto">
          <table class="w-full min-w-[860px] text-sm">
            <thead>
              <tr>
                <th class="table-th w-10">#</th>
                <th class="table-th w-40">DNI</th>
                <th class="table-th">Nombres, Ap. paterno, Ap. materno</th>
                <th class="table-th w-36">Celular</th>
                <th class="table-th w-28">Puntaje</th>
                <th class="table-th w-56">Beca</th>
                <th class="table-th w-12"></th>
              </tr>
            </thead>
            <tbody>
              @for (r of rows(); track $index; let i = $index) {
                <tr class="border-t border-slate-100" [class.bg-sky-50]="r.codresult">
                  <td class="table-td text-slate-400">{{ i + 1 }}</td>
                  <td class="table-td">
                    <div class="flex gap-1">
                      <input class="form-input py-1.5" maxlength="12" [(ngModel)]="r.dni" [disabled]="!!r.locked"
                        inputmode="numeric" (keydown.enter)="lookup(r)" (blur)="r.dni.trim().length === 8 && !r.fullname && lookup(r)">
                      @if (!r.locked) {
                        <button class="btn-icon" title="Buscar DNI" (click)="lookup(r)" [disabled]="r.searching">
                          <span class="material-symbols-outlined text-[18px]" [class.animate-spin]="r.searching">{{ r.searching ? 'progress_activity' : 'search' }}</span>
                        </button>
                      }
                    </div>
                  </td>
                  <td class="table-td"><input class="form-input py-1.5" [(ngModel)]="r.fullname" [disabled]="!!r.locked" placeholder="Juan, Pérez, García"></td>
                  <td class="table-td"><input class="form-input py-1.5" maxlength="15" [(ngModel)]="r.phone"></td>
                  <td class="table-td"><input class="form-input py-1.5" type="number" min="0" max="150" step="0.01" [(ngModel)]="r.score"></td>
                  <td class="table-td">
                    <div class="flex gap-1 text-xs">
                      @for (t of scholarships; track t.value) {
                        <label class="flex cursor-pointer items-center gap-1 rounded-md border px-2 py-1"
                          [class.border-sky-600]="r.type_scholarship === t.value" [class.bg-sky-50]="r.type_scholarship === t.value" [class.border-slate-200]="r.type_scholarship !== t.value">
                          <input type="radio" class="accent-sky-700" [name]="'sch' + i" [value]="t.value" [(ngModel)]="r.type_scholarship"> {{ t.value }}
                        </label>
                      }
                    </div>
                  </td>
                  <td class="table-td">
                    @if (!r.codresult) {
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
          <p class="text-xs text-slate-500">SB: sin beca · BC: beca completa · BM: media beca. Escriba el DNI y presione Enter (o la lupa) para traer el nombre. Las filas sin nombre o sin puntaje se ignoran.</p>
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
export class ResultFormComponent {
  private api = inject(ApiService);
  private toast = inject(ToastService);
  private router = inject(Router);

  protected scholarships = [
    { value: 'SB', label: 'Sin beca' },
    { value: 'BC', label: 'Beca completa' },
    { value: 'BM', label: 'Media beca' },
  ] as const;

  protected olympicSchools = signal<any[]>([]);
  protected grades = signal<any[]>([]);
  protected sections = signal<any[]>([]);
  protected rows = signal<Row[]>([]);
  protected loading = signal(false);
  protected saving = signal(false);
  protected importing = signal(false);

  protected codolympicSchool: number | null = null;
  protected codgrade: number | null = null;
  protected codsection: number | null = null;

  constructor() {
    this.api.view('result/form').then((d) => {
      this.olympicSchools.set(d['OlympicSchools'] ?? []);
      this.grades.set(d['grades'] ?? []);
      this.sections.set(d['sections'] ?? []);
    });
  }

  protected ready(): boolean {
    return !!(this.codolympicSchool && this.codgrade && this.codsection);
  }

  protected savedCount(): number {
    return this.rows().filter((r) => r.codresult).length;
  }

  /** Filas nuevas que se guardarán: con nombre y puntaje. */
  protected newCount(): number {
    return this.rows().filter((r) => !r.codresult && r.fullname.trim() && hasScore(r)).length;
  }

  private block() {
    return { codolympic_school: this.codolympicSchool, codgrade: this.codgrade, codsection: this.codsection };
  }

  protected async load(): Promise<void> {
    if (!this.ready()) return;
    this.loading.set(true);
    try {
      const res = await this.api.get<any>('result/bulk', this.block());
      const saved: Row[] = (res.data ?? []).map((r: any) => ({
        codresult: r.codresult,
        codstudent: r.codstudent,
        dni: r.student?.person?.identify_number ?? '',
        fullname: joinName(r.student?.person),
        phone: r.student?.person?.phone ?? '',
        score: r.score !== null ? Number(r.score) : null,
        type_scholarship: r.type_scholarship ?? 'SB',
        locked: true,
      }));
      // Lo ya guardado arriba (se puede corregir puntaje, beca y celular) y
      // siempre filas vacías debajo para registrar alumnos nuevos.
      this.rows.set([...saved, ...Array.from({ length: saved.length ? 5 : 10 }, emptyRow)]);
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
    const dup = this.rows().find((x) => x !== r && x.dni.trim() === dni);
    if (dup) {
      this.toast.warning(dup.codresult ? 'Ese alumno ya está registrado en esta sección (fila celeste).' : 'Ese DNI ya está en otra fila.');
      return;
    }
    r.searching = true;
    this.rows.update((x) => [...x]);
    try {
      const res = await this.api.get<any>('actions/person', { td: 'DNI', identify_number: dni });
      if (res.success && res.data) {
        r.fullname = joinName(res.data);
        if (!r.phone && res.data.phone) r.phone = res.data.phone;
      } else {
        this.toast.warning(res.message ?? 'No se encontraron datos');
      }
    } catch (err) {
      this.toast.error(errorMessage(err, 'No se pudo consultar el DNI'));
    } finally {
      r.searching = false;
      this.rows.update((x) => [...x]);
    }
  }

  protected async importExternal(): Promise<void> {
    this.importing.set(true);
    try {
      const res = await this.api.get<any>('result/external-students', this.block());
      const known = new Set(this.rows().map((r) => r.dni.trim()).filter(Boolean));
      const incoming: Row[] = (res.data ?? [])
        .filter((s: any) => !known.has(String(s.dni).trim()))
        .map((s: any) => ({ ...emptyRow(), dni: String(s.dni), fullname: joinName(s), phone: s.phone ?? '' }));
      const kept = this.rows().filter((r) => r.codresult || r.dni || r.fullname);
      this.rows.set([...kept, ...incoming]);
      this.toast.success(`${incoming.length} estudiantes importados`);
    } catch (err) {
      this.toast.error(errorMessage(err, 'No se pudo importar del sistema del colegio'));
    } finally {
      this.importing.set(false);
    }
  }

  protected async save(): Promise<void> {
    const students = this.rows()
      .filter((r) => r.fullname.trim() && hasScore(r))
      .map((r) => ({
        codresult: r.codresult ?? null,
        codstudent: r.codstudent ?? null,
        dni: r.dni.trim(),
        fullname: r.fullname.trim(),
        phone: r.phone?.trim() ?? '',
        score: r.score,
        type_scholarship: r.type_scholarship,
      }));

    if (!students.length) {
      this.toast.warning('No hay filas con nombre y puntaje');
      return;
    }

    this.saving.set(true);
    try {
      const res = await this.api.post<any>('result/store', { ...this.block(), students });
      this.toast.success(res.message ?? 'Resultados guardados');
      await this.load();
    } catch (err) {
      this.toast.error(errorMessage(err, 'Error al guardar los resultados'));
    } finally {
      this.saving.set(false);
    }
  }

  protected back(): void {
    this.router.navigate(['/result']);
  }
}

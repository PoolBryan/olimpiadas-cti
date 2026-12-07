import { Component, OnInit, computed, inject, input, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';

import { ApiService, errorMessage } from '../../core/api.service';
import { ToastService } from '../../shared/toast.service';
import { personName } from '../crud-modules';

/**
 * Matrícula individual (un estudiante → varios cursos) o masiva
 * (varios estudiantes → un curso), igual que enrollment/form.blade.
 */
@Component({
  selector: 'app-enrollment-form',
  imports: [FormsModule, RouterLink],
  template: `
    <div class="mb-5 flex items-center gap-3">
      <a routerLink="/enrollment" class="btn-icon h-9 w-9 border border-slate-200 bg-white">
        <span class="material-symbols-outlined text-[20px]">arrow_back</span>
      </a>
      <div>
        <h1 class="text-xl font-bold text-slate-800">{{ editing() ? 'Editar matrícula' : 'Nueva matrícula' }}</h1>
        <p class="text-xs text-slate-500">Al guardar se regenera el carnet del estudiante.</p>
      </div>
    </div>

    @if (!editing()) {
      <div class="mb-4 inline-flex rounded-xl border border-slate-200 bg-white p-1 text-sm">
        <button class="rounded-lg px-4 py-1.5" [class.bg-sky-700]="mode() === 'single'" [class.text-white]="mode() === 'single'" (click)="mode.set('single')">Individual</button>
        <button class="rounded-lg px-4 py-1.5" [class.bg-sky-700]="mode() === 'massive'" [class.text-white]="mode() === 'massive'" (click)="mode.set('massive')">Masiva por curso</button>
      </div>
    }

    <div class="card max-w-4xl p-5 md:p-6">
      <!-- Periodo -->
      <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
        <div>
          <label class="form-label">Periodo <span class="text-red-500">*</span></label>
          <select class="form-input" [(ngModel)]="codperiod" [disabled]="editing()">
            <option [ngValue]="null">— Seleccione —</option>
            @for (p of periods(); track p.codperiod) { <option [ngValue]="p.codperiod">{{ p.name }}{{ p.is_active ? ' (activo)' : '' }}</option> }
          </select>
        </div>
        @if (mode() === 'massive') {
          <div>
            <label class="form-label">Curso <span class="text-red-500">*</span></label>
            <select class="form-input" [(ngModel)]="massiveCourse">
              <option [ngValue]="null">— Seleccione —</option>
              @for (c of courses(); track c.codcourse) { <option [ngValue]="c.codcourse">{{ c.code }} — {{ c.name }}</option> }
            </select>
          </div>
        }
      </div>

      <!-- Estudiante(s) -->
      <div class="mt-5">
        <label class="form-label">{{ mode() === 'single' ? 'Estudiante' : 'Estudiantes' }} <span class="text-red-500">*</span></label>

        @if (mode() === 'single' && student()) {
          <div class="flex items-center gap-3 rounded-xl border border-sky-200 bg-sky-50 p-3">
            <img [src]="student().person?.photo_url || 'img/person.webp'" class="h-10 w-10 rounded-md object-cover" alt="">
            <div class="flex-1">
              <p class="font-semibold text-slate-800">{{ name(student().person) }}</p>
              <p class="text-xs text-slate-500">DNI {{ student().person?.identify_number }}</p>
            </div>
            @if (!editing()) {
              <button class="btn-icon" title="Cambiar" (click)="student.set(null)"><span class="material-symbols-outlined text-[18px]">close</span></button>
            }
          </div>
        } @else {
          <div class="relative">
            <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[18px] text-slate-400">search</span>
            <input class="form-input pl-9" placeholder="Buscar estudiante por nombre o DNI..." [ngModel]="search()" (ngModelChange)="onSearch($event)">
            @if (results().length) {
              <div class="absolute z-20 mt-1 max-h-72 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-lg">
                @for (s of results(); track s.codstudent) {
                  <button class="flex w-full items-center gap-3 px-3 py-2 text-left text-sm hover:bg-slate-50" (click)="pick(s)">
                    <span class="flex-1">{{ name(s.person) }}</span>
                    <span class="text-xs text-slate-400">{{ s.person?.identify_number }}</span>
                  </button>
                }
              </div>
            }
          </div>
        }

        @if (mode() === 'massive') {
          <div class="mt-3 flex flex-wrap gap-2">
            @for (s of selected(); track s.codstudent) {
              <span class="badge flex items-center gap-1 bg-sky-50 text-sky-800">
                {{ name(s.person) }}
                <button (click)="unselect(s)"><span class="material-symbols-outlined text-[14px]">close</span></button>
              </span>
            } @empty {
              <p class="text-xs text-slate-400">Busque y agregue estudiantes.</p>
            }
          </div>
        }
      </div>

      <!-- Cursos (individual) -->
      @if (mode() === 'single') {
        <div class="mt-5">
          <div class="mb-1.5 flex items-center justify-between">
            <label class="form-label mb-0">Cursos <span class="text-red-500">*</span></label>
            <input class="form-input w-56 py-1.5 text-xs" placeholder="Filtrar cursos..." [ngModel]="courseFilter()" (ngModelChange)="courseFilter.set($event)">
          </div>
          <div class="grid max-h-80 grid-cols-1 gap-2 overflow-y-auto rounded-xl border border-slate-200 p-3 sm:grid-cols-2">
            @for (c of filteredCourses(); track c.codcourse) {
              <label class="flex cursor-pointer items-center gap-2.5 rounded-lg px-2 py-1.5 text-sm hover:bg-slate-50">
                <input type="checkbox" class="h-4 w-4 accent-sky-700" [checked]="chosen().has(c.codcourse)" (change)="toggleCourse(c.codcourse)">
                <span><b class="text-sky-700">{{ c.code }}</b> {{ c.name }}</span>
              </label>
            } @empty {
              <p class="text-xs text-slate-400">Sin cursos.</p>
            }
          </div>
          <p class="mt-1 text-xs text-slate-500">{{ chosen().size }} curso(s) seleccionado(s)</p>
        </div>
      }

      <div class="mt-6 flex justify-end gap-2 border-t border-slate-100 pt-4">
        <a routerLink="/enrollment" class="btn btn-secondary">Cancelar</a>
        <button class="btn btn-primary" (click)="save()" [disabled]="saving()">
          <span class="material-symbols-outlined text-[18px]" [class.animate-spin]="saving()">{{ saving() ? 'progress_activity' : 'save' }}</span>
          Guardar
        </button>
      </div>
    </div>
  `,
})
export class EnrollmentFormComponent implements OnInit {
  private api = inject(ApiService);
  private toast = inject(ToastService);
  private router = inject(Router);

  /** :id de la ruta = codstudent */
  id = input<string>();

  protected name = personName;
  protected mode = signal<'single' | 'massive'>('single');
  protected editing = computed(() => !!this.id());

  protected periods = signal<any[]>([]);
  protected courses = signal<any[]>([]);
  protected student = signal<any>(null);
  protected selected = signal<any[]>([]);
  protected chosen = signal(new Set<number>());
  protected search = signal('');
  protected results = signal<any[]>([]);
  protected courseFilter = signal('');
  protected saving = signal(false);

  protected codperiod: number | null = null;
  protected massiveCourse: number | null = null;

  protected filteredCourses = computed(() => {
    const k = this.courseFilter().toLowerCase();
    return k ? this.courses().filter((c) => `${c.code} ${c.name}`.toLowerCase().includes(k)) : this.courses();
  });

  private searchTimer?: ReturnType<typeof setTimeout>;

  ngOnInit(): void {
    this.api.view(`enrollment/form${this.id() ? '/' + this.id() : ''}`).then((d) => {
      this.periods.set(d['periods'] ?? []);
      this.courses.set(d['courses'] ?? []);
      const enrollment = d['enrollment'];
      if (enrollment) {
        this.student.set(enrollment.student);
        this.codperiod = enrollment.codperiod;
        this.chosen.set(new Set((d['selectedCourses'] ?? []).map(Number)));
      } else {
        this.codperiod = (d['periods'] ?? []).find((p: any) => p.is_active)?.codperiod ?? null;
      }
    });
  }

  protected onSearch(value: string): void {
    this.search.set(value);
    clearTimeout(this.searchTimer);
    if (value.trim().length < 2) {
      this.results.set([]);
      return;
    }
    this.searchTimer = setTimeout(async () => {
      try {
        const res = await this.api.post<any>('enrollment/search', { keyword: value.trim() });
        const taken = new Set(this.selected().map((s) => s.codstudent));
        this.results.set((res.data ?? []).filter((s: any) => !taken.has(s.codstudent)));
      } catch {
        this.results.set([]);
      }
    }, 300);
  }

  protected pick(s: any): void {
    if (this.mode() === 'single') this.student.set(s);
    else this.selected.update((list) => [...list, s]);
    this.search.set('');
    this.results.set([]);
  }

  protected unselect(s: any): void {
    this.selected.update((list) => list.filter((x) => x.codstudent !== s.codstudent));
  }

  protected toggleCourse(id: number): void {
    this.chosen.update((set) => {
      const next = new Set(set);
      next.has(id) ? next.delete(id) : next.add(id);
      return next;
    });
  }

  protected async save(): Promise<void> {
    if (!this.codperiod) return this.toast.warning('Seleccione el periodo');

    let path: string;
    let body: Record<string, unknown>;
    if (this.mode() === 'single') {
      if (!this.student()) return this.toast.warning('Seleccione un estudiante');
      if (!this.chosen().size) return this.toast.warning('Seleccione al menos un curso');
      path = `enrollment/store${this.editing() ? '/' + this.id() : ''}`;
      body = { codstudent: this.student().codstudent, codperiod: this.codperiod, codcourses: [...this.chosen()] };
    } else {
      if (!this.massiveCourse) return this.toast.warning('Seleccione el curso');
      if (!this.selected().length) return this.toast.warning('Agregue al menos un estudiante');
      path = 'enrollment/store-massive';
      body = { codcourse: this.massiveCourse, codperiod: this.codperiod, codstudents: this.selected().map((s) => s.codstudent) };
    }

    this.saving.set(true);
    try {
      const res = await this.api.post<any>(path, body);
      this.toast.success(res.message ?? 'Matrícula guardada');
      this.router.navigate(['/enrollment']);
    } catch (err) {
      this.toast.error(errorMessage(err, 'No se pudo guardar la matrícula'));
    } finally {
      this.saving.set(false);
    }
  }
}

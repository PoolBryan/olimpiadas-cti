import { Component, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';

import { ApiService } from '../../core/api.service';
import { AuthService } from '../../core/auth.service';
import { PageHeaderComponent } from '../../shared/page-header.component';

/** Módulos agrupados por curso (como course_module/list.blade). */
@Component({
  selector: 'app-course-module-list',
  imports: [FormsModule, RouterLink, PageHeaderComponent],
  template: `
    <app-page-header title="Módulos de curso" subtitle="Cada curso tiene su lista ordenada de módulos." [total]="totalModules()">
      <div class="relative">
        <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[18px] text-slate-400">search</span>
        <input class="form-input py-2 pl-9 text-xs" placeholder="Buscar curso o módulo..." [ngModel]="kw()" (ngModelChange)="kw.set($event)">
      </div>
      @if (canEdit()) {
        <a routerLink="form" class="btn btn-primary"><span class="material-symbols-outlined text-[18px]">add</span> Nuevo</a>
      }
    </app-page-header>

    @if (loading()) {
      <div class="card flex min-h-[200px] items-center justify-center text-slate-400">
        <span class="material-symbols-outlined animate-spin">progress_activity</span>
      </div>
    } @else if (!filtered().length) {
      <div class="card flex min-h-[200px] flex-col items-center justify-center gap-2 text-sm text-slate-400">
        <span class="material-symbols-outlined text-4xl">menu_book</span> No hay cursos activos.
      </div>
    } @else {
      <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        @for (c of filtered(); track c.codcourse) {
          <div class="card flex flex-col p-5">
            <div class="mb-3 flex items-start justify-between gap-2">
              <div>
                <h2 class="font-bold text-slate-800">{{ c.name }}</h2>
                <p class="text-xs text-slate-500">{{ c.course_modules?.length ?? 0 }} módulos</p>
              </div>
              @if (canEdit()) {
                <a class="btn-icon" [routerLink]="['form', c.codcourse]" title="Editar módulos">
                  <span class="material-symbols-outlined text-[20px]">edit</span>
                </a>
              }
            </div>
            <ol class="flex-1 space-y-1.5 text-sm">
              @for (m of sorted(c.course_modules); track m.codcourse_module) {
                <li class="flex items-center gap-2 rounded-lg bg-slate-50 px-3 py-1.5">
                  <span class="w-5 text-xs font-bold text-sky-700">{{ m.order }}</span>
                  <span class="flex-1 text-slate-700">{{ m.name }}</span>
                  @if (m.status === 'I') { <span class="badge bg-slate-200 text-slate-500">Inactivo</span> }
                </li>
              } @empty {
                <li class="text-xs text-slate-400">Sin módulos registrados.</li>
              }
            </ol>
          </div>
        }
      </div>
    }
  `,
})
export class CourseModuleListComponent {
  private api = inject(ApiService);
  private auth = inject(AuthService);

  protected courses = signal<any[]>([]);
  protected loading = signal(true);
  protected kw = signal('');

  protected canEdit = computed(() => this.auth.can('course_module', 'editar') || this.auth.can('course_module', 'crear'));
  protected totalModules = computed(() => this.courses().reduce((n, c) => n + (c.course_modules?.length ?? 0), 0));
  protected filtered = computed(() => {
    const k = this.kw().toLowerCase();
    if (!k) return this.courses();
    return this.courses().filter(
      (c) => c.name?.toLowerCase().includes(k) || (c.course_modules ?? []).some((m: any) => m.name?.toLowerCase().includes(k)),
    );
  });

  constructor() {
    this.api
      .view('course_module/list')
      .then((d) => this.courses.set(d['courses'] ?? []))
      .finally(() => this.loading.set(false));
  }

  protected sorted(mods: any[] | undefined): any[] {
    return [...(mods ?? [])].sort((a, b) => (a.order ?? 0) - (b.order ?? 0));
  }
}

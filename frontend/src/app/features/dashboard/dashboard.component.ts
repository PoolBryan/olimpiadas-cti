import { Component, computed, inject } from '@angular/core';
import { RouterLink } from '@angular/router';

import { AuthService, MenuNode } from '../../core/auth.service';

interface QuickAccess {
  codmodule: number;
  name: string;
  icon: string;
  /** Primer submódulo: a donde lleva "Abrir módulo" */
  path: string | null;
  children: MenuNode[];
}

/** Inicio: bienvenida y un acceso rápido por cada módulo padre del menú. */
@Component({
  selector: 'app-dashboard',
  imports: [RouterLink],
  template: `
    <!-- Bienvenida -->
    <header class="mb-8 pt-2">
      <h1 class="text-[26px] font-bold tracking-tight text-gray-900 md:text-[30px]">Bienvenido, {{ name() }}</h1>
      <p class="mt-1.5 text-[15px] text-gray-500">Gestiona las olimpiadas escolares, genera reportes y mucho más.</p>
    </header>

    <!-- Accesos rápidos -->
    <h2 class="mb-5 flex items-center gap-2.5 text-[13px] font-bold uppercase tracking-[0.08em] text-gray-800">
      <span class="h-4 w-[3px] rounded-full bg-cyan-500"></span>
      Accesos rápidos
    </h2>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
      @for (m of modules(); track m.codmodule) {
        <article class="group relative flex min-h-[210px] flex-col rounded-2xl border border-gray-200 bg-white p-6 transition duration-200 hover:-translate-y-0.5 hover:border-cyan-200 hover:shadow-[0_12px_32px_-12px_rgba(8,145,178,0.25)]">
          <span class="material-symbols-outlined absolute right-5 top-5 text-[22px] text-gray-300 transition duration-200 group-hover:-translate-y-0.5 group-hover:translate-x-0.5 group-hover:text-cyan-500">arrow_outward</span>

          <div class="flex h-12 w-12 items-center justify-center rounded-xl border border-cyan-100 bg-cyan-50 text-cyan-600 transition duration-200 group-hover:border-cyan-500 group-hover:bg-cyan-500 group-hover:text-white">
            <span class="material-symbols-outlined text-[22px]">{{ m.icon }}</span>
          </div>

          <h3 class="mt-5 text-[16px] font-semibold text-gray-900">{{ m.name }}</h3>
          <p class="mt-1 text-[13.5px] text-gray-400">{{ m.children.length }} {{ m.children.length === 1 ? 'submódulo disponible' : 'submódulos disponibles' }}</p>

          <a [routerLink]="m.path" class="mt-auto inline-flex items-center gap-1 self-start pt-4 text-[14px] font-semibold text-cyan-600 transition hover:text-cyan-700">
            Abrir módulo
            <span class="material-symbols-outlined text-[17px] transition-transform duration-200 group-hover:translate-x-1">arrow_forward</span>
          </a>
        </article>
      }

      <!-- Cambiar contraseña -->
      <article class="group relative flex min-h-[210px] flex-col rounded-2xl border border-gray-200 bg-white p-6 transition duration-200 hover:-translate-y-0.5 hover:border-cyan-200 hover:shadow-[0_12px_32px_-12px_rgba(8,145,178,0.25)]">
        <span class="material-symbols-outlined absolute right-5 top-5 text-[18px] text-gray-300 transition group-hover:text-cyan-500">arrow_outward</span>
        <div class="flex h-12 w-12 items-center justify-center rounded-xl border border-cyan-100 bg-cyan-50 text-cyan-600 transition duration-200 group-hover:border-cyan-500 group-hover:bg-cyan-500 group-hover:text-white">
          <span class="material-symbols-outlined text-[22px]">lock</span>
        </div>
        <h3 class="mt-5 text-[16px] font-semibold text-gray-900">Cambiar contraseña</h3>
        <p class="mt-1 text-[13.5px] text-gray-400">Mantén tu cuenta segura.</p>
        <a routerLink="/password" class="mt-auto inline-flex items-center gap-1 self-start pt-4 text-[14px] font-semibold text-cyan-600 transition hover:text-cyan-700">
          Cambiar ahora
          <span class="material-symbols-outlined text-[17px] transition-transform duration-200 group-hover:translate-x-1">arrow_forward</span>
        </a>
      </article>
    </div>

    @if (!modules().length) {
      <p class="mt-6 text-sm text-gray-400">Tu perfil todavía no tiene módulos asignados. Pide acceso al administrador.</p>
    }
  `,
})
export class DashboardComponent {
  protected auth = inject(AuthService);

  protected name = computed(() => this.auth.user()?.person?.firstname || this.auth.fullName());

  /** Un acceso por módulo padre; un módulo suelto (con ruta propia) cuenta como su propio destino. */
  protected modules = computed<QuickAccess[]>(() =>
    this.auth
      .menu()
      .map((m) => {
        const children = m.children ?? [];
        return {
          codmodule: m.codmodule,
          name: m.name,
          icon: m.icon || 'apps',
          path: children[0]?.path ?? m.path,
          children,
        };
      })
      .filter((m) => !!m.path),
  );
}

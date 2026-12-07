import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';

import { ApiService, errorMessage } from '../../core/api.service';
import { AuthService } from '../../core/auth.service';
import { PageHeaderComponent } from '../../shared/page-header.component';
import { ToastService } from '../../shared/toast.service';

const ACTIONS = ['ver', 'listar', 'crear', 'editar', 'eliminar'] as const;

interface ModuleGroup {
  key: string;
  label: string;
  perms: Partial<Record<(typeof ACTIONS)[number], any>>;
}

/** Matriz perfil × módulo × acción. Agrega con /store y quita con /destroy. */
@Component({
  selector: 'app-rol-permission',
  imports: [FormsModule, PageHeaderComponent],
  template: `
    <app-page-header title="Permisos de Rol" subtitle="Marque las acciones que cada perfil puede realizar en cada módulo.">
      <select class="form-input w-64 py-2 text-xs" [ngModel]="codprofile()" (ngModelChange)="selectProfile($event)">
        <option [ngValue]="null">— Seleccione un perfil —</option>
        @for (p of profiles(); track p.codprofile) { <option [ngValue]="p.codprofile">{{ p.name_large }}</option> }
      </select>
    </app-page-header>

    @if (!codprofile()) {
      <div class="card flex min-h-[220px] flex-col items-center justify-center gap-2 text-sm text-slate-400">
        <span class="material-symbols-outlined text-4xl">admin_panel_settings</span> Seleccione un perfil.
      </div>
    } @else if (loading()) {
      <div class="card flex min-h-[220px] items-center justify-center text-slate-400">
        <span class="material-symbols-outlined animate-spin">progress_activity</span>
      </div>
    } @else {
      <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 p-4">
          <div class="relative">
            <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[18px] text-slate-400">search</span>
            <input class="form-input py-2 pl-9 text-xs" placeholder="Filtrar módulos..." [ngModel]="filter()" (ngModelChange)="filter.set($event)">
          </div>
          <p class="text-xs text-slate-500">{{ checked().size }} permisos marcados · {{ changes() }} cambios</p>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead>
              <tr>
                <th class="table-th">Módulo</th>
                @for (a of actions; track a) {
                  <th class="table-th w-24 text-center capitalize">
                    <button class="capitalize hover:text-sky-700" title="Marcar/desmarcar columna" (click)="toggleColumn(a)">{{ a }}</button>
                  </th>
                }
              </tr>
            </thead>
            <tbody>
              @for (g of visibleGroups(); track g.key) {
                <tr class="border-t border-slate-100 hover:bg-slate-50">
                  <td class="table-td font-medium text-slate-700">{{ g.label }}</td>
                  @for (a of actions; track a) {
                    <td class="table-td text-center">
                      @if (g.perms[a]; as p) {
                        <input type="checkbox" class="h-4 w-4 cursor-pointer accent-sky-700" [title]="p.name"
                          [checked]="checked().has(p.codpermission)" (change)="toggle(p.codpermission)" [disabled]="!canEdit">
                      } @else {
                        <span class="text-slate-200">—</span>
                      }
                    </td>
                  }
                </tr>
              }
            </tbody>
          </table>
        </div>
        @if (canEdit) {
          <div class="flex justify-end gap-2 border-t border-slate-100 p-4">
            <button class="btn btn-secondary" (click)="reset()" [disabled]="!changes() || saving()">Deshacer</button>
            <button class="btn btn-primary" (click)="save()" [disabled]="!changes() || saving()">
              <span class="material-symbols-outlined text-[18px]" [class.animate-spin]="saving()">{{ saving() ? 'progress_activity' : 'save' }}</span>
              Guardar cambios
            </button>
          </div>
        }
      </div>
    }
  `,
})
export class RolPermissionComponent implements OnInit {
  private api = inject(ApiService);
  private auth = inject(AuthService);
  private toast = inject(ToastService);

  protected actions = ACTIONS;
  protected canEdit = this.auth.can('rolpermission', 'crear') || this.auth.can('rolpermission', 'eliminar');

  protected profiles = signal<any[]>([]);
  protected permissions = signal<any[]>([]);
  protected codprofile = signal<number | null>(null);
  /** codpermission → codprofile_permission de lo que ya está guardado */
  protected assigned = signal(new Map<number, number>());
  protected checked = signal(new Set<number>());
  protected filter = signal('');
  protected loading = signal(false);
  protected saving = signal(false);

  protected groups = computed<ModuleGroup[]>(() => {
    const map = new Map<string, ModuleGroup>();
    for (const p of this.permissions()) {
      const [first, ...rest] = String(p.name).trim().split(/\s+/);
      const action = first.toLowerCase() as (typeof ACTIONS)[number];
      const key = String(p.codmodule ?? rest.join(' '));
      const label = rest.join(' ') || p.name;
      const g: ModuleGroup = map.get(key) ?? { key, label, perms: {} };
      if ((ACTIONS as readonly string[]).includes(action)) g.perms[action] = p;
      map.set(key, g);
    }
    return [...map.values()].sort((a, b) => a.label.localeCompare(b.label, 'es'));
  });

  protected visibleGroups = computed(() => {
    const k = this.filter().toLowerCase();
    return k ? this.groups().filter((g) => g.label.toLowerCase().includes(k)) : this.groups();
  });

  protected changes = computed(() => {
    const a = this.assigned();
    const c = this.checked();
    let n = 0;
    c.forEach((id) => !a.has(id) && n++);
    a.forEach((_, id) => !c.has(id) && n++);
    return n;
  });

  ngOnInit(): void {
    this.api.view('rolpermission/form').then((d) => {
      this.profiles.set(d['profiles'] ?? []);
      this.permissions.set(d['permissions'] ?? []);
    });
  }

  protected async selectProfile(id: number | null): Promise<void> {
    if (this.changes() && !(await this.toast.confirm('Hay cambios sin guardar. ¿Cambiar de perfil?'))) return;
    this.codprofile.set(id);
    if (id) await this.loadAssigned();
  }

  private async loadAssigned(): Promise<void> {
    const id = this.codprofile();
    const profile = this.profiles().find((p) => p.codprofile === id);
    this.loading.set(true);
    try {
      const res = await this.api.records<any>('rolpermission', 0, 5000, profile?.name_large ?? null);
      const map = new Map<number, number>();
      (res.data ?? []).filter((r) => r.codprofile === id).forEach((r) => map.set(r.codpermission, r.codprofile_permission));
      this.assigned.set(map);
      this.checked.set(new Set(map.keys()));
    } catch (err) {
      this.toast.error(errorMessage(err));
    } finally {
      this.loading.set(false);
    }
  }

  protected toggle(codpermission: number): void {
    this.checked.update((s) => {
      const n = new Set(s);
      n.has(codpermission) ? n.delete(codpermission) : n.add(codpermission);
      return n;
    });
  }

  protected toggleColumn(action: (typeof ACTIONS)[number]): void {
    const ids = this.visibleGroups().map((g) => g.perms[action]?.codpermission).filter(Boolean) as number[];
    const allOn = ids.every((id) => this.checked().has(id));
    this.checked.update((s) => {
      const n = new Set(s);
      ids.forEach((id) => (allOn ? n.delete(id) : n.add(id)));
      return n;
    });
  }

  protected reset(): void {
    this.checked.set(new Set(this.assigned().keys()));
  }

  protected async save(): Promise<void> {
    const toAdd = [...this.checked()].filter((id) => !this.assigned().has(id));
    const toRemove = [...this.assigned()].filter(([id]) => !this.checked().has(id)).map(([, pivot]) => pivot);

    this.saving.set(true);
    try {
      for (const pivot of toRemove) await this.api.delete(`rolpermission/destroy/${pivot}`);
      if (toAdd.length) await this.api.post('rolpermission/store', { codprofile: this.codprofile(), codpermission: toAdd });
      this.toast.success('Permisos actualizados. Los usuarios verán los cambios al volver a iniciar sesión.');
      await this.loadAssigned();
    } catch (err) {
      this.toast.error(errorMessage(err, 'No se pudieron guardar los permisos'));
      await this.loadAssigned();
    } finally {
      this.saving.set(false);
    }
  }
}

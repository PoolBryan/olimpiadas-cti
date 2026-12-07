import { Component, computed, inject, input, signal } from '@angular/core';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';

import { ApiService, errorMessage } from '../../core/api.service';
import { AuthService } from '../../core/auth.service';
import { ToastService } from '../toast.service';
import { CrudConfig, ColumnDef, RowAction } from './crud.types';
import { DataTableComponent } from './data-table.component';
import { PaginationComponent } from './pagination.component';
import { PageHeaderComponent } from '../page-header.component';

/**
 * Listado genérico: búsqueda, paginación del servidor, editar/eliminar según permisos.
 * La configuración llega por route data { crud: CrudConfig } o por input.
 */
@Component({
  selector: 'app-crud-list',
  imports: [RouterLink, DataTableComponent, PaginationComponent, PageHeaderComponent],
  template: `
    <app-page-header [title]="cfg().title" [subtitle]="cfg().description ?? null" [total]="total()">
      @if (canCreate()) {
        <a [routerLink]="['form']" class="btn btn-primary">
          <span class="material-symbols-outlined text-[18px]">add</span> {{ cfg().createLabel ?? 'Nuevo registro' }}
        </a>
      }
      <ng-content select="[headerActions]" />
    </app-page-header>

    <div class="card overflow-hidden">
      <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="relative w-full sm:max-w-xs">
          <span class="material-symbols-outlined pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-[18px] text-slate-400">search</span>
          <input class="form-input pl-9" [placeholder]="cfg().searchPlaceholder ?? 'Buscar...'" [value]="keyword()"
            (input)="onSearch($any($event.target).value)">
        </div>
        <ng-content select="[filters]" />
      </div>

      @if (loading()) {
        <div class="flex min-h-[220px] items-center justify-center text-slate-400">
          <span class="material-symbols-outlined animate-spin">progress_activity</span>
        </div>
      } @else if (!rows().length) {
        <div class="flex min-h-[220px] flex-col items-center justify-center gap-2 text-slate-400">
          <span class="material-symbols-outlined text-[40px]">inventory_2</span>
          <p class="text-sm">No se encontraron registros</p>
        </div>
      } @else {
        <app-data-table [columns]="cfg().columns" [rows]="rows()" [actionsTpl]="hasRowActions() ? actions : null" (toggle)="onToggle($event)" />
        <app-pagination [page]="page()" [perPage]="perPage()" [total]="total()" (pageChange)="goTo($event)" />
      }
    </div>

    <ng-template #actions let-row>
      @for (a of visibleActions(row); track a.title) {
        <button class="btn-icon" [class.btn-icon-danger]="a.danger" [title]="a.title" (click)="runAction(a, row)">
          <span class="material-symbols-outlined text-[19px]">{{ a.icon }}</span>
        </button>
      }
      @if (canEdit()) {
        <a class="btn-icon" title="Editar" [routerLink]="['form', row[cfg().idKey]]">
          <span class="material-symbols-outlined text-[19px]">edit_square</span>
        </a>
      }
      @if (canDelete()) {
        <button class="btn-icon btn-icon-danger" title="Eliminar" (click)="remove(row)">
          <span class="material-symbols-outlined text-[19px]">delete</span>
        </button>
      }
    </ng-template>
  `,
})
export class CrudListComponent {
  private route = inject(ActivatedRoute);
  private router = inject(Router);
  private api = inject(ApiService);
  private auth = inject(AuthService);
  private toast = inject(ToastService);

  config = input<CrudConfig | null>(null);
  /** Filtros extra para /records; se evalúa en cada carga. */
  // Puede llegar undefined: con withComponentInputBinding el router asigna undefined
  // a los inputs que no vienen en la ruta, pisando el valor por defecto.
  params = input<(() => Record<string, any>) | undefined>(() => ({}));

  protected cfg = computed<CrudConfig>(() => this.config() ?? this.route.snapshot.data['crud']);
  protected perPage = computed(() => this.cfg().perPage ?? 10);

  protected rows = signal<any[]>([]);
  protected total = signal(0);
  protected page = signal(1);
  readonly keyword = signal('');
  protected loading = signal(true);

  protected canCreate = computed(() => !this.cfg().readonly && (!!this.cfg().fields || !!this.cfg().createLabel) && this.auth.can(this.cfg().module, 'crear'));
  protected canEdit = computed(() => !this.cfg().readonly && this.cfg().editable !== false && (!!this.cfg().fields || this.cfg().editable === true) && this.auth.can(this.cfg().module, 'editar'));
  protected canDelete = computed(() => !this.cfg().readonly && this.cfg().canDelete !== false && this.auth.can(this.cfg().module, 'eliminar'));
  protected hasRowActions = computed(() => this.canEdit() || this.canDelete() || !!this.cfg().rowActions?.length);

  private searchTimer?: ReturnType<typeof setTimeout>;
  private requestId = 0;

  constructor() {
    queueMicrotask(() => this.load());
  }

  /** Recarga desde la primera página (p. ej. al cambiar filtros). */
  reload(resetPage = true): void {
    if (resetPage) this.page.set(1);
    this.load();
  }

  protected async load(): Promise<void> {
    const id = ++this.requestId;
    this.loading.set(true);
    const from = (this.page() - 1) * this.perPage();
    try {
      const res = await this.api.records(this.cfg().module, from, from + this.perPage(), this.keyword(), this.params()?.() ?? {});
      if (id !== this.requestId) return;
      this.rows.set(res.data ?? []);
      this.total.set(res.total ?? 0);
    } catch (err) {
      if (id === this.requestId) this.toast.error(errorMessage(err, 'No se pudieron cargar los registros'));
    } finally {
      if (id === this.requestId) this.loading.set(false);
    }
  }

  protected onSearch(value: string): void {
    this.keyword.set(value);
    clearTimeout(this.searchTimer);
    this.searchTimer = setTimeout(() => {
      this.page.set(1);
      this.load();
    }, 350);
  }

  protected goTo(p: number): void {
    this.page.set(p);
    this.load();
  }

  protected visibleActions(row: any): RowAction[] {
    return (this.cfg().rowActions ?? []).filter(
      (a) => (!a.ability || this.auth.can(this.cfg().module, a.ability)) && (!a.visible || a.visible(row)),
    );
  }

  protected async runAction(action: RowAction, row: any): Promise<void> {
    await action.run(row, { reload: () => this.load(), api: this.api, toast: this.toast, router: this.router });
  }

  protected async onToggle({ row, column }: { row: any; column: ColumnDef }): Promise<void> {
    if (!this.auth.can(this.cfg().module, column.toggle?.action ?? 'editar')) {
      this.toast.error('No tiene permiso para modificar este registro.');
      return;
    }
    try {
      const res = await this.api.patch<{ message?: string }>(column.toggle!.path(row), column.toggle!.body?.(row) ?? {});
      this.toast.success(res.message ?? 'Actualizado');
      this.load();
    } catch (err) {
      this.toast.error(errorMessage(err));
    }
  }

  protected async remove(row: any): Promise<void> {
    if (!(await this.toast.confirmDelete())) return;
    const id = row[this.cfg().idKey];
    try {
      const res = await this.api.delete<{ success: boolean; message?: string }>(
        this.cfg().module + '/' + (this.cfg().destroyPath?.(id) ?? `destroy/${id}`),
      );
      if (res.success === false) throw { error: res };
      this.toast.success(res.message ?? 'Registro eliminado');
      if (this.rows().length === 1 && this.page() > 1) this.page.update((p) => p - 1);
      this.load();
    } catch (err) {
      this.toast.error(errorMessage(err, 'No se pudo eliminar'));
    }
  }
}

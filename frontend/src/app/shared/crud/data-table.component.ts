import { DatePipe, NgTemplateOutlet } from '@angular/common';
import { Component, TemplateRef, computed, input, output } from '@angular/core';

import { ColumnDef, getPath } from './crud.types';

/**
 * Tabla con el estilo del sistema (escritorio) y tarjetas (móvil).
 * Las acciones por fila se pasan como plantilla: [actionsTpl]="tpl" con contexto $implicit = fila.
 */
@Component({
  selector: 'app-data-table',
  imports: [DatePipe, NgTemplateOutlet],
  template: `
    <!-- Escritorio -->
    <div class="custom-scrollbar hidden overflow-x-auto md:block">
      <table class="w-full">
        <thead class="border-b border-slate-100 bg-slate-50/60">
          <tr>
            @for (c of columns(); track c.label) {
              <th class="table-th" [class]="c.class ?? ''">{{ c.label }}</th>
            }
            @if (actionsTpl()) {
              <th class="table-th text-center">Acciones</th>
            }
          </tr>
        </thead>
        <tbody>
          @for (row of rows(); track $index) {
            <tr class="border-b border-slate-100 transition-colors hover:bg-slate-50">
              @for (c of columns(); track c.label) {
                <td class="table-td" [class]="c.class ?? ''">
                  <ng-container *ngTemplateOutlet="cellTpl; context: { $implicit: row, c: c }" />
                </td>
              }
              @if (actionsTpl()) {
                <td class="px-5 py-3">
                  <div class="flex justify-center gap-1.5">
                    <ng-container *ngTemplateOutlet="actionsTpl()!; context: { $implicit: row }" />
                  </div>
                </td>
              }
            </tr>
          }
        </tbody>
      </table>
    </div>

    <!-- Móvil -->
    <div class="space-y-3 p-3 md:hidden">
      @for (row of rows(); track $index) {
        <div class="rounded-xl border border-slate-100 bg-white p-4 shadow-sm">
          <div class="flex items-start gap-3">
            @if (imageColumn(); as ic) {
              <img [src]="val(row, ic) || 'img/person.webp'" (error)="fallbackImg($event)"
                class="h-14 w-14 flex-shrink-0 rounded-xl border-2 border-slate-100 object-cover shadow-sm" alt="">
            }
            <div class="min-w-0 flex-1 space-y-1">
              @for (c of mobileColumns(); track c.label; let first = $first) {
                <div [class]="first ? 'text-sm font-semibold text-slate-800' : 'text-xs text-slate-500'">
                  @if (!first) { <span class="text-slate-400">{{ c.label }}: </span> }
                  <ng-container *ngTemplateOutlet="cellTpl; context: { $implicit: row, c: c }" />
                </div>
              }
            </div>
          </div>
          @if (actionsTpl()) {
            <div class="mt-3 flex justify-end gap-2 border-t border-slate-100 pt-3">
              <ng-container *ngTemplateOutlet="actionsTpl()!; context: { $implicit: row }" />
            </div>
          }
        </div>
      }
    </div>

    <ng-template #cellTpl let-row let-c="c">
      @switch (c.type) {
        @case ('image') {
          <img [src]="val(row, c) || 'img/person.webp'" (error)="fallbackImg($event)"
            class="h-11 w-11 rounded-md border-2 border-white object-cover shadow-sm" alt="">
        }
        @case ('badge') {
          @if (c.badge?.(row); as b) {
            <span class="badge" [class]="b.cls">{{ b.label }}</span>
          }
        }
        @case ('bool') {
          <span class="badge" [class]="val(row, c) ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'">
            {{ val(row, c) ? 'Sí' : 'No' }}
          </span>
        }
        @case ('toggle') {
          <button type="button" (click)="toggle.emit({ row, column: c })"
            class="relative inline-flex h-5 w-9 items-center rounded-full align-middle transition"
            [class]="c.toggle.checked(row) ? 'bg-emerald-500' : 'bg-slate-300'">
            <span class="inline-block h-4 w-4 rounded-full bg-white shadow transition"
              [style.transform]="c.toggle.checked(row) ? 'translateX(18px)' : 'translateX(2px)'"></span>
          </button>
        }
        @case ('date') { {{ val(row, c) ? (val(row, c) | date: 'dd/MM/yyyy') : '-' }} }
        @case ('datetime') { {{ val(row, c) ? (val(row, c) | date: 'dd/MM/yyyy HH:mm') : '-' }} }
        @default { {{ display(row, c) }} }
      }
    </ng-template>
  `,
})
export class DataTableComponent {
  columns = input.required<ColumnDef[]>();
  rows = input.required<any[]>();
  actionsTpl = input<TemplateRef<any> | null>(null);
  toggle = output<{ row: any; column: ColumnDef }>();

  protected imageColumn = computed(() => this.columns().find((c) => c.type === 'image') ?? null);
  protected mobileColumns = computed(() => this.columns().filter((c) => c.type !== 'image' && !c.hideMobile).slice(0, 4));

  protected val(row: any, c: ColumnDef): any {
    return c.value ? c.value(row) : getPath(row, c.key);
  }

  protected display(row: any, c: ColumnDef): string {
    const v = this.val(row, c);
    return v === null || v === undefined || v === '' ? '-' : String(v);
  }

  protected fallbackImg(ev: Event): void {
    const img = ev.target as HTMLImageElement;
    if (!img.src.endsWith('img/logo.png')) img.src = 'img/logo.png';
  }
}

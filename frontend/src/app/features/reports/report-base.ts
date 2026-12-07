import { Directive, OnInit, inject, signal, viewChild } from '@angular/core';

import { ApiService, errorMessage } from '../../core/api.service';
import { CrudListComponent } from '../../shared/crud/crud-list.component';
import { CrudConfig } from '../../shared/crud/crud.types';
import { ToastService } from '../../shared/toast.service';

/** Comportamiento común de los reportes por curso (filtros + exportar PDF/Excel). */
@Directive()
export abstract class CourseReportBase implements OnInit {
  protected api = inject(ApiService);
  protected toast = inject(ToastService);
  protected list = viewChild(CrudListComponent);

  protected abstract config: CrudConfig;
  protected courses = signal<any[]>([]);
  protected exporting = signal(false);
  protected codcourse: number | null = null;

  protected filters = (): Record<string, any> => ({ codcourse: this.codcourse });

  ngOnInit(): void {
    this.api.view(`${this.config.module}/list`).then((d) => this.courses.set(d['courses'] ?? []));
  }

  protected apply(): void {
    this.list()?.reload();
  }

  protected async export(type: 'pdf' | 'excel', extra: Record<string, any> = {}): Promise<void> {
    if (!this.codcourse) {
      this.toast.warning('Seleccione un curso para exportar');
      return;
    }
    this.exporting.set(true);
    try {
      await this.api.download(`${this.config.module}/export/${type}`, { ...this.filters(), keyword: this.list()?.keyword(), ...extra });
    } catch (err) {
      this.toast.error(errorMessage(err, 'No se pudo exportar'));
    } finally {
      this.exporting.set(false);
    }
  }
}

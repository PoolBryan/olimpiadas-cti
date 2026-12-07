import { Component } from '@angular/core';
import { FormsModule } from '@angular/forms';

import { errorMessage } from '../../core/api.service';
import { CrudListComponent } from '../../shared/crud/crud-list.component';
import { CrudConfig } from '../../shared/crud/crud.types';
import { RESULT_CONFIG, RESULT_LIST_TEMPLATE, ResultListComponent } from './result-list.component';

const SCHOLARSHIP_CONFIG: CrudConfig = {
  ...RESULT_CONFIG,
  module: 'scholarship_recipient',
  title: 'Becados',
  singular: 'becado',
  createLabel: undefined,
  editable: false,
  canDelete: false,
  rowActions: [
    {
      icon: 'picture_as_pdf',
      title: 'Constancia PDF',
      ability: 'listar',
      run: async (row, ctx) => {
        try {
          await ctx.api.download(`scholarship_recipient/export/pdf/${row.codresult}`);
        } catch (err) {
          ctx.toast.error(errorMessage(err, 'No se pudo generar el PDF'));
        }
      },
    },
  ],
};

/** Becados: mismo listado que resultados, solo BC / BM, con filtro por tipo de beca. */
@Component({
  selector: 'app-scholarship-list',
  imports: [FormsModule, CrudListComponent],
  template: RESULT_LIST_TEMPLATE,
})
export class ScholarshipListComponent extends ResultListComponent {
  protected override config = SCHOLARSHIP_CONFIG;
  protected override scholarshipMode = true;
}

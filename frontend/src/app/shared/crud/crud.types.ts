/**
 * Configuración declarativa de un módulo CRUD.
 * Cada módulo del backend expone: /records, /form/{id}, /store/{id}, /destroy/{id}.
 */

export interface BadgeValue {
  label: string;
  /** Clases Tailwind de fondo/texto, ej. 'bg-emerald-50 text-emerald-700' */
  cls: string;
}

export interface ColumnDef {
  label: string;
  /** Ruta de la propiedad, admite anidados: 'period.name' */
  key?: string;
  type?: 'text' | 'image' | 'badge' | 'date' | 'datetime' | 'bool' | 'toggle';
  value?: (row: any) => unknown;
  badge?: (row: any) => BadgeValue | null;
  /** Para type 'toggle': endpoint PATCH (recibe la fila) */
  toggle?: { path: (row: any) => string; body?: (row: any) => Record<string, unknown>; checked: (row: any) => boolean; action?: 'editar' | 'crear' };
  class?: string;
  /** Oculta la columna en pantallas pequeñas */
  hideMobile?: boolean;
}

export interface OptionSource {
  /** Clave en los datos que envía /form (ej. 'periods') */
  from: string;
  value: string;
  label: string | ((o: any) => string);
}

export interface FieldDef {
  name: string;
  label: string;
  type?: 'text' | 'number' | 'email' | 'password' | 'textarea' | 'select' | 'date' | 'checkbox' | 'image' | 'color';
  required?: boolean;
  placeholder?: string;
  hint?: string;
  /** Ocupa las dos columnas del formulario */
  full?: boolean;
  options?: OptionSource | { value: string | number; label: string }[];
  /** Valor inicial al crear */
  default?: unknown;
  /** Propiedad de la URL de imagen actual (para type 'image'), ej. 'logo_url' */
  previewKey?: string;
  /** Mostrar solo al crear / solo al editar */
  only?: 'create' | 'edit';
  step?: string;
  min?: number;
  max?: number;
  maxlength?: number;
}

export interface RowAction {
  icon: string;
  title: string;
  /** Acción requerida (permiso) */
  ability?: 'crear' | 'editar' | 'eliminar' | 'listar';
  run: (row: any, ctx: RowActionContext) => void | Promise<void>;
  visible?: (row: any) => boolean;
  danger?: boolean;
}

export interface RowActionContext {
  reload: () => void;
  api: import('../../core/api.service').ApiService;
  toast: import('../toast.service').ToastService;
  router: import('@angular/router').Router;
}

export interface CrudConfig {
  /** Prefijo del módulo en la API y en permisos (ej. 'school') */
  module: string;
  title: string;
  /** Nombre singular para el formulario (ej. 'Colegio') */
  singular: string;
  /** Clave primaria (ej. 'codschool') */
  idKey: string;
  columns: ColumnDef[];
  fields?: FieldDef[];
  /** Clave en los datos de /form que trae el registro (ej. 'school') */
  recordKey?: string;
  perPage?: number;
  searchPlaceholder?: string;
  /** Desactiva crear / editar / eliminar aunque haya permiso */
  readonly?: boolean;
  canDelete?: boolean;
  /** Ruta de eliminación (por defecto destroy/{id}) */
  destroyPath?: (id: number | string) => string;
  rowActions?: RowAction[];
  /** Texto descriptivo bajo el título */
  description?: string;
  /** Muestra el botón "nuevo" aunque no haya fields (pantalla de registro propia en ./form) */
  createLabel?: string;
  /** false = sin botón editar; true = botón editar hacia ./form/:id aunque no haya fields */
  editable?: boolean;
}

/** Lee una propiedad anidada: get(row, 'period.name') */
export function getPath(obj: any, path?: string): any {
  if (!path) return undefined;
  return path.split('.').reduce((acc, k) => (acc == null ? acc : acc[k]), obj);
}

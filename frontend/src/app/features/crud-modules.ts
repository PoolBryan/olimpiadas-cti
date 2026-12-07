import { errorMessage } from '../core/api.service';
import { BadgeValue, CrudConfig } from '../shared/crud/crud.types';

/* ───────── Helpers de presentación ───────── */

export const personName = (p: any): string =>
  p ? [p.firstname, p.lastname_father, p.lastname_mom].filter(Boolean).join(' ') : '-';

export const personLabel = (p: any): string =>
  p ? `${p.identify_number ?? ''} — ${[p.lastname_father, p.lastname_mom].filter(Boolean).join(' ')}, ${p.firstname ?? ''}` : '-';

const activeBadge = (active: boolean, on = 'Activo', off = 'Inactivo'): BadgeValue =>
  active ? { label: on, cls: 'bg-emerald-50 text-emerald-700' } : { label: off, cls: 'bg-slate-100 text-slate-500' };

const statusOptions = [
  { value: 'A', label: 'Activo' },
  { value: 'I', label: 'Inactivo' },
];

/* ───────── Olimpiadas ───────── */

export const PERIOD: CrudConfig = {
  module: 'period', title: 'Periodos académicos', singular: 'periodo', idKey: 'codperiod', recordKey: 'period',
  description: 'Solo un periodo puede estar activo a la vez.',
  columns: [
    { label: 'Nombre', key: 'name', class: 'font-semibold' },
    { label: 'Inicio', key: 'start_date', type: 'date' },
    { label: 'Fin', key: 'end_date', type: 'date' },
    { label: 'Estado', type: 'badge', badge: (r) => activeBadge(!!r.is_active) },
  ],
  fields: [
    { name: 'name', label: 'Nombre', required: true, placeholder: 'Ej. 2026', full: true },
    { name: 'start_date', label: 'Fecha de inicio', type: 'date', required: true },
    { name: 'end_date', label: 'Fecha de fin', type: 'date', required: true },
    { name: 'is_active', label: 'Periodo activo', type: 'checkbox', default: false },
  ],
};

export const OLYMPIC: CrudConfig = {
  module: 'olympic', title: 'Olimpiadas', singular: 'olimpiada', idKey: 'codolympic', recordKey: 'olympic',
  columns: [
    { label: 'Nombre', key: 'name', class: 'font-semibold' },
    { label: 'Periodo', key: 'period.name' },
    {
      label: 'Tipo', type: 'badge',
      badge: (r) => (r.type === 'universitaria'
        ? { label: 'Universitaria', cls: 'bg-violet-50 text-violet-700' }
        : { label: 'Escolar', cls: 'bg-sky-50 text-sky-700' }),
    },
    { label: 'Registro', key: 'created_at', type: 'date', hideMobile: true },
  ],
  fields: [
    { name: 'name', label: 'Nombre', required: true, full: true },
    { name: 'codperiod', label: 'Periodo', type: 'select', required: true, options: { from: 'periods', value: 'codperiod', label: 'name' } },
    {
      name: 'type', label: 'Tipo', type: 'select', required: true, default: 'escolar',
      options: [{ value: 'escolar', label: 'Escolar' }, { value: 'universitaria', label: 'Universitaria' }],
    },
  ],
};

export const SCHOOL: CrudConfig = {
  module: 'school', title: 'Colegios Educativos', singular: 'colegio', idKey: 'codschool', recordKey: 'school',
  searchPlaceholder: 'Buscar colegio...',
  columns: [
    { label: 'Logo', key: 'logo_url', type: 'image' },
    { label: 'Nombre', key: 'name', class: 'font-semibold' },
    { label: 'Director(a)', key: 'director' },
    { label: 'Subdirector(a)', key: 'sudirector', hideMobile: true },
    {
      label: 'Resultados públicos', type: 'toggle',
      toggle: { path: (r) => `school/toggle-show-result/${r.codschool}`, body: (r) => ({ show_result: !r.show_result }), checked: (r) => !!r.show_result },
    },
  ],
  fields: [
    { name: 'name', label: 'Nombre del colegio', required: true, full: true },
    { name: 'director', label: 'Director(a)', required: true },
    { name: 'sudirector', label: 'Subdirector(a)', required: true },
    { name: 'web_api', label: 'Web / API del colegio', required: true, full: true, placeholder: 'https://...' },
    { name: 'description', label: 'Descripción', type: 'textarea' },
    { name: 'logo', label: 'Logo', type: 'image', previewKey: 'logo_url' },
  ],
};

export const OLYMPIC_SCHOOL: CrudConfig = {
  module: 'olympic_school', title: 'Colegios por Olimpiada', singular: 'colegio en olimpiada', idKey: 'codolympic_school', recordKey: 'olympic_school',
  columns: [
    { label: 'Olimpiada', key: 'olympic.name', class: 'font-semibold' },
    { label: 'Colegio', key: 'school.name' },
  ],
  fields: [
    { name: 'codolympic', label: 'Olimpiada', type: 'select', required: true, full: true, options: { from: 'olympics', value: 'codolympic', label: 'name' } },
    { name: 'codschool', label: 'Colegio', type: 'select', required: true, full: true, options: { from: 'schools', value: 'codschool', label: 'name' } },
  ],
};

export const STUDENT: CrudConfig = {
  module: 'student', title: 'Estudiantes', singular: 'estudiante', idKey: 'codstudent', recordKey: 'students',
  searchPlaceholder: 'Buscar por DNI o nombre...',
  columns: [
    { label: 'Foto', key: 'person.photo_url', type: 'image' },
    { label: 'Estudiante', value: (r) => personName(r.person), class: 'font-semibold' },
    { label: 'DNI', key: 'person.identify_number' },
    { label: 'Colegio', key: 'school.name' },
    { label: 'Celular', key: 'person.phone', hideMobile: true },
  ],
  fields: [
    { name: 'codperson', label: 'Persona', type: 'select', required: true, full: true, options: { from: 'persons', value: 'codperson', label: personLabel }, hint: 'Si no aparece, regístrela primero en Sistemas › Personas.' },
    { name: 'codschool', label: 'Colegio', type: 'select', required: true, full: true, options: { from: 'schools', value: 'codschool', label: 'name' } },
  ],
};

export const CAREER: CrudConfig = {
  module: 'career', title: 'Carreras', singular: 'carrera', idKey: 'codcareer', recordKey: 'career',
  columns: [
    { label: 'Nombre', key: 'name_large', class: 'font-semibold' },
    { label: 'Abreviatura', key: 'name_short' },
    { label: 'Estado', type: 'badge', badge: (r) => activeBadge(r.status === 'A') },
  ],
  fields: [
    { name: 'name_large', label: 'Nombre', required: true, full: true },
    { name: 'name_short', label: 'Abreviatura' },
    { name: 'status', label: 'Estado', type: 'select', default: 'A', options: statusOptions },
  ],
};

export const CYCLE: CrudConfig = {
  module: 'cycle', title: 'Ciclos', singular: 'ciclo', idKey: 'codcycle', recordKey: 'cycle',
  columns: [
    { label: 'Nombre', key: 'name_large', class: 'font-semibold' },
    { label: 'Abreviatura', key: 'name_short' },
    { label: 'Orden', key: 'order' },
  ],
  fields: [
    { name: 'name_large', label: 'Nombre', required: true, full: true, placeholder: 'Ej. I Ciclo' },
    { name: 'name_short', label: 'Abreviatura', placeholder: 'Ej. I' },
    { name: 'order', label: 'Orden', type: 'number', min: 0, default: 0 },
  ],
};

export const UNIVERSITY: CrudConfig = {
  module: 'university', title: 'Universidades', singular: 'universidad', idKey: 'coduniversity', recordKey: 'university',
  columns: [
    { label: 'Logo', key: 'logo_url', type: 'image' },
    { label: 'Nombre', key: 'name', class: 'font-semibold' },
    { label: 'Rector / Director', key: 'director' },
  ],
  fields: [
    { name: 'name', label: 'Nombre', required: true, full: true },
    { name: 'director', label: 'Rector / Director', full: true },
    { name: 'description', label: 'Descripción', type: 'textarea' },
    { name: 'logo', label: 'Logo', type: 'image', previewKey: 'logo_url' },
  ],
};

/* ───────── Cursos ───────── */

export const COURSE: CrudConfig = {
  module: 'course', title: 'Cursos', singular: 'curso', idKey: 'codcourse', recordKey: 'course',
  destroyPath: (id) => `destroy/${id}`,
  columns: [
    { label: 'Código', key: 'code', class: 'font-semibold' },
    { label: 'Curso', key: 'name' },
    { label: 'Nivel', key: 'level.name_large' },
    {
      label: 'Activo', type: 'toggle',
      toggle: { path: (r) => `course/toggle-show-active/${r.codcourse}`, body: (r) => ({ show_result: r.status !== 'A' }), checked: (r) => r.status === 'A' },
    },
  ],
  fields: [
    { name: 'name', label: 'Nombre del curso', required: true, full: true },
    { name: 'code', label: 'Código', required: true, maxlength: 10, hint: 'Código usado por la sincronización de matrículas.' },
    { name: 'codlevel', label: 'Nivel', type: 'select', required: true, options: { from: 'levels', value: 'codlevel', label: 'name_large' } },
    { name: 'wallpaper', label: 'Imagen de portada (URL)', full: true, placeholder: 'https://...' },
  ],
};

/* ───────── Sistemas ───────── */

export const PERSON: CrudConfig = {
  module: 'person', title: 'Personas', singular: 'persona', idKey: 'codperson', recordKey: 'person',
  searchPlaceholder: 'Buscar por DNI o nombre...',
  columns: [
    { label: 'Foto', key: 'photo_url', type: 'image' },
    { label: 'Nombre', value: (r) => personName(r), class: 'font-semibold' },
    { label: 'DNI', key: 'identify_number' },
    { label: 'Celular', key: 'phone' },
    {
      label: 'Género', type: 'badge', hideMobile: true,
      badge: (r) => (Number(r.codgender) === 1
        ? { label: 'Masculino', cls: 'bg-blue-50 text-blue-700' }
        : Number(r.codgender) === 2
          ? { label: 'Femenino', cls: 'bg-pink-50 text-pink-700' }
          : { label: 'No especificado', cls: 'bg-slate-100 text-slate-500' }),
    },
  ],
  fields: [
    { name: 'codtd_identify', label: 'Tipo de documento', type: 'select', required: true, default: 1, options: { from: 'documentTypes', value: 'codtd_identify', label: 'name_short' } },
    { name: 'identify_number', label: 'N° de documento', required: true, maxlength: 12 },
    { name: 'firstname', label: 'Nombres', required: true, full: true },
    { name: 'lastname_father', label: 'Apellido paterno', required: true },
    { name: 'lastname_mom', label: 'Apellido materno', required: true },
    { name: 'codgender', label: 'Género', type: 'select', options: { from: 'genders', value: 'codgender', label: 'name_large' } },
    { name: 'codcivil_status', label: 'Estado civil', type: 'select', options: { from: 'civilStatuses', value: 'codcivil_status', label: 'name_large' } },
    { name: 'birthday', label: 'Fecha de nacimiento', type: 'date' },
    { name: 'phone', label: 'Celular', maxlength: 20 },
    { name: 'email', label: 'Correo electrónico', type: 'email', full: true },
    { name: 'address', label: 'Dirección', full: true },
    { name: 'department', label: 'Departamento' },
    { name: 'province', label: 'Provincia' },
    { name: 'district', label: 'Distrito' },
    { name: 'photo', label: 'Foto', type: 'image', previewKey: 'photo_url' },
  ],
};

export const ROLE: CrudConfig = {
  module: 'role', title: 'Roles', singular: 'rol', idKey: 'codprofile', recordKey: 'profile',
  columns: [
    { label: 'Nombre', key: 'name_large', class: 'font-semibold' },
    { label: 'Abreviatura', key: 'name_short' },
    { label: 'Registro', key: 'created_at', type: 'date' },
  ],
  fields: [
    { name: 'name_large', label: 'Nombre', required: true, full: true },
    { name: 'name_short', label: 'Abreviatura', required: true },
  ],
};

export const MODULE: CrudConfig = {
  module: 'module', title: 'Módulos', singular: 'módulo', idKey: 'codmodule', recordKey: 'modules',
  description: 'Menú del sistema. La ruta de un módulo hoja debe terminar en ".list" (ej. school.list).',
  columns: [
    { label: 'Icono', key: 'icon', class: 'font-mono' },
    { label: 'Nombre', key: 'name_large', class: 'font-semibold' },
    { label: 'Padre', key: 'parent.name_large' },
    { label: 'Ruta', key: 'route', class: 'font-mono' },
    { label: 'Orden', key: 'order' },
  ],
  fields: [
    { name: 'name_large', label: 'Nombre', required: true },
    { name: 'name_short', label: 'Nombre corto', required: true },
    { name: 'codmodule_parent', label: 'Módulo padre', type: 'select', options: { from: 'modules_father', value: 'codmodule', label: 'name_large' }, hint: 'Vacío = módulo principal.' },
    { name: 'order', label: 'Orden', type: 'number', min: 0 },
    { name: 'route', label: 'Ruta', placeholder: 'ej. school.list' },
    { name: 'icon', label: 'Icono (Material Symbols)', placeholder: 'ej. school' },
  ],
};

export const PERMISSION: CrudConfig = {
  module: 'permission', title: 'Permisos', singular: 'permiso', idKey: 'codpermission', recordKey: 'permissions',
  description: 'El nombre debe empezar por la acción: listar, crear, editar o eliminar.',
  columns: [
    { label: 'Permiso', key: 'name', class: 'font-semibold' },
    { label: 'Módulo', key: 'module.name_large' },
    { label: 'Grupo', key: 'module.parent.name_large' },
    { label: 'Descripción', key: 'description', hideMobile: true },
  ],
  fields: [
    { name: 'codmodule', label: 'Módulo', type: 'select', required: true, full: true, options: { from: 'modules', value: 'codmodule', label: 'name_large' } },
    { name: 'name', label: 'Nombre', required: true, placeholder: 'ej. listar colegios' },
    { name: 'description', label: 'Descripción' },
  ],
};

export const USER_COURSE: CrudConfig = {
  module: 'user_course', title: 'Usuario por curso', singular: 'asignación', idKey: 'coduser_course', recordKey: 'user_course',
  description: 'Docentes responsables de cada curso (toman asistencia y notas).',
  columns: [
    { label: 'Usuario', value: (r) => personName(r.user?.person), class: 'font-semibold' },
    { label: 'Username', key: 'user.username' },
    { label: 'Curso', value: (r) => `${r.course?.code ?? ''} — ${r.course?.name ?? ''}` },
  ],
  fields: [
    { name: 'coduser', label: 'Usuario', type: 'select', required: true, full: true, options: { from: 'users', value: 'coduser', label: (u) => `${u.username} — ${personName(u.person)}` } },
    { name: 'codcourse', label: 'Curso', type: 'select', required: true, full: true, options: { from: 'courses', value: 'codcourse', label: (c) => `${c.code ?? ''} — ${c.name}` } },
  ],
};

export const AUDIT_LOG: CrudConfig = {
  module: 'audit_log', title: 'Logs de Auditoría', singular: 'registro', idKey: 'codaudit_log', readonly: true, perPage: 15,
  columns: [
    { label: 'Fecha', key: 'created_at', type: 'datetime' },
    { label: 'Usuario', value: (r) => r.user?.username ?? '-' },
    {
      label: 'Acción', type: 'badge',
      badge: (r) => ({
        label: r.action,
        cls: ({ CREATE: 'bg-emerald-50 text-emerald-700', UPDATE: 'bg-sky-50 text-sky-700', DELETE: 'bg-red-50 text-red-700', LOGIN: 'bg-violet-50 text-violet-700' } as any)[r.action] ?? 'bg-slate-100 text-slate-600',
      }),
    },
    { label: 'Entidad', value: (r) => (r.entity_type ? `${r.entity_type} #${r.entity_id ?? ''}` : '-') },
    { label: 'Descripción', key: 'description', hideMobile: true },
    { label: 'IP', key: 'ip_address', hideMobile: true },
  ],
};

export const USER: CrudConfig = {
  module: 'user', title: 'Usuarios', singular: 'usuario', idKey: 'coduser', recordKey: 'user',
  columns: [
    { label: 'Foto', key: 'person.photo_url', type: 'image' },
    { label: 'Nombre', value: (r) => personName(r.person), class: 'font-semibold' },
    { label: 'Usuario', key: 'username' },
    { label: 'Perfil', key: 'profile.name_large' },
    {
      label: 'Activo', type: 'toggle',
      toggle: { path: (r) => `user/toggle-active/${r.coduser}`, body: (r) => ({ is_active: r.is_active !== 'Y' }), checked: (r) => r.is_active === 'Y' },
    },
  ],
  fields: [
    { name: 'codperson', label: 'Persona', type: 'select', required: true, full: true, options: { from: 'persons', value: 'codperson', label: personLabel } },
    { name: 'codprofile', label: 'Perfil', type: 'select', required: true, options: { from: 'profiles', value: 'codprofile', label: 'name_large' } },
    { name: 'username', label: 'Usuario', required: true, maxlength: 50 },
    { name: 'password', label: 'Contraseña', type: 'password', hint: 'Al editar, déjela vacía para mantener la actual. El usuario deberá cambiarla al ingresar.' },
  ],
  rowActions: [
    {
      icon: 'lock_reset', title: 'Restablecer contraseña (queda igual al DNI)', ability: 'editar',
      run: async (row, { api, toast }) => {
        if (!(await toast.confirm({ title: 'Restablecer contraseña', message: `La contraseña de ${row.username} será su número de DNI y deberá cambiarla al ingresar.` }))) return;
        try {
          const res = await api.post<{ message: string }>(`user/reset/${row.coduser}`);
          toast.success(res.message);
        } catch (err) {
          toast.error(errorMessage(err));
        }
      },
    },
    {
      icon: 'badge', title: 'Generar carné', ability: 'editar',
      run: async (row, { api, toast, reload }) => {
        try {
          const res = await api.post<{ message?: string; carnet_url?: string }>(`user/carnet/generate/${row.coduser}`);
          toast.success(res.message ?? 'Carné generado');
          reload();
        } catch (err) {
          toast.error(errorMessage(err));
        }
      },
    },
    {
      icon: 'picture_as_pdf', title: 'Ver carné', visible: (r) => !!r.carnet_url,
      run: (row) => {
        window.open(row.carnet_url, '_blank');
      },
    },
  ],
};

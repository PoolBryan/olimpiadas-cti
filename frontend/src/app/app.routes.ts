import { Routes } from '@angular/router';

import { abilityGuard, authGuard, guestGuard } from './core/guards';
import * as M from './features/crud-modules';
import { CrudConfig } from './shared/crud/crud.types';

const list = () => import('./shared/crud/crud-list.component').then((m) => m.CrudListComponent);
const form = () => import('./shared/crud/crud-form.component').then((m) => m.CrudFormComponent);

/** Rutas estándar de un módulo CRUD: /{modulo}, /{modulo}/form, /{modulo}/form/:id */
function crud(cfg: CrudConfig): Routes {
  const data = { crud: cfg, module: cfg.module, title: cfg.title };
  return [
    {
      path: cfg.module,
      data,
      children: [
        { path: '', loadComponent: list, canActivate: [abilityGuard] },
        ...(cfg.fields
          ? [
              { path: 'form', loadComponent: form, canActivate: [abilityGuard], data: { form: true } },
              { path: 'form/:id', loadComponent: form, canActivate: [abilityGuard], data: { form: true } },
            ]
          : []),
      ],
    },
  ];
}

export const routes: Routes = [
  { path: 'login', canActivate: [guestGuard], loadComponent: () => import('./features/auth/login.component').then((m) => m.LoginComponent) },
  { path: 'guest/upload-photo', data: { title: 'Subir foto' }, loadComponent: () => import('./features/guest/upload-photo.component').then((m) => m.UploadPhotoComponent) },
  {
    path: '',
    canActivate: [authGuard],
    loadComponent: () => import('./layout/shell.component').then((m) => m.ShellComponent),
    children: [
      { path: '', pathMatch: 'full', data: { title: 'Dashboard' }, loadComponent: () => import('./features/dashboard/dashboard.component').then((m) => m.DashboardComponent) },
      { path: 'password', data: { title: 'Cambiar contraseña' }, loadComponent: () => import('./features/auth/change-password.component').then((m) => m.ChangePasswordComponent) },

      // Olimpiadas escolares (+ Operaciones › Olimpiadas)
      ...crud(M.PERIOD),
      ...crud(M.OLYMPIC),
      ...crud(M.SCHOOL),
      ...crud(M.OLYMPIC_SCHOOL),
      ...crud(M.STUDENT),
      {
        path: 'result', data: { module: 'result', title: 'Resultados' },
        children: [
          { path: '', canActivate: [abilityGuard], loadComponent: () => import('./features/result/result-list.component').then((m) => m.ResultListComponent) },
          { path: 'form', canActivate: [abilityGuard], data: { form: true }, loadComponent: () => import('./features/result/result-form.component').then((m) => m.ResultFormComponent) },
        ],
      },
      {
        path: 'scholarship_recipient', data: { module: 'scholarship_recipient', title: 'Becados' }, canActivate: [abilityGuard],
        loadComponent: () => import('./features/result/scholarship-list.component').then((m) => m.ScholarshipListComponent),
      },

      // Olimpiadas universitarias
      ...crud(M.CAREER),
      ...crud(M.CYCLE),
      ...crud(M.UNIVERSITY),
      {
        path: 'university_result', data: { module: 'university_result', title: 'Resultados Universitarios' },
        children: [
          { path: '', canActivate: [abilityGuard], loadComponent: () => import('./features/university-result/university-result-list.component').then((m) => m.UniversityResultListComponent) },
          { path: 'form', canActivate: [abilityGuard], data: { form: true }, loadComponent: () => import('./features/university-result/university-result-form.component').then((m) => m.UniversityResultFormComponent) },
        ],
      },

      // Cursos
      ...crud(M.COURSE),
      {
        path: 'course_module', data: { module: 'course_module', title: 'Módulos de curso' },
        children: [
          { path: '', canActivate: [abilityGuard], loadComponent: () => import('./features/course/course-module-list.component').then((m) => m.CourseModuleListComponent) },
          { path: 'form', canActivate: [abilityGuard], data: { form: true }, loadComponent: () => import('./features/course/course-module-form.component').then((m) => m.CourseModuleFormComponent) },
          { path: 'form/:id', canActivate: [abilityGuard], data: { form: true }, loadComponent: () => import('./features/course/course-module-form.component').then((m) => m.CourseModuleFormComponent) },
        ],
      },
      {
        path: 'enrollment', data: { module: 'enrollment', title: 'Matrículas' },
        children: [
          { path: '', canActivate: [abilityGuard], loadComponent: () => import('./features/enrollment/enrollment-list.component').then((m) => m.EnrollmentListComponent) },
          { path: 'form', canActivate: [abilityGuard], data: { form: true }, loadComponent: () => import('./features/enrollment/enrollment-form.component').then((m) => m.EnrollmentFormComponent) },
          { path: 'form/:id', canActivate: [abilityGuard], data: { form: true }, loadComponent: () => import('./features/enrollment/enrollment-form.component').then((m) => m.EnrollmentFormComponent) },
        ],
      },

      // Académico: asistencia y notas
      {
        path: 'assistance', data: { module: 'assistance', title: 'Asistencias' },
        children: [
          { path: '', canActivate: [abilityGuard], loadComponent: () => import('./features/assistance/assistance-list.component').then((m) => m.AssistanceListComponent) },
          { path: 'take', data: { title: 'Tomar asistencia' }, loadComponent: () => import('./features/assistance/assistance-take.component').then((m) => m.AssistanceTakeComponent) },
          { path: 'manual', data: { title: 'Asistencia manual' }, loadComponent: () => import('./features/assistance/assistance-manual.component').then((m) => m.AssistanceManualComponent) },
        ],
      },
      { path: 'note/take', data: { title: 'Registro de notas' }, loadComponent: () => import('./features/note/note-take.component').then((m) => m.NoteTakeComponent) },
      { path: 'course_report', data: { module: 'course_report', title: 'Generar informe' }, canActivate: [abilityGuard], loadComponent: () => import('./features/reports/course-report.component').then((m) => m.CourseReportComponent) },

      // Reportes
      { path: 'assistance_report', data: { module: 'assistance_report', title: 'Asistencia General' }, canActivate: [abilityGuard], loadComponent: () => import('./features/reports/assistance-report.component').then((m) => m.AssistanceReportComponent) },
      { path: 'note_report', data: { module: 'note_report', title: 'Notas General' }, canActivate: [abilityGuard], loadComponent: () => import('./features/reports/note-report.component').then((m) => m.NoteReportComponent) },

      // Seguridad
      ...crud(M.PERSON),
      ...crud(M.ROLE),
      ...crud(M.MODULE),
      ...crud(M.PERMISSION),
      {
        path: 'rolpermission', data: { module: 'rolpermission', title: 'Permisos de Rol' },
        children: [
          { path: '', canActivate: [abilityGuard], loadComponent: () => import('./features/security/rol-permission.component').then((m) => m.RolPermissionComponent) },
        ],
      },
      ...crud(M.USER),
      ...crud(M.USER_COURSE),
      ...crud(M.AUDIT_LOG),
    ],
  },
  { path: '**', redirectTo: '' },
];

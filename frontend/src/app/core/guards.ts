import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';

import { Action, AuthService } from './auth.service';
import { ToastService } from '../shared/toast.service';

/** Requiere sesión. Si debe cambiar la contraseña, lo envía a /password. */
export const authGuard: CanActivateFn = async (_route, state) => {
  const auth = inject(AuthService);
  const router = inject(Router);

  if (!(await auth.ensureSession())) {
    return router.createUrlTree(['/login'], { queryParams: { returnUrl: state.url } });
  }
  if (auth.user()?.must_change_password && !state.url.startsWith('/password')) {
    return router.createUrlTree(['/password']);
  }
  return true;
};

/** Solo para invitados (login). */
export const guestGuard: CanActivateFn = async () => {
  const auth = inject(AuthService);
  return (await auth.ensureSession()) ? inject(Router).createUrlTree(['/']) : true;
};

/**
 * Requiere permiso sobre el módulo. Usa route.data.module y route.data.action
 * (por defecto 'listar'); en formularios con :id la acción es 'editar', sin id 'crear'.
 */
export const abilityGuard: CanActivateFn = (route) => {
  const auth = inject(AuthService);
  const module: string = route.data['module'] ?? route.parent?.data['module'];
  let action: Action = route.data['action'] ?? 'listar';
  if (route.data['form']) action = route.paramMap.get('id') ? 'editar' : 'crear';

  if (!module || auth.can(module, action)) return true;

  inject(ToastService).error(`No tiene permiso para ${action} en este módulo.`);
  return inject(Router).createUrlTree(['/']);
};

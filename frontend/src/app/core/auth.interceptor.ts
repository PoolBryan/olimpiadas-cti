import { HttpErrorResponse, HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { Router } from '@angular/router';
import { catchError, throwError } from 'rxjs';

import { API_BASE } from './api.service';
import { AuthService } from './auth.service';

/** Agrega el token Bearer y maneja sesiones expiradas / cambio de contraseña obligatorio. */
export const authInterceptor: HttpInterceptorFn = (req, next) => {
  const auth = inject(AuthService);
  const router = inject(Router);

  if (!req.url.startsWith(API_BASE)) return next(req);

  const token = auth.token();
  const request = req.clone({
    setHeaders: {
      Accept: 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
    },
  });

  return next(request).pipe(
    catchError((err: HttpErrorResponse) => {
      if (err.status === 401 && !req.url.endsWith('/auth/login')) {
        auth.clear();
        router.navigate(['/login'], { queryParams: { returnUrl: router.url } });
      }
      if (err.status === 403 && err.error?.code === 'must_change_password') {
        router.navigateByUrl('/password');
      }
      return throwError(() => err);
    }),
  );
};

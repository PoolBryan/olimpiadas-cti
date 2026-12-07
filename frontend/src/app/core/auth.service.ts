import { HttpClient } from '@angular/common/http';
import { Injectable, computed, inject, signal } from '@angular/core';
import { Router } from '@angular/router';
import { firstValueFrom } from 'rxjs';

import { API_BASE } from './api.service';

export interface MenuNode {
  codmodule: number;
  name: string;
  icon: string | null;
  route: string | null;
  path: string | null;
  children?: MenuNode[];
}

export interface SessionUser {
  coduser: number;
  username: string;
  is_super: boolean;
  must_change_password: boolean;
  profile: { codprofile: number; name_large: string; name_short: string } | null;
  person: {
    codperson: number;
    firstname: string;
    lastname_father: string;
    lastname_mom: string;
    identify_number: string;
    email: string | null;
    phone: string | null;
    photo_url: string;
    codgender: number | null;
  } | null;
}

interface SessionPayload {
  user: SessionUser;
  menu: MenuNode[];
  abilities: Record<string, string[]>;
  server: { timezone: string; time: string; app_name: string };
}

export type Action = 'listar' | 'crear' | 'editar' | 'eliminar';

const TOKEN_KEY = 'olimpiadas.token';

@Injectable({ providedIn: 'root' })
export class AuthService {
  private http = inject(HttpClient);
  private router = inject(Router);

  readonly token = signal<string | null>(localStorage.getItem(TOKEN_KEY));
  readonly user = signal<SessionUser | null>(null);
  readonly menu = signal<MenuNode[]>([]);
  readonly abilities = signal<Record<string, string[]>>({});
  readonly timezone = signal('America/Lima');
  /** Diferencia (ms) entre el reloj del servidor y el del navegador. */
  readonly serverOffset = signal(0);

  readonly isLoggedIn = computed(() => !!this.token() && !!this.user());
  readonly fullName = computed(() => {
    const p = this.user()?.person;
    return p ? `${p.firstname} ${p.lastname_father ?? ''}`.trim() : (this.user()?.username ?? '');
  });

  private loading: Promise<boolean> | null = null;

  async login(username: string, password: string): Promise<SessionUser> {
    const res = await firstValueFrom(
      this.http.post<SessionPayload & { token: string }>(`${API_BASE}/auth/login`, { username, password }),
    );
    this.setToken(res.token);
    this.apply(res);
    return res.user;
  }

  /** Carga la sesión desde el token guardado (una sola vez por arranque). */
  ensureSession(): Promise<boolean> {
    if (this.user()) return Promise.resolve(true);
    if (!this.token()) return Promise.resolve(false);
    this.loading ??= firstValueFrom(this.http.get<SessionPayload>(`${API_BASE}/auth/me`))
      .then((res) => (this.apply(res), true))
      .catch(() => (this.clear(), false))
      .finally(() => (this.loading = null));
    return this.loading;
  }

  async refresh(): Promise<void> {
    const res = await firstValueFrom(this.http.get<SessionPayload>(`${API_BASE}/auth/me`));
    this.apply(res);
  }

  async logout(): Promise<void> {
    try {
      if (this.token()) await firstValueFrom(this.http.post(`${API_BASE}/auth/logout`, {}));
    } catch {
      /* el token puede haber expirado */
    }
    this.clear();
    this.router.navigateByUrl('/login');
  }

  async changePassword(current_password: string, password: string, password_confirmation: string): Promise<string> {
    const res = await firstValueFrom(
      this.http.post<{ message: string }>(`${API_BASE}/auth/change-password`, { current_password, password, password_confirmation }),
    );
    const u = this.user();
    if (u) this.user.set({ ...u, must_change_password: false });
    return res.message;
  }

  /** ¿El perfil puede hacer <acción> en el módulo? (módulo = prefijo de ruta, ej. 'school') */
  can(module: string, action: Action = 'listar'): boolean {
    return this.abilities()[module]?.includes(action) ?? false;
  }

  clear(): void {
    localStorage.removeItem(TOKEN_KEY);
    this.token.set(null);
    this.user.set(null);
    this.menu.set([]);
    this.abilities.set({});
  }

  private setToken(token: string): void {
    localStorage.setItem(TOKEN_KEY, token);
    this.token.set(token);
  }

  private apply(res: SessionPayload): void {
    this.user.set(res.user);
    this.menu.set(res.menu);
    this.abilities.set(res.abilities ?? {});
    this.timezone.set(res.server?.timezone ?? 'America/Lima');
    if (res.server?.time) this.serverOffset.set(new Date(res.server.time).getTime() - Date.now());
  }
}

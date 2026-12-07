import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router } from '@angular/router';

import { errorMessage } from '../../core/api.service';
import { AuthService } from '../../core/auth.service';

/** Mismo diseño que auth/login.blade.php */
@Component({
  selector: 'app-login',
  imports: [FormsModule],
  styles: `
    @keyframes cardIn { from { opacity: 0; transform: translateY(28px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes logoPop { from { opacity: 0; transform: scale(0.75); } to { opacity: 1; transform: scale(1); } }
    @keyframes pulseStar { 0%, 100% { opacity: .5; transform: scale(1); } 50% { opacity: 1; transform: scale(1.15); } }
    .card-in { animation: cardIn .6s cubic-bezier(.34,1.56,.64,1) both; }
    .logo-pop { animation: logoPop .7s cubic-bezier(.34,1.56,.64,1) .15s both; }
    .star { position: fixed; pointer-events: none; animation: pulseStar 2.5s ease-in-out infinite; }
    .login-input { background: #f0f5ff; border: 2px solid #ccd8f0; color: #1a2a50; }
    .login-input:focus { border-color: rgba(20,80,200,.55); background: #fff; box-shadow: 0 0 0 4px rgba(20,80,200,.1); }
  `,
  template: `
    <div class="relative flex min-h-screen items-center justify-center overflow-hidden p-4">
      <div class="pointer-events-none fixed inset-0" style="background-image: radial-gradient(rgba(255,220,0,0.07) 1.5px, transparent 1.5px); background-size: 26px 26px;"></div>
      <div class="pointer-events-none fixed -left-48 -top-48 h-[600px] w-[600px] rounded-full" style="background: radial-gradient(circle, rgba(20,80,200,0.35) 0%, transparent 70%);"></div>
      <div class="pointer-events-none fixed -bottom-32 -right-32 h-[500px] w-[500px] rounded-full" style="background: radial-gradient(circle, rgba(120,200,0,0.18) 0%, transparent 70%);"></div>
      <div class="star" style="top:8%; left:10%; font-size:18px; opacity:.7;">⭐</div>
      <div class="star" style="top:12%; right:15%; font-size:12px; opacity:.5; animation-delay:.8s;">✦</div>
      <div class="star" style="bottom:18%; left:8%; font-size:14px; opacity:.6; animation-delay:1.4s;">⭐</div>
      <div class="star" style="bottom:12%; right:10%; font-size:10px; opacity:.4; animation-delay:.4s;">✦</div>

      <div class="card-in relative z-10 w-full max-w-[400px]">
        <div class="overflow-hidden rounded-2xl bg-white" style="box-shadow: 0 0 0 2px rgba(255,221,0,.055), 0 8px 40px rgba(0,10,60,.23), 0 0 60px rgba(20,80,200,.038);">
          <div class="relative flex flex-col items-center overflow-hidden px-8 pb-0 pt-8" style="background: linear-gradient(135deg, #071a5e 0%, #1040c0 55%, #1a58e0 100%);">
            <div class="absolute -right-10 -top-14 h-48 w-48 rounded-full" style="background: rgba(255,220,0,0.07);"></div>
            <div class="absolute -bottom-8 -left-6 h-32 w-32 rounded-full" style="background: rgba(120,210,0,0.13);"></div>
            <img src="img/logotipo.png" alt="Olimpiadas Escolares CTI" class="logo-pop relative z-10 w-56 drop-shadow-lg">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 28" preserveAspectRatio="none" class="-mx-8 block w-[calc(100%+64px)]" style="margin-bottom:-1px;">
              <path d="M0,14 C80,28 160,0 200,14 C240,28 320,0 400,14 L400,28 L0,28 Z" fill="white" />
            </svg>
          </div>

          <div class="px-8 pb-8 pt-5">
            <h2 class="text-lg font-black leading-none" style="color: #071a5e;">¡Bienvenido competidor!</h2>
            <p class="mb-6 mt-1 text-xs font-normal" style="color: #8aa0c0;">Ingresa tus credenciales para continuar</p>

            @if (error()) {
              <div class="mb-4 flex items-center gap-2 rounded-xl px-3.5 py-2.5 text-xs font-bold" style="background: rgba(220,50,50,0.06); border: 1px solid rgba(220,50,50,0.18); color: rgb(185,28,28);">
                <span class="material-symbols-outlined flex-shrink-0 text-[16px]">error</span> {{ error() }}
              </div>
            }

            <form (ngSubmit)="submit()" class="space-y-4">
              <div>
                <label for="username" class="mb-1.5 block text-[11px] font-black uppercase tracking-wider" style="color: #3a5080;">Usuario</label>
                <div class="relative">
                  <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[17px] text-slate-400">person</span>
                  <input id="username" name="username" [(ngModel)]="username" autocomplete="username" placeholder="Ingresa tu usuario"
                    class="login-input h-11 w-full rounded-xl pl-10 pr-4 text-sm font-semibold outline-none transition-all duration-200 placeholder:text-slate-300">
                </div>
              </div>
              <div>
                <label for="password" class="mb-1.5 block text-[11px] font-black uppercase tracking-wider" style="color: #3a5080;">Contraseña</label>
                <div class="relative">
                  <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[17px] text-slate-400">lock</span>
                  <input id="password" name="password" [type]="showPassword() ? 'text' : 'password'" [(ngModel)]="password" autocomplete="current-password" placeholder="••••••••"
                    class="login-input h-11 w-full rounded-xl pl-10 pr-11 text-sm font-semibold outline-none transition-all duration-200 placeholder:text-slate-300">
                  <button type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600" (click)="showPassword.set(!showPassword())">
                    <span class="material-symbols-outlined text-[18px]">{{ showPassword() ? 'visibility_off' : 'visibility' }}</span>
                  </button>
                </div>
              </div>

              <button type="submit" [disabled]="loading()"
                class="mt-2 flex h-11 w-full items-center justify-center gap-2 rounded-xl text-sm font-black uppercase tracking-wider text-white transition active:scale-[0.98] disabled:opacity-70"
                style="background: linear-gradient(135deg, #1040c0 0%, #1a58e0 100%); box-shadow: 0 6px 20px rgba(20,80,200,.35);">
                @if (loading()) {
                  <span class="material-symbols-outlined animate-spin text-[18px]">progress_activity</span> Ingresando...
                } @else {
                  Ingresar <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                }
              </button>
            </form>
          </div>
        </div>
        <p class="mt-5 text-center text-[11px] text-slate-400">Olimpiadas Escolares CTI · UNSM</p>
      </div>
    </div>
  `,
})
export class LoginComponent {
  private auth = inject(AuthService);
  private router = inject(Router);
  private route = inject(ActivatedRoute);

  protected username = '';
  protected password = '';
  protected loading = signal(false);
  protected error = signal<string | null>(null);
  protected showPassword = signal(false);

  protected async submit(): Promise<void> {
    if (!this.username.trim() || !this.password) {
      this.error.set('Ingrese su usuario y contraseña.');
      return;
    }
    this.loading.set(true);
    this.error.set(null);
    try {
      const user = await this.auth.login(this.username, this.password);
      const returnUrl = this.route.snapshot.queryParamMap.get('returnUrl') || '/';
      this.router.navigateByUrl(user.must_change_password ? '/password' : returnUrl);
    } catch (err) {
      this.error.set(errorMessage(err, 'No se pudo iniciar sesión'));
    } finally {
      this.loading.set(false);
    }
  }
}

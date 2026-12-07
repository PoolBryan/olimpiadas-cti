import { Component, ElementRef, OnDestroy, afterNextRender, inject, signal, viewChild } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import QrScanner from 'qr-scanner';

import { ApiService } from '../../core/api.service';
import { AuthService } from '../../core/auth.service';

interface Recent {
  dni: string;
  message: string;
  type: 'success' | 'warning' | 'error';
  at: Date;
}

type ResultState = { type: 'loading' | 'success' | 'warning' | 'error'; message: string } | null;

const SCAN_COOLDOWN = 4000;

/** Toma de asistencia con cámara (QR del carnet) o DNI manual. */
@Component({
  selector: 'app-assistance-take',
  imports: [FormsModule, RouterLink],
  template: `
    <div class="mx-auto max-w-5xl">
      <div class="mb-4 flex items-center gap-3">
        <a routerLink=".." class="btn-icon h-9 w-9 border border-slate-200 bg-white">
          <span class="material-symbols-outlined text-[20px]">arrow_back</span>
        </a>
        <div class="flex-1">
          <h1 class="text-xl font-bold text-slate-800">Tomar asistencia</h1>
          <p class="text-xs text-slate-500">Escanee el QR del carnet o digite el DNI.</p>
        </div>
        <span class="rounded-lg bg-slate-800 px-3 py-1.5 font-mono text-sm font-bold text-white">{{ clock() }}</span>
      </div>

      <div class="grid grid-cols-1 gap-4 lg:grid-cols-5">
        <div class="space-y-4 lg:col-span-3">
          <!-- Cámara -->
          <div class="card relative aspect-[4/3] overflow-hidden bg-slate-900 p-0">
            <video #reader class="h-full w-full object-cover" playsinline muted></video>
            @if (camera() === 'ready') {
              <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
                <div class="h-56 w-56 rounded-3xl border-4 border-white/80 shadow-[0_0_0_9999px_rgba(15,23,42,0.45)]"></div>
              </div>
            }
            @if (camera() === 'none') {
              <div class="absolute inset-0 flex flex-col items-center justify-center gap-2 text-sm text-slate-300">
                <span class="material-symbols-outlined text-5xl">no_photography</span>
                Cámara no disponible. Use el DNI manual.
              </div>
            }
            <span class="absolute left-3 top-3 flex items-center gap-1.5 rounded-full bg-black/50 px-3 py-1 text-xs text-white">
              <span class="h-2 w-2 rounded-full" [class.bg-emerald-400]="camera() === 'ready'" [class.bg-red-500]="camera() === 'none'" [class.bg-amber-400]="camera() === 'starting'"></span>
              {{ camera() === 'ready' ? 'Listo' : camera() === 'none' ? 'Sin cámara' : 'Iniciando...' }}
            </span>
            @if (late()) {
              <span class="absolute right-3 top-3 rounded-full bg-amber-500 px-3 py-1 text-xs font-bold text-white">TARDANZA</span>
            }
          </div>

          <!-- Manual -->
          <div class="card flex gap-2 p-3">
            <input class="form-input flex-1 text-lg tracking-widest" inputmode="numeric" maxlength="12" placeholder="Digite el DNI"
              [(ngModel)]="manualDni" (keydown.enter)="submitManual()">
            <button class="btn btn-primary" (click)="submitManual()"><span class="material-symbols-outlined">send</span></button>
          </div>
        </div>

        <div class="space-y-4 lg:col-span-2">
          <!-- Opciones -->
          <div class="card space-y-3 p-4">
            <label class="flex cursor-pointer items-center justify-between rounded-xl border p-3"
              [class.border-amber-400]="late()" [class.bg-amber-50]="late()" [class.border-slate-200]="!late()">
              <span>
                <span class="block text-sm font-semibold text-slate-800">Registrar como tardanza</span>
                <span class="text-xs text-slate-500">Se aplica a los siguientes escaneos</span>
              </span>
              <input type="checkbox" class="h-5 w-5 accent-amber-500" [ngModel]="late()" (ngModelChange)="late.set($event)">
            </label>
            @if (late()) {
              <input class="form-input" placeholder="Observación (opcional)" maxlength="255" [(ngModel)]="observation">
            }
          </div>

          <!-- Recientes -->
          <div class="card p-4">
            <div class="mb-2 flex items-center justify-between">
              <h2 class="text-sm font-bold text-slate-700">Recientes</h2>
              @if (recent().length) { <button class="text-xs text-sky-700 hover:underline" (click)="recent.set([])">Limpiar</button> }
            </div>
            <ul class="max-h-80 space-y-1.5 overflow-y-auto">
              @for (r of recent(); track $index) {
                <li class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm"
                  [class.bg-emerald-50]="r.type === 'success'" [class.bg-amber-50]="r.type === 'warning'" [class.bg-red-50]="r.type === 'error'">
                  <span class="material-symbols-outlined text-[18px]"
                    [class.text-emerald-600]="r.type === 'success'" [class.text-amber-600]="r.type === 'warning'" [class.text-red-600]="r.type === 'error'">
                    {{ r.type === 'success' ? 'check_circle' : r.type === 'warning' ? 'warning' : 'error' }}
                  </span>
                  <span class="font-mono font-semibold">{{ r.dni }}</span>
                  <span class="flex-1 truncate text-xs text-slate-600">{{ r.message }}</span>
                  <span class="text-xs text-slate-400">{{ r.at.toLocaleTimeString('es-PE', { hour: '2-digit', minute: '2-digit' }) }}</span>
                </li>
              } @empty {
                <li class="py-6 text-center text-xs text-slate-400">Aún no hay registros.</li>
              }
            </ul>
          </div>
        </div>
      </div>
    </div>

    <!-- Resultado -->
    @if (result(); as r) {
      <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4" (click)="result.set(null)">
        <div class="w-full max-w-sm rounded-3xl bg-white p-8 text-center shadow-2xl">
          <span class="material-symbols-outlined text-6xl"
            [class.animate-spin]="r.type === 'loading'" [class.text-slate-400]="r.type === 'loading'"
            [class.text-emerald-500]="r.type === 'success'" [class.text-amber-500]="r.type === 'warning'" [class.text-red-500]="r.type === 'error'">
            {{ r.type === 'loading' ? 'progress_activity' : r.type === 'success' ? 'check_circle' : r.type === 'warning' ? 'warning' : 'error' }}
          </span>
          <p class="mt-3 text-lg font-bold text-slate-800">{{ r.message }}</p>
        </div>
      </div>
    }
  `,
})
export class AssistanceTakeComponent implements OnDestroy {
  private api = inject(ApiService);
  private auth = inject(AuthService);
  private video = viewChild.required<ElementRef<HTMLVideoElement>>('reader');

  protected camera = signal<'starting' | 'ready' | 'none'>('starting');
  protected late = signal(false);
  protected recent = signal<Recent[]>([]);
  protected result = signal<ResultState>(null);
  protected clock = signal('--:--');

  protected manualDni = '';
  protected observation = '';

  private scanner?: QrScanner;
  private lastValue = '';
  private lastScan = 0;
  private resultTimer?: ReturnType<typeof setTimeout>;
  private clockTimer = setInterval(() => this.tick(), 1000);

  constructor() {
    this.tick();
    afterNextRender(() => this.startCamera());
  }

  ngOnDestroy(): void {
    clearInterval(this.clockTimer);
    clearTimeout(this.resultTimer);
    this.scanner?.destroy();
  }

  private tick(): void {
    const offset = this.auth.serverOffset?.() ?? 0;
    this.clock.set(new Date(Date.now() + offset).toLocaleTimeString('es-PE', { hour: '2-digit', minute: '2-digit', second: '2-digit' }));
  }

  private async startCamera(): Promise<void> {
    try {
      if (!(await QrScanner.hasCamera())) throw new Error('sin cámara');
      this.scanner = new QrScanner(this.video().nativeElement, (res) => this.onScan(res.data.trim()), {
        preferredCamera: 'environment',
        maxScansPerSecond: 15,
        returnDetailedScanResult: true,
      });
      await this.scanner.start();
      this.camera.set('ready');
    } catch {
      this.camera.set('none');
    }
  }

  private onScan(value: string): void {
    const now = Date.now();
    if (!value || (value === this.lastValue && now - this.lastScan < SCAN_COOLDOWN)) return;
    this.lastValue = value;
    this.lastScan = now;
    this.send(value);
  }

  protected submitManual(): void {
    const dni = this.manualDni.trim();
    if (!dni) return;
    this.manualDni = '';
    this.send(dni);
  }

  private async send(dni: string): Promise<void> {
    this.show({ type: 'loading', message: 'Procesando...' }, 0);
    try {
      const res = await this.api.post<any>('assistance/attendance/validate', {
        dni,
        late: this.late() ? 'late' : 'present',
        observation: this.observation.trim(),
      });
      const type = res.success ? (res.already_registered || /ya registrada/i.test(res.message ?? '') ? 'warning' : 'success') : 'warning';
      this.show({ type, message: res.message }, 2200);
      this.addRecent(dni, res.message, type);
    } catch (err: any) {
      const message = err?.error?.message ?? 'Error de conexión';
      this.show({ type: 'error', message }, 2500);
      this.addRecent(dni, message, 'error');
    }
  }

  private show(state: ResultState, ms: number): void {
    clearTimeout(this.resultTimer);
    this.result.set(state);
    if (ms) this.resultTimer = setTimeout(() => this.result.set(null), ms);
  }

  private addRecent(dni: string, message: string, type: Recent['type']): void {
    this.recent.update((list) => [{ dni, message, type, at: new Date() }, ...list].slice(0, 30));
  }
}

import { Component, OnInit, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';

import { ApiService, errorMessage } from '../../core/api.service';

interface FoundStudent {
  codperson: number;
  identify_number: string;
  fullname: string;
  course: string;
  period: string;
  has_photo: boolean;
  photo_url: string | null;
}

/** Página pública: el apoderado busca al alumno por DNI y sube su foto para el carnet. */
@Component({
  selector: 'app-upload-photo',
  imports: [FormsModule],
  template: `
    <div class="flex min-h-screen items-center justify-center bg-slate-100 p-4">
      <div class="w-full max-w-md">
        <div class="mb-6 flex flex-col items-center">
          <img src="img/logo.png" class="mb-3 h-14" alt="">
          <h1 class="text-2xl font-bold text-slate-800">Actualizar foto</h1>
          <p class="mt-1 text-center text-sm text-slate-500">Busque al estudiante con su número de documento y suba una foto tipo carnet.</p>
        </div>

        @if (available() === null) {
          <div class="card flex min-h-[160px] items-center justify-center text-slate-400"><span class="material-symbols-outlined animate-spin">progress_activity</span></div>
        } @else if (!available()) {
          <div class="card p-8 text-center">
            <span class="material-symbols-outlined text-5xl text-amber-500">construction</span>
            <h2 class="mb-2 mt-2 text-lg font-bold text-slate-800">Servicio no disponible</h2>
            <p class="text-sm text-slate-500">La subida de fotos está deshabilitada por el momento. Comuníquese con la institución.</p>
          </div>
        } @else if (!student()) {
          <form class="card p-6" (ngSubmit)="search()">
            <label class="form-label">N° de documento del estudiante</label>
            <input class="form-input mb-1 text-lg tracking-widest" name="dni" inputmode="numeric" maxlength="12" placeholder="12345678" [(ngModel)]="dni" [class.invalid]="error()">
            @if (error()) { <p class="form-error">{{ error() }}</p> }
            <button class="btn btn-primary mt-4 w-full" type="submit" [disabled]="busy()">
              <span class="material-symbols-outlined text-[18px]" [class.animate-spin]="busy()">{{ busy() ? 'progress_activity' : 'search' }}</span> Buscar
            </button>
            <p class="mt-4 text-center text-[11px] text-slate-400">Solo para padres y apoderados autorizados</p>
          </form>
        } @else {
          @let s = student()!;
          <div class="card overflow-hidden">
            <div class="bg-sky-700 px-5 py-3 text-white">
              <p class="text-sm font-semibold">{{ s.fullname }}</p>
              <p class="text-[11px] text-white/70">DNI {{ s.identify_number }} · {{ s.course }} · {{ s.period }}</p>
            </div>

            <div class="p-5">
              @if (s.has_photo && !uploaded()) {
                <div class="text-center">
                  <img [src]="s.photo_url" class="mx-auto mb-3 h-40 w-32 rounded-xl object-cover shadow" alt="">
                  <p class="text-sm text-slate-600">El estudiante ya tiene una foto registrada. Para cambiarla, comuníquese con el administrador.</p>
                </div>
              } @else if (uploaded()) {
                <div class="text-center">
                  <img [src]="uploaded()" class="mx-auto mb-3 h-40 w-32 rounded-xl object-cover shadow" alt="">
                  <p class="font-semibold text-emerald-700">¡Foto subida correctamente!</p>
                </div>
              } @else {
                <label class="mx-auto mb-4 flex h-48 w-36 cursor-pointer items-center justify-center overflow-hidden rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 hover:border-sky-500">
                  @if (preview()) {
                    <img [src]="preview()" class="h-full w-full object-cover" alt="">
                  } @else {
                    <span class="text-center text-xs text-slate-400"><span class="material-symbols-outlined block text-4xl">add_a_photo</span>Toca para tomar<br>o elegir una foto</span>
                  }
                  <input type="file" class="hidden" accept="image/jpeg,image/png,image/webp" capture="user" (change)="pick($event)">
                </label>
                <ul class="mb-4 space-y-1 rounded-xl bg-amber-50 p-3 text-[11px] text-amber-800">
                  <li>• Fondo claro, rostro de frente y sin lentes oscuros.</li>
                  <li>• Formato JPG, PNG o WEBP de hasta 4 MB.</li>
                </ul>
                <label class="mb-4 flex cursor-pointer items-start gap-2.5 rounded-xl border p-3" [class.border-sky-600]="authorized" [class.border-slate-200]="!authorized">
                  <input type="checkbox" class="mt-0.5 h-4 w-4 accent-sky-700" [(ngModel)]="authorized">
                  <span class="text-[11px] leading-relaxed text-slate-500">
                    Declaro que <strong class="text-slate-700">autorizo el uso de la fotografía</strong> de mi menor hijo(a) únicamente para fines
                    académicos y administrativos relacionados con la generación del fotocheck institucional.
                  </span>
                </label>
                @if (error()) { <p class="form-error mb-3">{{ error() }}</p> }
                <button class="btn btn-primary w-full" (click)="upload()" [disabled]="!file || !authorized || busy()">
                  <span class="material-symbols-outlined text-[18px]" [class.animate-spin]="busy()">{{ busy() ? 'progress_activity' : 'cloud_upload' }}</span> Subir foto oficial
                </button>
              }
              <button class="btn btn-secondary mt-3 w-full" (click)="restart()">Buscar otro estudiante</button>
            </div>
          </div>
        }
      </div>
    </div>
  `,
})
export class UploadPhotoComponent implements OnInit {
  private api = inject(ApiService);

  protected available = signal<boolean | null>(null);
  protected student = signal<FoundStudent | null>(null);
  protected preview = signal<string | null>(null);
  protected uploaded = signal<string | null>(null);
  protected error = signal<string | null>(null);
  protected busy = signal(false);

  protected dni = '';
  protected file: File | null = null;
  protected authorized = false;

  ngOnInit(): void {
    this.api
      .view('guest/upload-photo')
      .then((d) => this.available.set(!!d['serviceAvailable']))
      .catch(() => this.available.set(false));
  }

  protected async search(): Promise<void> {
    this.error.set(null);
    if (!this.dni.trim()) {
      this.error.set('Ingrese el número de documento.');
      return;
    }
    this.busy.set(true);
    try {
      const res = await this.api.post<any>('guest/upload-photo/search', { identify_number: this.dni.trim() });
      if (!res.success) throw { error: res };
      this.student.set(res.data);
    } catch (err) {
      this.error.set(errorMessage(err, 'No se encontró al estudiante.'));
    } finally {
      this.busy.set(false);
    }
  }

  protected pick(ev: Event): void {
    const file = (ev.target as HTMLInputElement).files?.[0];
    if (!file) return;
    if (file.size > 4 * 1024 * 1024) {
      this.error.set('La imagen no debe superar los 4 MB.');
      return;
    }
    this.error.set(null);
    this.file = file;
    this.preview.set(URL.createObjectURL(file));
  }

  protected async upload(): Promise<void> {
    const s = this.student();
    if (!s || !this.file) return;
    const fd = new FormData();
    fd.append('codperson', String(s.codperson));
    fd.append('identify_number', s.identify_number);
    fd.append('photo_authorization', '1');
    fd.append('photo', this.file);

    this.busy.set(true);
    this.error.set(null);
    try {
      const res = await this.api.post<any>('guest/upload-photo/store', fd);
      this.uploaded.set(res.photo_url ?? this.preview());
    } catch (err) {
      this.error.set(errorMessage(err, 'No se pudo subir la foto.'));
    } finally {
      this.busy.set(false);
    }
  }

  protected restart(): void {
    this.student.set(null);
    this.preview.set(null);
    this.uploaded.set(null);
    this.error.set(null);
    this.file = null;
    this.authorized = false;
    this.dni = '';
  }
}

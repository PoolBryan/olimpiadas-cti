import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { firstValueFrom } from 'rxjs';

export const API_BASE = '/api/v1';

export interface RecordsResponse<T = any> {
  success: boolean;
  data: T[];
  total: number;
}

export interface ViewResponse<T = Record<string, any>> {
  success: boolean;
  view: string;
  data: T;
}

export interface SaveResponse<T = any> {
  success: boolean;
  message?: string;
  data?: T;
  errors?: Record<string, string[]>;
}

type Params = Record<string, string | number | boolean | null | undefined | (string | number)[]>;

/**
 * Cliente de la API de Laravel (/api/v1). Todas las rutas son relativas
 * al módulo: api.get('school/form/3') → GET /api/v1/school/form/3
 */
@Injectable({ providedIn: 'root' })
export class ApiService {
  private http = inject(HttpClient);

  get<T = any>(path: string, params?: Params): Promise<T> {
    return firstValueFrom(this.http.get<T>(this.url(path), { params: this.params(params) }));
  }

  post<T = any>(path: string, body: unknown = {}): Promise<T> {
    return firstValueFrom(this.http.post<T>(this.url(path), body));
  }

  patch<T = any>(path: string, body: unknown = {}): Promise<T> {
    return firstValueFrom(this.http.patch<T>(this.url(path), body));
  }

  delete<T = any>(path: string): Promise<T> {
    return firstValueFrom(this.http.delete<T>(this.url(path)));
  }

  /** Datos que el controlador enviaba a la vista Blade (list/form). */
  view<T = Record<string, any>>(path: string, params?: Params): Promise<T> {
    return this.get<ViewResponse<T>>(path, params).then((r) => r.data);
  }

  /** Paginación del sistema: /{modulo}/records/{from}/{to}/{keyword} */
  records<T = any>(module: string, from: number, to: number, keyword?: string | null, params?: Params): Promise<RecordsResponse<T>> {
    const kw = keyword && keyword.trim() ? encodeURIComponent(keyword.trim()) : 'null';
    return this.get<RecordsResponse<T>>(`${module}/records/${from}/${to}/${kw}`, params);
  }

  /** Descarga un archivo (PDF/Excel) respetando el nombre que envía el servidor. */
  async download(path: string, params?: Params, method: 'GET' | 'POST' = 'GET', body?: unknown): Promise<void> {
    let response;
    try {
      response = await firstValueFrom(
        method === 'GET'
          ? this.http.get(this.url(path), { params: this.params(params), responseType: 'blob', observe: 'response' })
          : this.http.post(this.url(path), body ?? {}, { params: this.params(params), responseType: 'blob', observe: 'response' }),
      );
    } catch (err: any) {
      // Los errores (422, 409, 500) llegan como Blob: se convierten a JSON para errorMessage()
      if (err?.error instanceof Blob) {
        try {
          throw { status: err.status, error: JSON.parse(await err.error.text()) };
        } catch (parsed: any) {
          if (parsed?.error) throw parsed;
        }
      }
      throw err;
    }

    const blob = response.body!;
    if (blob.type.includes('application/json')) {
      const json = JSON.parse(await blob.text());
      throw { error: json };
    }

    const disposition = response.headers.get('content-disposition') ?? '';
    const match = /filename\*?=(?:UTF-8'')?"?([^";]+)"?/i.exec(disposition);
    const filename = match ? decodeURIComponent(match[1]) : 'archivo';

    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    a.click();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
  }

  url(path: string): string {
    return `${API_BASE}/${path.replace(/^\/+/, '')}`;
  }

  private params(params?: Params): HttpParams | undefined {
    if (!params) return undefined;
    let p = new HttpParams();
    for (const [key, value] of Object.entries(params)) {
      if (value === null || value === undefined || value === '') continue;
      if (Array.isArray(value)) value.forEach((v) => (p = p.append(`${key}[]`, String(v))));
      else p = p.set(key, String(value));
    }
    return p;
  }
}

/** Convierte un objeto plano a FormData (incluye archivos y arreglos). */
export function toFormData(values: Record<string, any>): FormData {
  const fd = new FormData();
  const append = (key: string, value: any) => {
    if (value === undefined || value === null) return;
    if (value instanceof File || value instanceof Blob) fd.append(key, value);
    else if (Array.isArray(value)) value.forEach((v, i) => (typeof v === 'object' && !(v instanceof File) ? Object.entries(v).forEach(([k, vv]) => append(`${key}[${i}][${k}]`, vv)) : append(`${key}[]`, v)));
    else if (typeof value === 'boolean') fd.append(key, value ? '1' : '0');
    else fd.append(key, String(value));
  };
  Object.entries(values).forEach(([k, v]) => append(k, v));
  return fd;
}

/** Mensaje legible de un error HTTP de Laravel. */
export function errorMessage(err: any, fallback = 'Ocurrió un error inesperado'): string {
  const e = err?.error ?? err;
  if (e?.errors) {
    const first = Object.values(e.errors as Record<string, string[]>)[0];
    if (first?.length) return first[0];
  }
  return e?.message || e?.msg || fallback;
}

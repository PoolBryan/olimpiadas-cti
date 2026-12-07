import { randomUUID } from 'node:crypto';
import { createWriteStream } from 'node:fs';
import fs from 'node:fs/promises';
import path from 'node:path';
import { pipeline } from 'node:stream/promises';

export class StorageError extends Error {
  /** @param {number} statusCode */
  constructor(message, statusCode = 400) {
    super(message);
    this.statusCode = statusCode;
  }
}

const FOLDER_RE = /^[a-z0-9][a-z0-9_-]{0,63}(\/[a-z0-9][a-z0-9_-]{0,63}){0,4}$/;

/** Normaliza y valida el nombre de carpeta (ej. "persons", "olympic_carnets"). */
export function sanitizeFolder(folder) {
  const value = String(folder ?? 'general').trim().toLowerCase().replace(/\\/g, '/').replace(/^\/+|\/+$/g, '');
  if (!FOLDER_RE.test(value)) {
    throw new StorageError('Carpeta inválida. Use letras minúsculas, números, "_" o "-".');
  }
  return value;
}

/**
 * Normaliza el nombre de archivo: sin rutas, sin acentos, caracteres seguros.
 * Si no hay nombre, genera un UUID con la extensión indicada.
 */
export function sanitizeFilename(filename, fallbackExt = 'bin') {
  const base = path.basename(String(filename ?? '').replace(/\\/g, '/'));
  const clean = base
    .normalize('NFD')
    .replace(/[̀-ͯ]/g, '')
    .replace(/[^A-Za-z0-9._-]+/g, '_')
    .replace(/_{2,}/g, '_')
    .replace(/^[._]+/, '')
    .slice(0, 150);

  if (!clean || !clean.includes('.')) {
    return `${randomUUID()}.${fallbackExt}`;
  }
  return clean;
}

export function extensionOf(filename) {
  return path.extname(filename).slice(1).toLowerCase();
}

/**
 * Resuelve una ruta relativa (ej. "persons/foto.webp") dentro del directorio
 * de almacenamiento, impidiendo salir de él.
 */
export function resolveInside(storageDir, relativePath) {
  const rel = String(relativePath ?? '')
    .replace(/\\/g, '/')
    .replace(/^\/+/, '')
    .replace(/^storage\//, '');

  if (!rel || rel.includes('\0')) {
    throw new StorageError('Ruta inválida.');
  }

  const absolute = path.resolve(storageDir, rel);
  if (absolute !== storageDir && !absolute.startsWith(storageDir + path.sep)) {
    throw new StorageError('Ruta fuera del almacenamiento.', 403);
  }
  return { absolute, relative: path.relative(storageDir, absolute).split(path.sep).join('/') };
}

/**
 * Escribe un stream a un archivo temporal dentro de storage/.tmp.
 * Lanza 413 si el stream fue truncado por el límite de tamaño.
 */
export async function writeTemp(storageDir, stream) {
  const tmpDir = path.join(storageDir, '.tmp');
  await fs.mkdir(tmpDir, { recursive: true });
  const tmp = path.join(tmpDir, `${randomUUID()}.part`);

  try {
    await pipeline(stream, createWriteStream(tmp, { flags: 'wx' }));
    if (stream.truncated) {
      throw new StorageError('El archivo supera el tamaño máximo permitido.', 413);
    }
    return tmp;
  } catch (err) {
    await fs.rm(tmp, { force: true });
    throw err;
  }
}

/**
 * Mueve el temporal a su destino final (reemplazo atómico).
 * Un archivo con el mismo nombre se reemplaza: los carnés se regeneran con nombre fijo.
 */
export async function commitTemp(storageDir, tmpPath, folder, filename) {
  const { absolute, relative } = resolveInside(storageDir, `${folder}/${filename}`);
  await fs.mkdir(path.dirname(absolute), { recursive: true });
  await fs.rename(tmpPath, absolute);
  const stat = await fs.stat(absolute);
  return { path: relative, size: stat.size };
}

export async function deleteFile(storageDir, relativePath) {
  const { absolute, relative } = resolveInside(storageDir, relativePath);
  try {
    const stat = await fs.stat(absolute);
    if (!stat.isFile()) throw new StorageError('La ruta no es un archivo.');
    await fs.unlink(absolute);
    return { path: relative, deleted: true };
  } catch (err) {
    if (err.code === 'ENOENT') return { path: relative, deleted: false };
    throw err;
  }
}

export async function listFolder(storageDir, folder) {
  const { absolute, relative } = resolveInside(storageDir, folder);
  try {
    const entries = await fs.readdir(absolute, { withFileTypes: true });
    const files = await Promise.all(
      entries
        .filter((e) => e.isFile() && !e.name.endsWith('.part'))
        .map(async (e) => {
          const stat = await fs.stat(path.join(absolute, e.name));
          return { path: `${relative}/${e.name}`, size: stat.size, modifiedAt: stat.mtime.toISOString() };
        }),
    );
    return files.sort((a, b) => a.path.localeCompare(b.path));
  } catch (err) {
    if (err.code === 'ENOENT') return [];
    throw err;
  }
}

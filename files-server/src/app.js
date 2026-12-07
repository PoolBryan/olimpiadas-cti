import { timingSafeEqual } from 'node:crypto';
import fs from 'node:fs/promises';

import cors from '@fastify/cors';
import helmet from '@fastify/helmet';
import multipart from '@fastify/multipart';
import rateLimit from '@fastify/rate-limit';
import fastifyStatic from '@fastify/static';
import Fastify from 'fastify';

import {
  StorageError,
  commitTemp,
  deleteFile,
  extensionOf,
  listFolder,
  sanitizeFilename,
  sanitizeFolder,
  writeTemp,
} from './storage.js';

const MIME_BY_EXT = {
  webp: 'image/webp',
  jpg: 'image/jpeg',
  jpeg: 'image/jpeg',
  png: 'image/png',
  gif: 'image/gif',
  svg: 'image/svg+xml',
  pdf: 'application/pdf',
  xlsx: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
  docx: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
};

function safeEqual(a, b) {
  const left = Buffer.from(String(a));
  const right = Buffer.from(String(b));
  return left.length === right.length && timingSafeEqual(left, right);
}

/**
 * Construye la aplicación Fastify (separado de server.js para poder probarla).
 * @param {ReturnType<import('./config.js').loadConfig>} config
 */
export async function buildApp(config, opts = {}) {
  await fs.mkdir(config.storageDir, { recursive: true });

  const app = Fastify({
    logger: opts.logger ?? { level: config.logLevel },
    bodyLimit: 1024 * 1024,
    trustProxy: true,
  });

  await app.register(helmet, {
    // Los archivos se muestran desde otro origen (el sistema y el front Angular)
    crossOriginResourcePolicy: { policy: 'cross-origin' },
    contentSecurityPolicy: false,
  });

  await app.register(cors, {
    origin: config.corsOrigins.includes('*') ? true : config.corsOrigins,
    methods: ['GET', 'HEAD', 'POST', 'OPTIONS'],
    allowedHeaders: ['Content-Type', 'X-API-KEY'],
  });

  await app.register(rateLimit, {
    global: false,
    max: config.rateLimitPerMinute,
    timeWindow: '1 minute',
  });

  await app.register(multipart, {
    limits: { fileSize: config.maxFileSizeMb * 1024 * 1024, files: 1, fields: 10 },
  });

  // Archivos públicos: GET /storage/<carpeta>/<archivo>
  await app.register(fastifyStatic, {
    root: config.storageDir,
    prefix: '/storage/',
    decorateReply: false,
    dotfiles: 'deny',
    index: false,
    cacheControl: false,
    setHeaders(reply) {
      // Los carnés se regeneran con el mismo nombre: el navegador revalida con ETag.
      reply.header('Cache-Control', 'public, max-age=0, must-revalidate');
    },
  });

  const requireApiKey = async (request, reply) => {
    const key = request.headers['x-api-key'];
    if (!config.apiKey || !key || !safeEqual(key, config.apiKey)) {
      return reply.code(401).send({ success: false, message: 'API key inválida o ausente.' });
    }
  };

  const publicUrl = (relativePath) => `${config.publicUrl}/storage/${relativePath}`;

  app.setErrorHandler((err, request, reply) => {
    const status = err instanceof StorageError ? err.statusCode : (err.statusCode ?? 500);
    if (status >= 500) request.log.error(err);
    const message =
      err.code === 'FST_REQ_FILE_TOO_LARGE'
        ? `El archivo supera el máximo de ${config.maxFileSizeMb} MB.`
        : status >= 500
          ? 'Error interno del servidor de archivos.'
          : err.message;
    reply.code(err.code === 'FST_REQ_FILE_TOO_LARGE' ? 413 : status).send({ success: false, message });
  });

  app.get('/health', async () => ({ status: 'ok', uptime: Math.round(process.uptime()) }));

  /**
   * POST /api/upload  (multipart/form-data)
   *   file      : archivo (obligatorio)
   *   folder    : carpeta destino (ej. persons, schools, olympic_carnets)
   *   filename  : nombre deseado (opcional; si no, el original o un UUID)
   */
  app.post('/api/upload', { preHandler: requireApiKey, config: { rateLimit: {} } }, async (request, reply) => {
    if (!request.isMultipart()) {
      throw new StorageError('Se esperaba multipart/form-data.');
    }

    const fields = {};
    let tmpPath = null;
    let originalName = null;

    try {
      for await (const part of request.parts()) {
        if (part.type === 'file') {
          if (tmpPath) {
            part.file.resume();
            continue;
          }
          originalName = part.filename;
          tmpPath = await writeTemp(config.storageDir, part.file);
        } else {
          fields[part.fieldname] = part.value;
        }
      }

      if (!tmpPath) throw new StorageError('No se recibió ningún archivo (campo "file").');

      const folder = sanitizeFolder(fields.folder);
      const ext = extensionOf(fields.filename || originalName || '') || 'bin';
      const filename = sanitizeFilename(fields.filename || originalName, ext);

      if (!config.allowedExtensions.includes(extensionOf(filename))) {
        throw new StorageError(`Tipo de archivo no permitido (.${extensionOf(filename)}).`, 415);
      }

      const saved = await commitTemp(config.storageDir, tmpPath, folder, filename);
      tmpPath = null;

      request.log.info({ path: saved.path, size: saved.size }, 'archivo subido');
      return reply.code(201).send({
        success: true,
        path: saved.path,
        url: publicUrl(saved.path),
        size: saved.size,
        mime: MIME_BY_EXT[extensionOf(filename)] ?? 'application/octet-stream',
      });
    } finally {
      if (tmpPath) await fs.rm(tmpPath, { force: true });
    }
  });

  /** POST /api/delete  { "path": "persons/foto.webp" } */
  app.post(
    '/api/delete',
    {
      preHandler: requireApiKey,
      config: { rateLimit: {} },
      schema: {
        body: {
          type: 'object',
          required: ['path'],
          properties: { path: { type: 'string', minLength: 1, maxLength: 400 } },
        },
      },
    },
    async (request) => {
      const result = await deleteFile(config.storageDir, request.body.path);
      request.log.info(result, 'archivo eliminado');
      return { success: true, ...result };
    },
  );

  /** GET /api/files?folder=persons  → lista de archivos de una carpeta */
  app.get('/api/files', { preHandler: requireApiKey }, async (request) => {
    const folder = sanitizeFolder(request.query.folder);
    const files = await listFolder(config.storageDir, folder);
    return { success: true, folder, files: files.map((f) => ({ ...f, url: publicUrl(f.path) })) };
  });

  return app;
}

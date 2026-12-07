import path from 'node:path';

const toInt = (value, fallback) => {
  const n = Number.parseInt(value ?? '', 10);
  return Number.isFinite(n) ? n : fallback;
};

const toList = (value, fallback) =>
  (value ?? fallback)
    .split(',')
    .map((s) => s.trim().toLowerCase())
    .filter(Boolean);

/**
 * Configuración desde variables de entorno (.env).
 * @param {NodeJS.ProcessEnv} env
 */
export function loadConfig(env = process.env) {
  const apiKey = env.FILES_API_KEY ?? '';

  return {
    host: env.HOST ?? '0.0.0.0',
    port: toInt(env.PORT, 4000),
    publicUrl: (env.PUBLIC_URL ?? `http://localhost:${toInt(env.PORT, 4000)}`).replace(/\/+$/, ''),
    storageDir: path.resolve(env.STORAGE_DIR ?? './storage'),
    apiKey,
    maxFileSizeMb: toInt(env.MAX_FILE_SIZE_MB, 10),
    allowedExtensions: toList(env.ALLOWED_EXTENSIONS, 'webp,jpg,jpeg,png,gif,svg,pdf,xlsx,docx'),
    corsOrigins: toList(env.CORS_ORIGINS, '*'),
    rateLimitPerMinute: toInt(env.RATE_LIMIT_PER_MINUTE, 300),
    logLevel: env.LOG_LEVEL ?? 'info',
  };
}

import { buildApp } from './app.js';
import { loadConfig } from './config.js';

const config = loadConfig();

if (!config.apiKey) {
  console.error('Falta FILES_API_KEY en el .env: es obligatoria para subir y eliminar archivos.');
  process.exit(1);
}

const app = await buildApp(config);

const shutdown = async (signal) => {
  app.log.info(`Recibido ${signal}, cerrando...`);
  await app.close();
  process.exit(0);
};
process.on('SIGINT', shutdown);
process.on('SIGTERM', shutdown);

try {
  await app.listen({ host: config.host, port: config.port });
  app.log.info(`Archivos en ${config.storageDir}`);
} catch (err) {
  app.log.error(err);
  process.exit(1);
}

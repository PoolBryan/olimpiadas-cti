# files_olimpiadas

Servidor de archivos de **Olimpiadas CTI** (fotos de personas, logos de colegios/universidades, carnés).
Node.js 22+ y [Fastify 5](https://fastify.dev).

## Puesta en marcha

```bash
cp .env.example .env      # y define FILES_API_KEY (la misma que en el .env de Laravel)
npm install
npm run dev               # desarrollo (se reinicia al guardar)
npm start                 # producción
npm test                  # pruebas
```

Por defecto escucha en `http://localhost:4000` y guarda los archivos en `./storage`.

## API

| Método | Ruta | Auth | Descripción |
|---|---|---|---|
| GET | `/health` | — | Estado del servidor |
| GET | `/storage/{carpeta}/{archivo}` | — | Archivo público (con ETag) |
| POST | `/api/upload` | `X-API-KEY` | multipart: `file`, `folder`, `filename` (opcional) → `{ path, url, size, mime }` |
| POST | `/api/delete` | `X-API-KEY` | JSON `{ "path": "persons/foto.webp" }` → `{ deleted }` |
| GET | `/api/files?folder=persons` | `X-API-KEY` | Lista de archivos de una carpeta |

Carpetas usadas por el sistema: `persons`, `schools`, `universities`, `olympic_carnets`, `user_carnets`.

## Seguridad

- Subir, eliminar y listar requieren la cabecera `X-API-KEY` (comparación en tiempo constante).
- Carpetas y nombres se normalizan; no se puede salir de `STORAGE_DIR` (path traversal).
- Solo se aceptan las extensiones de `ALLOWED_EXTENSIONS` y hasta `MAX_FILE_SIZE_MB`.
- Las subidas se escriben primero en `storage/.tmp` y se mueven al destino (nunca quedan archivos a medias).
- Límite de peticiones por minuto en las rutas de escritura (`RATE_LIMIT_PER_MINUTE`).

## Variables de entorno

| Variable | Por defecto | |
|---|---|---|
| `PORT` | `4000` | |
| `PUBLIC_URL` | `http://localhost:4000` | URL con la que se arman los enlaces devueltos |
| `STORAGE_DIR` | `./storage` | Dónde se guardan los archivos |
| `FILES_API_KEY` | — | **Obligatoria** |
| `MAX_FILE_SIZE_MB` | `10` | |
| `ALLOWED_EXTENSIONS` | `webp,jpg,jpeg,png,gif,svg,pdf,xlsx,docx` | |
| `CORS_ORIGINS` | `*` | Lista separada por comas |
| `RATE_LIMIT_PER_MINUTE` | `300` | |

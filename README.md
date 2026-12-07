# Olimpiadas CTI — UNSM

Sistema de olimpiadas escolares y universitarias, cursos, matrículas, asistencia y notas.

| Pieza | Carpeta | Tecnología | Puerto |
|---|---|---|---|
| API + panel Blade (respaldo) | `/` (raíz) | Laravel 10, PostgreSQL | 8000 |
| Frontend (SPA) | `frontend/` | Angular 21 + Tailwind 4 | 4200 |
| Servidor de archivos | `files-server/` | Node.js 22 + Fastify 5 | 4000 |

## Requisitos

- PHP 8.1 o superior con las extensiones `pdo_pgsql`, `pgsql`, `gd` (con soporte WebP), `zip`, `mbstring`, `xml`, `fileinfo` y `intl`
- Composer 2
- Node.js 22 o superior
- PostgreSQL 15 o superior

## Puesta en marcha

### 1. Servidor de archivos

```bash
cd files-server
npm install
cp .env.example .env    # solo si no existe; FILES_API_KEY debe ser igual al del .env de Laravel
npm run dev             # http://localhost:4000/health
```

### 2. Laravel

```bash
composer install
cp .env.example .env               # solo si no existe; completa DB_* y FILES_API_KEY
php artisan key:generate
php artisan migrate:fresh --seed   # crea los esquemas, las tablas, el menú y los datos de ejemplo
php artisan serve                  # http://localhost:8000
```

`migrate:fresh` **borra todas las tablas** de la base configurada en `DB_DATABASE`. Úsalo solo en la base nueva.

### 3. Angular

```bash
cd frontend
npm install
npm start          # http://localhost:4200  (/api y /img se envían a Laravel con proxy.conf.json)
```

Para producción: `npm run build` y sirve `frontend/dist/frontend/browser/` con cualquier servidor estático. Redirige `/api/*` a Laravel y las rutas desconocidas a `index.html`.

## Usuarios del seed

| Usuario | Contraseña | Perfil |
|---|---|---|
| `admin` | `Admin2026*` | Super Administrador (debe cambiar la contraseña al entrar) |
| `docente1`, `docente2` | `Docente2026*` | Docente (solo datos de ejemplo) |

Se pueden cambiar con `SEED_ADMIN_USER`, `SEED_ADMIN_PASSWORD` y `SEED_DEMO_PASSWORD`. Para cargar solo los catálogos, el menú y el administrador, usa `SEED_DEMO_DATA=false`.

## Variables importantes (`.env`)

| Variable | Para qué sirve |
|---|---|
| `FILES_URL_PRIMARY` / `FILES_URL_FALLBACK` | URL del servidor de archivos y, opcionalmente, una de respaldo |
| `FILES_API_KEY` | Clave compartida con `files-server` (cabecera `X-API-KEY`) |
| `PUBLIC_API_KEY` | Clave de la API pública de resultados. Si está vacía, la API pública queda cerrada |
| `FRONTEND_URL` | Origen permitido para CORS |
| `GUEST_PHOTO_UPLOAD` | `true` habilita la página pública donde los apoderados suben la foto del alumno |
| `DECOLECTA_TOKEN` | Opcional. Token gratuito de [decolecta.com](https://decolecta.com) (100 consultas al mes) para buscar nombres por DNI |
| `DNI_PUBLIC_API` | `true` (por defecto) usa la API pública de apis.net.pe como último respaldo para buscar DNI |
| `HTTP_CA_BUNDLE` | Opcional. Ruta a otro `cacert.pem`. Por defecto se usa `storage/certs/cacert.pem` si PHP no tiene `curl.cainfo` |
| `WHATSAPP_API_URL` | Opcional. Envía notificaciones por WhatsApp al crear usuarios |

## Estructura de la API

- `POST /api/v1/auth/login` → `{ token, user, menu, abilities }` (token Bearer de Sanctum, válido 12 h)
- `GET /api/v1/auth/me`, `POST /api/v1/auth/logout`, `POST /api/v1/auth/change-password`
- `GET|POST /api/v1/{modulo}/...`: las mismas rutas del panel (`routes/modules.php`), con los mismos permisos `listar/crear/editar/eliminar`. Cuando un controlador devuelve una vista, la API responde `{ success, view, data }` con los datos de esa vista.

## Esquemas de la base de datos

- `main`: catálogos y personas
- `security`: usuarios, perfiles, módulos y permisos
- `system`: olimpiadas, cursos, matrículas, asistencia y notas
- `audit`: bitácora

<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ResultPublicController;
use App\Http\Controllers\Api\RecipientValidationController;
use App\Http\Controllers\Api\ParentAssistanceController;
use App\Http\Controllers\Api\SyncEnrollmentController;
use App\Http\Controllers\Api\UniversityResultPublicController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Guest\UploadPhotoController;

/*
|--------------------------------------------------------------------------
| API v1 — Front Angular (frontend/)
|--------------------------------------------------------------------------
|
|   POST /api/v1/auth/login            → { token, user, menu, abilities }
|   GET  /api/v1/auth/me               → { user, menu, abilities }
|   POST /api/v1/auth/logout
|   POST /api/v1/auth/change-password
|
|   /api/v1/{módulo}/...  → mismas rutas que la web (routes/modules.php),
|   autenticadas con "Authorization: Bearer <token>". Las acciones que en la
|   web devuelven una vista (list/form) aquí devuelven JSON con sus datos.
|
*/
Route::prefix('v1')->name('api.')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('auth.login');

    // Página pública de subida de foto (padres de familia)
    Route::prefix('guest')->middleware('throttle:30,1')->group(function () {
        Route::get('/upload-photo',         [UploadPhotoController::class, 'index']);
        Route::post('/upload-photo/search', [UploadPhotoController::class, 'search']);
        Route::post('/upload-photo/store',  [UploadPhotoController::class, 'store']);
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::post('/auth/change-password', [AuthController::class, 'changePassword'])->name('auth.change-password');

        require base_path('routes/modules.php');
    });
});

/*
|--------------------------------------------------------------------------
| API Pública — Resultados Olimpiadas CTI
| Header requerido: X-API-KEY: {tu_clave}
| O query param:    ?api_key={tu_clave}
|--------------------------------------------------------------------------
*/


/* PRIMERA VERSIÓN----------------------------------------------
Route::middleware('api.key')->prefix('public')->group(function () {

    // Períodos académicos (para el dropdown "Periodo Académico")
    Route::get('/periods', [ResultPublicController::class, 'periods']);

    // Filtros disponibles: olimpiadas, colegios, grados, secciones
    Route::get('/filters', [ResultPublicController::class, 'filters']);

    // Listado de resultados con filtros y paginación
    Route::get('/results', [ResultPublicController::class, 'results']);

    // Búsqueda exacta por DNI
    Route::get('/results/search', [ResultPublicController::class, 'searchByDni']);
});*/

Route::middleware('api.key')->prefix('public')->group(function () {
 
    /*
    |------------------------------------------------------------------
    | ENDPOINTS WEB (flujo principal del sitio)
    |------------------------------------------------------------------
    |
    | Página principal
    |   GET /public/home
    |       → Olimpiada activa + colegios participantes con slug
    |
    | Página del colegio  (/colegio/{slug})
    |   GET /public/schools/{slug}
    |       → Info del colegio + niveles con sus grados disponibles
    |
    |   GET /public/schools/{slug}/sections?codgrade=5
    |       → Secciones que tienen resultados en ese grado
    |
    |   GET /public/schools/{slug}/results?codgrade=5&codsection=1&keyword=Alvarez
    |       → Resultados paginados del colegio con filtros
    |
    */
 
    Route::get('/home',                         [ResultPublicController::class, 'home']);
    Route::get('/schools/{slug}',               [ResultPublicController::class, 'schoolBySlug']);
    Route::get('/schools/{slug}/sections',      [ResultPublicController::class, 'schoolSections']);
    Route::get('/schools/{slug}/results',       [ResultPublicController::class, 'schoolResults']);
 
    /*
    |------------------------------------------------------------------
    | ENDPOINTS LEGACY (se conservan para compatibilidad)
    |------------------------------------------------------------------
    */
 
    // Períodos académicos
    Route::get('/periods',          [ResultPublicController::class, 'periods']);
 
    // Filtros generales (niveles, olimpiadas, colegios, grados, secciones)
    Route::get('/filters',          [ResultPublicController::class, 'filters']);
 
    // Listado general con filtros y paginación
    Route::get('/results',          [ResultPublicController::class, 'results']);
 
    // Búsqueda exacta por DNI (histórico del estudiante)
    // IMPORTANTE: debe ir antes de /results/{id} si algún día lo agregas
    Route::get('/results/search',   [ResultPublicController::class, 'searchByDni']);

    /*
    |------------------------------------------------------------------
    | VALIDACIÓN DE BECAS (consumido por el portal público resultados.ctiunsm.com)
    |------------------------------------------------------------------
    |
    |   GET /public/validate_recipient/{dni}
    |       → Indica si el estudiante tiene una beca vigente en la
    |         olimpiada del período académico activo.
    |
    */
    Route::get('/validate_recipient/{dni}', [RecipientValidationController::class, 'validateRecipient']);
});

/*
|--------------------------------------------------------------------------
| API Padres — Asistencia de sus menores hijos
| (sitio de consumo pendiente de definir)
| Header requerido: X-API-KEY: {tu_clave}
| O query param:    ?api_key={tu_clave}
|--------------------------------------------------------------------------
|
|   GET /public/parent/student/{dni}
|       → Nombre del estudiante y cursos activos en los que está matriculado.
|
|   GET /public/parent/assistance/{dni}/{codcourse}
|       → Última sesión de asistencia tomada en ese curso para ese estudiante.
|
*/
Route::middleware('api.key')->prefix('public/parent')->group(function () {
    Route::get('/student/{dni}',                [ParentAssistanceController::class, 'student']);
    Route::get('/assistance/{dni}/{codcourse}',  [ParentAssistanceController::class, 'assistance']);
});

/*
|--------------------------------------------------------------------------
| API Padres — App React (sin API Key, se consume desde el navegador)
| Protegida solo con throttle para mitigar abuso.
|--------------------------------------------------------------------------
|
|   GET  /api/parent/student/{dni}
|   GET  /api/parent/assistance/{dni}/{codcourse}
|   GET  /api/parent/history/{dni}/{codcourse}
|   GET  /api/parent/teacher/{codcourse}
|   POST /api/parent/justify
|
*/
Route::prefix('parent')->middleware('throttle:30,1')->group(function () {
    Route::get('/student/{dni}',                [ParentAssistanceController::class, 'student']);
    Route::get('/assistance/{dni}/{codcourse}',  [ParentAssistanceController::class, 'assistance']);
    Route::get('/history/{dni}/{codcourse}',     [ParentAssistanceController::class, 'history']);
    Route::get('/teacher/{codcourse}',           [ParentAssistanceController::class, 'teacher']);
    Route::post('/justify',                      [ParentAssistanceController::class, 'justify']);
});

/*
|--------------------------------------------------------------------------
| SINCRONIZACIÓN DE MATRICULADOS (sistema externo → este sistema)
| Header requerido: X-API-KEY: {tu_clave}
| O query param:    ?api_key={tu_clave}
|--------------------------------------------------------------------------
|
|   POST /sync/matriculados
|       → Recibe los matriculados de una apertura de curso desde el
|         sistema externo (CI3) y los inscribe en el curso (courses.code)
|         del periodo activo. Ver SyncEnrollmentController para el detalle.
|
*/
Route::middleware('api.key')->prefix('sync')->group(function () {
    Route::post('/matriculados', [SyncEnrollmentController::class, 'syncMatriculados']);
});

/*
|--------------------------------------------------------------------------
| API Pública — Resultados Olimpiadas UNIVERSITARIAS
| Header requerido: X-API-KEY: {tu_clave}
| O query param:    ?api_key={tu_clave}
|--------------------------------------------------------------------------
|
|   GET /public/university/filters
|       → Olimpiadas universitarias, carreras y ciclos (para selectores).
|
|   GET /public/university/results
|       → Listado paginado de resultados con filtros opcionales
|         (codperiod, codolympic, codcareer, codcycle, keyword).
|
|   GET /public/university/results/search?dni=...
|       → Búsqueda exacta por DNI.
|
*/
Route::middleware('api.key')->prefix('public/university')->group(function () {
    Route::get('/active',         [UniversityResultPublicController::class, 'active']);
    Route::get('/filters',        [UniversityResultPublicController::class, 'filters']);
    Route::get('/results',        [UniversityResultPublicController::class, 'results']);
    Route::get('/results/search', [UniversityResultPublicController::class, 'searchByDni']);
});
<?php

use App\Http\Controllers\ActionsController;
use App\Http\Controllers\AssistanceController;
use App\Http\Controllers\AuditLogsController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CarnetPDFController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserCarnetController;
use App\Http\Controllers\UserCarnetPDFController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\RolPermissionController;
use App\Http\Controllers\ResultController;
use App\Http\Controllers\OlympicSchoolController;
use App\Http\Controllers\OlympicController;
use App\Http\Controllers\SchoolController;
use App\Http\Controllers\PeriodController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\ScholarshipRecipientController;
use App\Http\Controllers\UserCourseController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\AssistanceReportController;
use App\Http\Controllers\CourseModuleController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\NoteReportController;
use App\Http\Controllers\CourseReportController;
use App\Http\Controllers\CareerController;
use App\Http\Controllers\CycleController;
use App\Http\Controllers\UniversityController;
use App\Http\Controllers\UniversityResultController;

/*
|--------------------------------------------------------------------------
| Rutas de los módulos del sistema
|--------------------------------------------------------------------------
| Se cargan dos veces:
|  - routes/web.php → middleware 'auth' (sesión, vistas Blade)
|  - routes/api.php → prefijo /api/v1, middleware 'auth:sanctum' (front Angular)
|
| Cada controlador aplica 'module.permission:<acción>' en su constructor.
*/

// Búsqueda de personas por DNI / nombre (formularios)
Route::prefix('actions')->group(function () {
    Route::get('/person', [ActionsController::class, 'person'])->name('person');
    Route::get('/person-name', [ActionsController::class, 'person_name'])->name('person-name');
});

Route::prefix('audit_log')->name('audit_log.')->group(function () {
    Route::get('/list', [AuditLogsController::class, 'index'])->name('list');
    Route::get('/records/{from}/{to}/{keyword?}', [AuditLogsController::class, 'records'])->name('records');
});

Route::prefix('user')->name('user.')->group(function () {
    Route::get('/list', [UserController::class, 'index'])->name('list');
    Route::get('/password', [UserController::class, 'password'])->name('password');
    Route::post('/change_password/{id?}', [UserController::class, 'change_password'])->name('change_password');
    Route::post('/reset/{id?}', [UserController::class, 'reset'])->name('reset');
    Route::get('/form/{id?}', [UserController::class, 'form'])->name('form');
    Route::post('/edit/{id?}', [UserController::class, 'edit'])->name('edit');
    Route::post('/store/{id?}', [UserController::class, 'store'])->name('store');
    Route::get('/records/{from}/{to}/{keyword?}', [UserController::class, 'records'])->name('records');
    Route::post('/search', [UserController::class, 'search'])->name('search');
    Route::get('/show/{id}', [UserController::class, 'show'])->name('show');
    Route::delete('/destroy/{id}', [UserController::class, 'destroy'])->name('destroy');
    Route::patch('/toggle-active/{id}', [UserController::class, 'toggleActive'])->name('toggle.active');

    // Carné/fotocheck de usuarios (personal del sistema)
    Route::post('/carnet/generate/{id}', [UserCarnetController::class, 'generate'])->name('carnet.generate');
    Route::post('/carnet/regenerate-massive', [UserCarnetController::class, 'regenerateMassive'])->name('carnet.regenerate.massive');
    Route::get('/carnet/{id}', [UserCarnetPDFController::class, 'generateCarnet'])->name('carnet');
    Route::post('/carnet-masivo', [UserCarnetPDFController::class, 'generateMassiveCarnets'])->name('carnet.masivo');
});
Route::prefix('person')->name('person.')->group(function () {
    Route::get('/list', [PersonController::class, 'index'])->name('list');
    Route::get('/records/{from}/{to}/{keyword?}', [PersonController::class, 'records'])->name('records');
    Route::get('/form/{id?}', [PersonController::class, 'form'])->name('form');
    Route::post('/store/{id?}', [PersonController::class, 'store'])->name('store');
    Route::delete('/destroy/{id}', [PersonController::class, 'destroy'])->name('destroy');

    Route::post('/destroy_image/{id}', [PersonController::class, 'destroy_image'])->name('destroy_image');
});
Route::prefix('role')->name('role.')->group(function () {
    Route::get('/list', [RoleController::class, 'index'])->name('list');
    Route::get('/form/{id?}', [RoleController::class, 'form'])->name('form');
    Route::post('/store/{id?}', [RoleController::class, 'store'])->name('store');
    Route::get('/records/{from}/{to}/{keyword?}', [RoleController::class, 'records'])->name('records');
    Route::post('/search', [RoleController::class, 'search'])->name('search');
    Route::get('/show/{id}', [RoleController::class, 'show'])->name('show');
    Route::delete('/destroy/{id}', [RoleController::class, 'destroy'])->name('destroy');
});

Route::prefix('module')->name('module.')->group(function () {
    Route::get('/list', [ModuleController::class, 'index'])->name('list');
    Route::get('/form/{id?}', [ModuleController::class, 'form'])->name('form');
    Route::post('/store/{id?}', [ModuleController::class, 'store'])->name('store');
    Route::get('/records/{from}/{to}/{keyword?}', [ModuleController::class, 'records'])->name('records');
    Route::post('/search', [ModuleController::class, 'search'])->name('search');
    Route::get('/show/{id}', [ModuleController::class, 'show'])->name('show');
    Route::delete('/destroy/{id}', [ModuleController::class, 'destroy'])->name('destroy');
});

Route::prefix('permission')->name('permission.')->group(function () {
    Route::get('/list', [PermissionController::class, 'index'])->name('list');
    Route::get('/form/{id?}', [PermissionController::class, 'form'])->name('form');
    Route::post('/store/{id?}', [PermissionController::class, 'store'])->name('store');
    Route::get('/records/{from}/{to}/{keyword?}', [PermissionController::class, 'records'])->name('records');
    Route::post('/search', [PermissionController::class, 'search'])->name('search');
    Route::get('/show/{id}', [PermissionController::class, 'show'])->name('show');
    Route::delete('/destroy/{id}', [PermissionController::class, 'destroy'])->name('destroy');
});

Route::prefix('rolpermission')->name('rolpermission.')->group(function () {
    Route::get('/list', [RolPermissionController::class, 'index'])->name('list');
    Route::get('/form/{id?}', [RolPermissionController::class, 'form'])->name('form');
    Route::post('/edit/{id?}', [RolPermissionController::class, 'edit'])->name('edit');
    Route::post('/store/{id?}', [RolPermissionController::class, 'store'])->name('store');
    Route::get('/records/{from}/{to}/{keyword?}', [RolPermissionController::class, 'records'])->name('records');
    Route::post('/search', [RolPermissionController::class, 'search'])->name('search');
    Route::get('/show/{id}', [RolPermissionController::class, 'show'])->name('show');
    Route::delete('/destroy/{id}', [RolPermissionController::class, 'destroy'])->name('destroy');
});

//------------ MÓDULO ACADEMICO --------------------//

Route::prefix('result')->name('result.')->group(function () {
    Route::get('/list', [ResultController::class, 'index'])->name('list');
    Route::get('/form/{id?}', [ResultController::class, 'form'])->name('form');
    Route::post('/store/{id?}', [ResultController::class, 'store'])->name('store');
    Route::get('/records/{from}/{to}/{keyword?}', [ResultController::class, 'records'])->name('records');
    Route::post('/search', [ResultController::class, 'search'])->name('search');
    Route::get('/show/{id}', [ResultController::class, 'show'])->name('show');
    Route::delete('/destroy/{id}', [ResultController::class, 'destroy'])->name('destroy');

    Route::get('/export/excel', [ResultController::class, 'exportExcel'])->name('export.excel');
    Route::get('/export/pdf',   [ResultController::class, 'exportPdf'])->name('export.pdf');
    Route::get('/bulk', [ResultController::class, 'bulk'])->name('bulk');
    Route::get('/external-students', [ResultController::class, 'externalStudents'])->name('external-students');
});

Route::prefix('scholarship_recipient')->name('scholarship_recipient.')->group(function () {
    Route::get('/list', [ScholarshipRecipientController::class, 'index'])->name('list');
    Route::get('/form/{id?}', [ScholarshipRecipientController::class, 'form'])->name('form');
    Route::post('/store/{id?}', [ScholarshipRecipientController::class, 'store'])->name('store');
    Route::get('/records/{from}/{to}/{keyword?}', [ScholarshipRecipientController::class, 'records'])->name('records');
    Route::post('/search', [ScholarshipRecipientController::class, 'search'])->name('search');
    Route::get('/show/{id}', [ScholarshipRecipientController::class, 'show'])->name('show');
    Route::delete('/destroy/{id}', [ScholarshipRecipientController::class, 'destroy'])->name('destroy');

    Route::get('/export/pdf',   [ScholarshipRecipientController::class, 'exportPdf'])->name('export.pdf');
    Route::get('/export/pdf/{id}', [ScholarshipRecipientController::class, 'exportPdfSingle'])->name('export.pdf.single');
});

Route::prefix('olympic_school')->name('olympic_school.')->group(function () {
    Route::get('/list', [OlympicSchoolController::class, 'index'])->name('list');
    Route::get('/form/{id?}', [OlympicSchoolController::class, 'form'])->name('form');
    Route::post('/store/{id?}', [OlympicSchoolController::class, 'store'])->name('store');
    Route::get('/records/{from}/{to}/{keyword?}', [OlympicSchoolController::class, 'records'])->name('records');
    Route::post('/search', [OlympicSchoolController::class, 'search'])->name('search');
    Route::get('/show/{id}', [OlympicSchoolController::class, 'show'])->name('show');
    Route::delete('/destroy/{id}', [OlympicSchoolController::class, 'destroy'])->name('destroy');

    Route::get('/by-olympic/{codolympic}', [OlympicSchoolController::class, 'byOlympic']);
});

Route::prefix('olympic')->name('olympic.')->group(function () {
    Route::get('/list', [OlympicController::class, 'index'])->name('list');
    Route::get('/form/{id?}', [OlympicController::class, 'form'])->name('form');
    Route::post('/store/{id?}', [OlympicController::class, 'store'])->name('store');
    Route::get('/records/{from}/{to}/{keyword?}', [OlympicController::class, 'records'])->name('records');
    Route::post('/search', [OlympicController::class, 'search'])->name('search');
    Route::get('/show/{id}', [OlympicController::class, 'show'])->name('show');
    Route::delete('/destroy/{id}', [OlympicController::class, 'destroy'])->name('destroy');
});

Route::prefix('school')->name('school.')->group(function () {
    Route::get('/list', [SchoolController::class, 'index'])->name('list');
    Route::get('/form/{id?}', [SchoolController::class, 'form'])->name('form');
    Route::post('/store/{id?}', [SchoolController::class, 'store'])->name('store');
    Route::get('/records/{from}/{to}/{keyword?}', [SchoolController::class, 'records'])->name('records');
    Route::post('/search', [SchoolController::class, 'search'])->name('search');
    Route::get('/show/{id}', [SchoolController::class, 'show'])->name('show');
    Route::delete('/destroy/{id}', [SchoolController::class, 'destroy'])->name('destroy');

    Route::patch('/toggle-show-result/{id}', [SchoolController::class, 'toggleShowResult'])
        ->name('toggleShowResult');
});

// ─────────────────────────────────────────────
// OLIMPIADAS UNIVERSITARIAS (carrera, ciclo, universidad, resultados)
// Módulos nuevos e independientes: no tocan nada del flujo escolar.
// ─────────────────────────────────────────────
Route::prefix('career')->name('career.')->group(function () {
    Route::get('/list', [CareerController::class, 'index'])->name('list');
    Route::get('/form/{id?}', [CareerController::class, 'form'])->name('form');
    Route::post('/store/{id?}', [CareerController::class, 'store'])->name('store');
    Route::get('/records/{from}/{to}/{keyword?}', [CareerController::class, 'records'])->name('records');
    Route::post('/search', [CareerController::class, 'search'])->name('search');
    Route::delete('/destroy/{id}', [CareerController::class, 'destroy'])->name('destroy');
});

Route::prefix('cycle')->name('cycle.')->group(function () {
    Route::get('/list', [CycleController::class, 'index'])->name('list');
    Route::get('/form/{id?}', [CycleController::class, 'form'])->name('form');
    Route::post('/store/{id?}', [CycleController::class, 'store'])->name('store');
    Route::get('/records/{from}/{to}/{keyword?}', [CycleController::class, 'records'])->name('records');
    Route::post('/search', [CycleController::class, 'search'])->name('search');
    Route::delete('/destroy/{id}', [CycleController::class, 'destroy'])->name('destroy');
});

Route::prefix('university')->name('university.')->group(function () {
    Route::get('/list', [UniversityController::class, 'index'])->name('list');
    Route::get('/form/{id?}', [UniversityController::class, 'form'])->name('form');
    Route::post('/store/{id?}', [UniversityController::class, 'store'])->name('store');
    Route::get('/records/{from}/{to}/{keyword?}', [UniversityController::class, 'records'])->name('records');
    Route::post('/search', [UniversityController::class, 'search'])->name('search');
    Route::delete('/destroy/{id}', [UniversityController::class, 'destroy'])->name('destroy');
});

Route::prefix('university_result')->name('university_result.')->group(function () {
    Route::get('/list', [UniversityResultController::class, 'index'])->name('list');
    Route::get('/form/{id?}', [UniversityResultController::class, 'form'])->name('form');
    Route::post('/store', [UniversityResultController::class, 'store'])->name('store');
    Route::get('/records/{from}/{to}/{keyword?}', [UniversityResultController::class, 'records'])->name('records');
    Route::get('/by-context', [UniversityResultController::class, 'byContext'])->name('by-context');
    Route::delete('/destroy/{id}', [UniversityResultController::class, 'destroy'])->name('destroy');
    Route::post('/send-email/{id}', [UniversityResultController::class, 'sendEmail'])->name('send-email');
    Route::get('/export/excel', [UniversityResultController::class, 'exportExcel'])->name('export.excel');
    Route::get('/export/scholarships-excel', [UniversityResultController::class, 'exportScholarshipsExcel'])->name('export.scholarships-excel');
    Route::get('/export/pdf', [UniversityResultController::class, 'exportPdf'])->name('export.pdf');
});

Route::prefix('period')->name('period.')->group(function () {
    Route::get('/list', [PeriodController::class, 'index'])->name('list');
    Route::get('/form/{id?}', [PeriodController::class, 'form'])->name('form');
    Route::post('/store/{id?}', [PeriodController::class, 'store'])->name('store');
    Route::get('/records/{from}/{to}/{keyword?}', [PeriodController::class, 'records'])->name('records');
    Route::post('/search', [PeriodController::class, 'search'])->name('search');
    Route::get('/show/{id}', [PeriodController::class, 'show'])->name('show');
    Route::delete('/destroy/{id}', [PeriodController::class, 'destroy'])->name('destroy');
});

Route::prefix('student')->name('student.')->group(function () {
    Route::get('/list', [StudentController::class, 'index'])->name('list');
    Route::get('/form/{id?}', [StudentController::class, 'form'])->name('form');
    Route::post('/store/{id?}', [StudentController::class, 'store'])->name('store');
    Route::get('/records/{from}/{to}/{keyword?}', [StudentController::class, 'records'])->name('records');
    Route::post('/search', [StudentController::class, 'search'])->name('search');
    Route::get('/show/{id}', [StudentController::class, 'show'])->name('show');
    Route::delete('/destroy/{id}', [StudentController::class, 'destroy'])->name('destroy');
});

Route::prefix('enrollment')->name('enrollment.')->group(function () {
    Route::get('/list', [EnrollmentController::class, 'index'])->name('list');
    Route::get('/form/{id?}', [EnrollmentController::class, 'form'])->name('form');
    Route::post('/store/{id?}', [EnrollmentController::class, 'store'])->name('store');
    Route::post('/store-massive', [EnrollmentController::class, 'storeMassive'])->name('store.massive');
    Route::get('/records/{from}/{to}/{keyword?}', [EnrollmentController::class, 'records'])->name('records');
    Route::post('/search', [EnrollmentController::class, 'search'])->name('search');
    Route::get('/show/{id}', [EnrollmentController::class, 'show'])->name('show');
    Route::delete('/destroy/{codstudent}', [EnrollmentController::class, 'destroy']);
    Route::get('/export/pdf', [EnrollmentController::class, 'exportPdf'])->name('export.pdf');
    Route::get('/export/excel', [EnrollmentController::class, 'exportExcel'])->name('export.excel');

    Route::get('/carnet/{id}', [CarnetPDFController::class, 'generateCarnet'])->name('carnet');
    Route::post('/carnet-masivo', [CarnetPDFController::class, 'generateMassiveCarnets'])->name('carnet.masivo');
    Route::post('/regenerar-carnets', [EnrollmentController::class, 'regenerateCarnets'])->name('regenerar.carnets');
});

Route::prefix('assistance_report')->name('assistance_report.')->group(function () {
    Route::get('/list',                               [AssistanceReportController::class, 'index'])->name('list');
    Route::get('/records/{from}/{to}/{keyword?}',     [AssistanceReportController::class, 'records'])->name('records');
    Route::get('/export/pdf',                         [AssistanceReportController::class, 'exportPdf'])->name('export.pdf');
    Route::get('/export/excel',                       [AssistanceReportController::class, 'exportExcel'])->name('export.excel');
});

Route::prefix('assistance')->name('assistance.')->group(function () {
    Route::get('/list', [AssistanceController::class, 'index'])->name('list');
    Route::get('/form/{id?}', [AssistanceController::class, 'form'])->name('form');
    Route::post('/store/{id?}', [AssistanceController::class, 'store'])->name('store');
    Route::get('/records/{from}/{to}/{keyword?}', [AssistanceController::class, 'records'])->name('records');
    Route::post('/search', [AssistanceController::class, 'search'])->name('search');
    Route::get('/show/{id}', [AssistanceController::class, 'show'])->name('show');
    Route::delete('/destroy/{id}', [AssistanceController::class, 'destroy'])->name('destroy');
    Route::post('/opening', [AssistanceController::class, 'opening'])->name('opening');
    Route::post('/start-exit', [AssistanceController::class, 'startExit'])->name('start-exit');
    Route::post('/closing', [AssistanceController::class, 'closing'])->name('closing');
    Route::patch('/justify/{id}', [AssistanceController::class, 'justify'])->name('justify');
    Route::patch('/mark-present/{id}', [AssistanceController::class, 'markPresent'])->name('mark-present');

    Route::get('/take', [AssistanceController::class, 'take'])->name('take');
    Route::post('/attendance/validate', [AssistanceController::class, 'validateAttendance'])->name('attendance.validate');

    Route::get('/manual',                   [AssistanceController::class, 'manualForm'])->name('manual');
    Route::get('/manual/available-courses', [AssistanceController::class, 'manualAvailableCourses'])->name('manual.available-courses');
    Route::get('/manual/students',          [AssistanceController::class, 'manualStudents'])->name('manual.students');
    Route::post('/manual/store',            [AssistanceController::class, 'storeManual'])->name('manual.store');
});

Route::prefix('course_module')->name('course_module.')->group(function () {
    Route::get('/list',                               [CourseModuleController::class, 'index'])->name('list');
    Route::get('/form/{codcourse?}',                  [CourseModuleController::class, 'form'])->name('form');
    Route::get('/modules/{codcourse}',                [CourseModuleController::class, 'getModules'])->name('modules');
    Route::post('/store/{codcourse}',                 [CourseModuleController::class, 'store'])->name('store');
    Route::get('/records/{from}/{to}/{keyword?}',     [CourseModuleController::class, 'records'])->name('records');
    Route::get('/show/{id}',                          [CourseModuleController::class, 'show'])->name('show');
    Route::delete('/destroy/{id}',                    [CourseModuleController::class, 'destroy'])->name('destroy');
});

Route::prefix('note')->name('note.')->group(function () {
    Route::get('/take',  [NoteController::class, 'take'])->name('take');
    Route::post('/store', [NoteController::class, 'store'])->name('store');
});

Route::prefix('note_report')->name('note_report.')->group(function () {
    Route::get('/list',                           [NoteReportController::class, 'index'])->name('list');
    Route::get('/records/{from}/{to}/{keyword?}', [NoteReportController::class, 'records'])->name('records');
    Route::get('/export/pdf',                     [NoteReportController::class, 'exportPdf'])->name('export.pdf');
    Route::get('/export/excel',                   [NoteReportController::class, 'exportExcel'])->name('export.excel');
});

Route::prefix('course_report')->name('course_report.')->group(function () {
    Route::get('/list',        [CourseReportController::class, 'index'])->name('list');
    Route::post('/export/pdf', [CourseReportController::class, 'exportPdf'])->name('export.pdf');
});

Route::prefix('course')->name('course.')->group(function () {
    Route::get('/list', [CourseController::class, 'index'])->name('list');
    Route::get('/form/{id?}', [CourseController::class, 'form'])->name('form');
    Route::post('/store/{id?}', [CourseController::class, 'store'])->name('store');
    Route::get('/records/{from}/{to}/{keyword?}', [CourseController::class, 'records'])->name('records');
    Route::post('/search', [CourseController::class, 'search'])->name('search');
    Route::get('/show/{id}', [CourseController::class, 'show'])->name('show');
    Route::delete('/destroy/{codstudent}', [CourseController::class, 'destroy']);

    Route::patch('/toggle-show-active/{id}', [CourseController::class, 'toggleShowActive'])
        ->name('toggleShowActive');
});

Route::prefix('user_course')->name('user_course.')->group(function () {
    Route::get('/list', [UserCourseController::class, 'index'])->name('list');
    Route::get('/form/{id?}', [UserCourseController::class, 'form'])->name('form');
    Route::post('/store/{id?}', [UserCourseController::class, 'store'])->name('store');
    Route::get('/records/{from}/{to}/{keyword?}', [UserCourseController::class, 'records'])->name('records');
    Route::post('/search', [UserCourseController::class, 'search'])->name('search');
    Route::get('/show/{id}', [UserCourseController::class, 'show'])->name('show');
    Route::delete('/destroy/{id}', [UserCourseController::class, 'destroy'])->name('destroy');
});

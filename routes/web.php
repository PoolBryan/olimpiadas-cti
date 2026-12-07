<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Guest\UploadPhotoController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

// Cualquier ruta inexistente vuelve al inicio
Route::fallback(fn () => redirect('/'));

Route::get('/', [HomeController::class, 'index'])->name('home')->middleware('auth');
Route::get('/logout', [LoginController::class, 'logout'])->name('logout');

Route::prefix('login')->group(function () {
    Route::get('/', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/', [LoginController::class, 'login'])->name('login.post');
});

// Página pública para que los padres suban la foto del estudiante
Route::prefix('guest')->group(function () {
    Route::get('/upload-photo',          [UploadPhotoController::class, 'index'])->name('guest.upload-photo.index');
    Route::post('/upload-photo/search',  [UploadPhotoController::class, 'search'])->name('guest.upload-photo.search');
    Route::post('/upload-photo/store',   [UploadPhotoController::class, 'store'])->name('guest.upload-photo.store');
});

// Módulos del sistema (requieren sesión)
Route::middleware('auth')->group(base_path('routes/modules.php'));

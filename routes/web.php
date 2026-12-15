<?php

use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClinicalServiceController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');

// Autenticação & Recuperação Institucional
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');
Route::post('/auth/register', [AuthController::class, 'register'])->name('auth.register');
Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
Route::post('/auth/forgot/find', [AuthController::class, 'findAccount'])->name('auth.forgot.find');
Route::post('/auth/forgot/verify', [AuthController::class, 'verifyRecoveryCode'])->name('auth.forgot.verify');
Route::post('/auth/forgot/reset', [AuthController::class, 'resetPassword'])->name('auth.forgot.reset');

// Páginas do Painel Clínico (WEB e ADMIN)
Route::middleware(['auth', 'role:WEB,ADMIN'])->group(function () {
    Route::get('/dashboard', [PageController::class, 'dashboard'])->name('dashboard');
    Route::get('/servicos', [PageController::class, 'services'])->name('services.index');
    Route::get('/produtos', [PageController::class, 'services']);
    Route::get('/especialidades', [PageController::class, 'specialties'])->name('specialties.index');
    Route::get('/categorias', [PageController::class, 'specialties']);
    Route::get('/atendimentos', [PageController::class, 'attendances'])->name('attendances.index');
    Route::get('/dispensacoes', [PageController::class, 'attendances']);
    Route::get('/relatorios', [PageController::class, 'reports'])->name('reports.index');
    Route::get('/perfil', [PageController::class, 'profile'])->name('profile.index');

    // API interna autenticada por sessão + CSRF
    Route::prefix('api/v1')->group(function () {
        Route::get('/bootstrap', [ReportController::class, 'bootstrap']);

        Route::get('/services', [ClinicalServiceController::class, 'index']);
        Route::post('/services', [ClinicalServiceController::class, 'store']);
        Route::put('/services/{code}', [ClinicalServiceController::class, 'update']);
        Route::patch('/services/{code}/quantity', [ClinicalServiceController::class, 'adjustQuantity']);
        Route::delete('/services/{code}', [ClinicalServiceController::class, 'destroy']);

        Route::get('/attendances', [AttendanceController::class, 'index']);
        Route::post('/attendances', [AttendanceController::class, 'store']);

        Route::get('/reports/export-csv', [ReportController::class, 'exportCsv']);

        Route::get('/profile', [ProfileController::class, 'show']);
        Route::put('/profile', [ProfileController::class, 'update']);
    });
});

// Direção Clínica & Auditoria (apenas ADMIN)
Route::middleware(['auth', 'role:ADMIN'])->group(function () {
    Route::get('/admin', [PageController::class, 'admin'])->name('admin.index');

    Route::prefix('api/v1/admin')->group(function () {
        Route::get('/users', [AdminUserController::class, 'index']);
        Route::post('/users', [AdminUserController::class, 'store']);
        Route::put('/users/{code}', [AdminUserController::class, 'update']);
        Route::delete('/users/{code}', [AdminUserController::class, 'destroy']);
    });
});

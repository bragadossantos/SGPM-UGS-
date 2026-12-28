<?php

use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClinicalServiceController;
use App\Http\Controllers\CommunicationController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');

// Autenticação & Recuperação Institucional
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('auth.login');
Route::post('/auth/register', [AuthController::class, 'register'])->name('auth.register');
Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
Route::post('/auth/forgot/find', [AuthController::class, 'findAccount'])->middleware('throttle:5,1')->name('auth.forgot.find');
Route::post('/auth/forgot/verify', [AuthController::class, 'verifyRecoveryCode'])->middleware('throttle:5,1')->name('auth.forgot.verify');
Route::post('/auth/forgot/reset', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1')->name('auth.forgot.reset');

// Páginas da Enfermaria / Primeiros Socorros (WEB e ADMIN)
Route::middleware(['auth', 'role:WEB,ADMIN'])->group(function () {
    Route::get('/dashboard', [PageController::class, 'dashboard'])->name('dashboard');
    Route::get('/servicos', [PageController::class, 'services'])->name('services.index');
    Route::get('/produtos', [PageController::class, 'services']);
    Route::get('/especialidades', [PageController::class, 'specialties'])->name('specialties.index');
    Route::get('/categorias', [PageController::class, 'specialties']);
    Route::get('/atendimentos', [PageController::class, 'attendances'])->name('attendances.index');
    Route::get('/dispensacoes', [PageController::class, 'attendances']);

    // FE-U3: Ecrã de Utentes
    Route::get('/utentes', [PageController::class, 'patients'])->name('patients.index');

    Route::get('/relatorios', [PageController::class, 'reports'])->name('reports.index');
    Route::get('/perfil', [PageController::class, 'profile'])->name('profile.index');

    Route::prefix('api/v1')->group(function () {
        Route::get('/bootstrap', [ReportController::class, 'bootstrap']);

        // RF11 & RF12: Medicamentos (FEFO + Descarte) e Materiais
        Route::get('/services', [ClinicalServiceController::class, 'index']);
        Route::post('/services', [ClinicalServiceController::class, 'store']);
        Route::put('/services/{code}', [ClinicalServiceController::class, 'update']);
        Route::patch('/services/{code}/quantity', [ClinicalServiceController::class, 'adjustQuantity']);
        Route::post('/services/{code}/discard', [ClinicalServiceController::class, 'discard']);
        Route::delete('/services/{code}', [ClinicalServiceController::class, 'destroy']);

        // RF01, RF02, RF04, RF09, RF15: Utentes e Histórico
        Route::get('/patients', [PatientController::class, 'index']);
        Route::post('/patients', [PatientController::class, 'store']);
        Route::put('/patients/{code}', [PatientController::class, 'update']);
        Route::get('/patients/{code}/history', [PatientController::class, 'history']);

        // RF03, RF05-RF10, RF15: Atendimentos, Triagem Manchester/Glasgow, Sinais Vitais, Reincidência
        Route::get('/attendances', [AttendanceController::class, 'index']);
        Route::post('/attendances', [AttendanceController::class, 'store']);

        // RF14: Comunicações (encarregados e apoio ao estudante)
        Route::get('/communications', [CommunicationController::class, 'index']);
        Route::post('/communications', [CommunicationController::class, 'store']);

        // RF13: Relatórios diários, semanais e mensais + CSV gratuito
        Route::get('/reports/statistics', [ReportController::class, 'statistics']);
        Route::get('/reports/export-csv', [ReportController::class, 'exportCsv']);
        Route::get('/reports/attendances-csv', [ReportController::class, 'exportAttendancesCsv']);

        Route::get('/profile', [ProfileController::class, 'show']);
        Route::put('/profile', [ProfileController::class, 'update']);
    });
});

// Serviço de Psicologia — Acesso Separado e Confidencial (Sec. 6)
Route::middleware(['auth', 'role:PSICOLOGIA,ADMIN'])->group(function () {
    Route::get('/psicologia', [PageController::class, 'psychology'])->name('psychology.index');
    Route::get('/api/v1/psychology/notifications', [CommunicationController::class, 'index']);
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

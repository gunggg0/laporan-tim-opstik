<?php

use App\Http\Controllers\AgendaController;
use App\Http\Controllers\AiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('auth.login');
    Route::post('/login', [AuthController::class, 'login'])->name('auth.login.post');
});

Route::middleware(['auth', 'session.timeout'])->group(function (): void {
    // Authentication & Profile
    Route::post('/logout', [AuthController::class, 'logout'])->name('auth.logout');
    Route::get('/session-check', [AuthController::class, 'sessionCheck'])->name('auth.session-check');
    Route::post('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');
    Route::post('/profile/password', [AuthController::class, 'updatePassword'])->name('profile.password');

    // Laporan CRUD, Preview, Word Export, History & Activity Logs
    Route::get('/', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/create', [LaporanController::class, 'create'])->name('laporan.create');
    Route::post('/laporan', [LaporanController::class, 'store'])->name('laporan.store');
    Route::post('/laporan/bulk-delete', [LaporanController::class, 'bulkDelete'])->name('laporan.bulk-delete');
    Route::get('/laporan/preview', [LaporanController::class, 'preview'])->name('laporan.preview');
    Route::get('/laporan/download', [LaporanController::class, 'download'])->name('laporan.download');
    Route::get('/laporan/{laporan}/edit', [LaporanController::class, 'edit'])->name('laporan.edit');
    Route::put('/laporan/{laporan}', [LaporanController::class, 'update'])->name('laporan.update');
    Route::delete('/laporan/{laporan}', [LaporanController::class, 'destroy'])->name('laporan.destroy');
    Route::get('/history', [LaporanController::class, 'history'])->name('laporan.history');
    Route::get('/logs', [LaporanController::class, 'logs'])->name('logs.index');

    // Local AI Description Recommendation
    Route::post('/ai/recommend-description', [AiController::class, 'recommend'])->name('ai.recommend');

    // Analytics Dashboard (all authenticated roles)
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('role:admin,pimpinan,anggota,member')
        ->name('dashboard.index');

    // User Management (admin only)
    Route::middleware('role:admin')->group(function (): void {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });

    // Kalender & Agenda
    Route::get('/kalender', [AgendaController::class, 'index'])->name('agenda.index');
    Route::get('/agenda', fn () => redirect()->route('agenda.index'));
    Route::get('/kalender/events', [AgendaController::class, 'events'])->name('agenda.events');
    Route::get('/kalender/summary', [AgendaController::class, 'summary'])->name('agenda.summary');
    Route::get('/kalender/agendas/{agenda}', [AgendaController::class, 'show'])->name('agenda.show');
    Route::post('/kalender/agendas', [AgendaController::class, 'store'])->name('agenda.store');
    Route::delete('/kalender/agendas/{agenda}', [AgendaController::class, 'destroy'])->name('agenda.destroy');

    // Static Information Pages
    Route::get('/syarat-ketentuan', [PageController::class, 'terms'])->name('pages.terms');
    Route::get('/hak-cipta', [PageController::class, 'copyright'])->name('pages.copyright');
    Route::get('/faq', [PageController::class, 'faq'])->name('pages.faq');
});

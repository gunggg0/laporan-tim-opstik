<?php

use App\Http\Controllers\AgendaController;
use App\Http\Controllers\AiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\FinanceGateController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LaporanImportController;
use App\Http\Controllers\MasterDataController;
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

    // Import Laporan (Excel / Google Sheets + GDrive Evidence) & Form Helpers (non-pimpinan)
    Route::middleware('role:admin,anggota,member')->group(function (): void {
        Route::get('/laporan/import', [LaporanImportController::class, 'index'])->name('laporan.import');
        Route::get('/laporan/import/template', [LaporanImportController::class, 'template'])->name('laporan.import.template');
        Route::post('/laporan/import/preview', [LaporanImportController::class, 'preview'])->name('laporan.import.preview');
        Route::post('/laporan/import/process-row', [LaporanImportController::class, 'processRow'])->name('laporan.import.process-row');
        Route::post('/laporan/check-duplicate', [LaporanController::class, 'checkDuplicate'])->name('laporan.check-duplicate');
        Route::post('/laporan/gdrive-fetch', [LaporanController::class, 'fetchGdriveEvidence'])->name('laporan.gdrive-fetch');
    });

    Route::get('/laporan/{laporan}/duplicate', [LaporanController::class, 'duplicate'])->name('laporan.duplicate');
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

    // User Management & Master Data OpsTIK (admin only)
    Route::middleware('role:admin')->group(function (): void {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        Route::get('/master-data', [MasterDataController::class, 'index'])->name('master-data.index');
        Route::post('/master-data', [MasterDataController::class, 'store'])->name('master-data.store');
        Route::put('/master-data/{item}', [MasterDataController::class, 'update'])->name('master-data.update');
        Route::delete('/master-data/{item}', [MasterDataController::class, 'destroy'])->name('master-data.destroy');
    });

    // Private F&P PIN Gate (per-user isolated personal finance & portfolio)
    Route::prefix('finance')->name('finance.')->group(function (): void {
        Route::get('/lock', [FinanceGateController::class, 'showLock'])->name('lock');
        Route::post('/pin/setup', [FinanceGateController::class, 'setupPin'])->name('pin.setup');
        Route::post('/pin/verify', [FinanceGateController::class, 'verifyPin'])->name('pin.verify');
        Route::post('/lock-now', [FinanceGateController::class, 'lockNow'])->name('lock-now');
    });

    // Private F&P Protected Workspace (requires verified 6-digit PIN within 15 min idle)
    Route::middleware('finance.pin')->prefix('finance')->name('finance.')->group(function (): void {
        Route::get('/', [FinanceController::class, 'index'])->name('index');
        Route::put('/settings', [FinanceController::class, 'updateSettings'])->name('settings.update');

        Route::post('/accounts', [FinanceController::class, 'storeAccount'])->name('accounts.store');
        Route::put('/accounts/{account}', [FinanceController::class, 'updateAccount'])->name('accounts.update');
        Route::delete('/accounts/{account}', [FinanceController::class, 'destroyAccount'])->name('accounts.destroy');

        Route::post('/transactions', [FinanceController::class, 'storeTransaction'])->name('transactions.store');
        Route::delete('/transactions/{transaction}', [FinanceController::class, 'destroyTransaction'])->name('transactions.destroy');

        Route::post('/assets', [FinanceController::class, 'storeAsset'])->name('assets.store');
        Route::put('/assets/{asset}', [FinanceController::class, 'updateAsset'])->name('assets.update');
        Route::delete('/assets/{asset}', [FinanceController::class, 'destroyAsset'])->name('assets.destroy');

        Route::post('/liabilities', [FinanceController::class, 'storeLiability'])->name('liabilities.store');
        Route::put('/liabilities/{liability}', [FinanceController::class, 'updateLiability'])->name('liabilities.update');
        Route::delete('/liabilities/{liability}', [FinanceController::class, 'destroyLiability'])->name('liabilities.destroy');

        Route::post('/sync-prices', [FinanceController::class, 'syncPrices'])->name('sync-prices');
        Route::post('/snapshots', [FinanceController::class, 'storeSnapshot'])->name('snapshots.store');
        Route::post('/chat', [FinanceController::class, 'chatAi'])->middleware('throttle:30,1')->name('chat');
        Route::delete('/chat', [FinanceController::class, 'clearChatAi'])->name('chat.clear');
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

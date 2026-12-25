<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HeadmasterController;
use App\Http\Controllers\LetterArchiveController;
use App\Http\Controllers\LetterAttachmentController;
use App\Http\Controllers\LetterBatchController;
use App\Http\Controllers\LetterRequestController;
use App\Http\Controllers\SklController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentImportController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('role:admin')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('/users', [DashboardController::class, 'adminUsers'])->name('users.index');
        });

    Route::middleware('role:student')
        ->prefix('student')
        ->name('student.')
        ->group(function () {
            Route::get('/', [DashboardController::class, 'student'])->name('dashboard');
        });

    Route::middleware('role:tu,admin')
        ->prefix('tu')
        ->name('tu.')
        ->group(function () {
            Route::get('/', [DashboardController::class, 'tu'])->name('dashboard');
        });

    Route::middleware('role:operator,admin')
        ->prefix('operator')
        ->name('operator.')
        ->group(function () {
            Route::get('/', [DashboardController::class, 'operator'])->name('dashboard');
        });

    Route::middleware('role:headmaster,admin')
        ->prefix('headmaster')
        ->name('headmaster.')
        ->group(function () {
            Route::get('/', [HeadmasterController::class, 'index'])->name('dashboard');
            Route::post('/batch-approve', [HeadmasterController::class, 'batchApprove'])->name('batch-approve');
            Route::post('/reminders/read', [HeadmasterController::class, 'markRemindersRead'])->name('reminders.read');
        });

    Route::middleware('role:curriculum,admin')
        ->prefix('curriculum')
        ->name('curriculum.')
        ->group(function () {
            Route::get('/', [DashboardController::class, 'curriculum'])->name('dashboard');
        });

    // Modul Master Siswa & Import (FR-02)
    Route::prefix('students')
        ->name('students.')
        ->group(function () {
            Route::middleware('role:operator,tu,admin')->group(function () {
                Route::get('/', [StudentController::class, 'index'])->name('index');
                Route::get('/lookup', [StudentController::class, 'lookup'])->name('lookup');
                Route::get('/search', [StudentController::class, 'search'])->name('search');
                Route::get('/{student}/autofill', [StudentController::class, 'autofill'])->name('autofill');
            });

            Route::middleware('role:operator,admin')->group(function () {
                Route::get('/import', [StudentImportController::class, 'create'])->name('import.create');
                Route::post('/import', [StudentImportController::class, 'store'])->name('import.store');
                Route::get('/import/sample', [StudentImportController::class, 'downloadSample'])->name('import.sample');
                Route::get('/imports/{importLog}', [StudentImportController::class, 'show'])->name('imports.show');
            });
        });

    // Modul Pola A - SKSA Kegiatan Sekolah (FR-01 & FR-05)
    Route::prefix('letters')
        ->name('letters.')
        ->group(function () {
            Route::get('/', [LetterRequestController::class, 'index'])->name('index');

            Route::middleware('role:student,tu,admin')->group(function () {
                Route::get('/activity/create', [LetterRequestController::class, 'create'])->name('activity.create');
                Route::post('/activity', [LetterRequestController::class, 'store'])->name('activity.store');
                Route::get('/{letterRequest}/edit', [LetterRequestController::class, 'edit'])->name('activity.edit');
                Route::put('/{letterRequest}', [LetterRequestController::class, 'update'])->name('activity.update');
            });

            Route::get('/{letterRequest}', [LetterRequestController::class, 'show'])->name('show');

            Route::middleware('role:tu,headmaster,admin')->group(function () {
                Route::post('/{letterRequest}/transition', [LetterRequestController::class, 'transition'])->name('transition');
            });
        });

    // Unduhan lampiran privat terproteksi Policy (anti-IDOR)
    Route::get('/attachments/{attachment}/download', [LetterAttachmentController::class, 'download'])
        ->name('attachments.download');

    // Modul Pola B - Batch Kolektif PKH/PIP & Staging SRIKANDI (FR-03)
    Route::prefix('batches')
        ->name('batches.')
        ->group(function () {
            Route::middleware('role:tu,operator,headmaster,admin')->group(function () {
                Route::get('/', [LetterBatchController::class, 'index'])->name('index');
                Route::get('/{batch}', [LetterBatchController::class, 'show'])->name('show')->whereNumber('batch');
            });

            Route::middleware('role:tu,admin')->group(function () {
                Route::get('/create', [LetterBatchController::class, 'create'])->name('create');
                Route::post('/', [LetterBatchController::class, 'store'])->name('store');
                Route::get('/{batch}/export/{format}', [LetterBatchController::class, 'export'])
                    ->name('export')
                    ->whereNumber('batch')
                    ->whereIn('format', ['csv', 'xlsx']);
                Route::post('/{batch}/srikandi-numbers', [LetterBatchController::class, 'storeSrikandiNumbers'])
                    ->name('srikandi-numbers.store')
                    ->whereNumber('batch');
            });
        });

    // Modul Arsip, Cetak Hard File & Serah Terima (FR-06)
    Route::prefix('archives')
        ->name('archives.')
        ->group(function () {
            Route::middleware('role:tu,operator,headmaster,curriculum,admin')->group(function () {
                Route::get('/', [LetterArchiveController::class, 'index'])->name('index');
                Route::get('/{archive}', [LetterArchiveController::class, 'show'])->name('show')->whereNumber('archive');
                Route::get('/{archive}/print', [LetterArchiveController::class, 'print'])->name('print')->whereNumber('archive');
                Route::get('/{archive}/pdf', [LetterArchiveController::class, 'downloadPdf'])->name('pdf')->whereNumber('archive');
            });

            Route::middleware('role:tu,admin')->group(function () {
                Route::post('/{archive}/handover', [LetterArchiveController::class, 'handover'])
                    ->name('handover')
                    ->whereNumber('archive');
            });
        });

    // Fondasi Ekspansi Modul SKL (Fase Lanjutan / Draft)
    Route::middleware('role:curriculum,tu,operator,admin')
        ->prefix('skl')
        ->name('skl.')
        ->group(function () {
            Route::get('/', [SklController::class, 'index'])->name('index');
            Route::post('/{student}', [SklController::class, 'upsert'])->name('upsert')->whereNumber('student');
        });
});

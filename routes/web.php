<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\CompanieController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DocumentApprovalController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// --- GUEST ---
Route::middleware('guest')->get('/', function () {
    return view('auth.login');
})->name('login');

// --- AUTHENTIFIED ---
Route::middleware(['auth'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // --- MODULE DOCUMENTS (Accessible par tous selon les permissions internes du Controller) ---
    Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::get('documents/{document}/preview', [DocumentController::class, 'preview'])->name('documents.preview');
    Route::get('documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');

    Route::middleware(['can:creer archives'])->post('documents', [DocumentController::class, 'store'])->name('documents.store');
    Route::middleware(['can:modifier archives'])->put('documents/{document}', [DocumentController::class, 'update'])->name('documents.update');

    Route::resource('documents', DocumentController::class)->except(['create', 'show', 'edit', 'store', 'update']);
    Route::post('documents/{document}/approvals', [DocumentApprovalController::class, 'store'])->name('approvals.store');

    // Corbeille Documents
    Route::prefix('trash/documents')->name('documents.')->group(function () {
        Route::get('/', [DocumentController::class, 'trashed'])->name('trashed');
        Route::patch('/{id}/restore', [DocumentController::class, 'restore'])->name('restore');
        Route::delete('/{id}/force-delete', [DocumentController::class, 'forceDelete'])->name('force-delete');
    });

    // --- MODULE UTILISATEURS (Ouvert aux Directeurs via 'can') ---
    Route::middleware(['can:voir utilisateurs'])->group(function () {
        Route::resource('users', UserController::class)->except(['create', 'show', 'edit']);
        Route::get('/users/trashed', [UserController::class, 'trashed'])->name('users.trashed');
        Route::patch('users/{id}/restore', [UserController::class, 'restore'])->name('users.restore');
        Route::delete('users/{id}/force-delete', [UserController::class, 'forceDelete'])->name('users.force-delete');
    });

    // --- MODULE STRUCTURES (Départements & Services) ---
    Route::middleware(['can:voir structures'])->group(function () {
        Route::resource('departments', DepartmentController::class)->except(['create', 'show', 'edit']);
    });

    Route::middleware(['can:voir structures'])->group(function () {
        Route::resource('services', ServiceController::class)->except(['create', 'show', 'edit']);
    });

    // --- MODULE ADMINISTRATION STRICTE (Admin Système uniquement) ---
    Route::middleware(['role:Administrateur système'])->group(function () {
        Route::resource('companies', CompanieController::class)->except(['create', 'show', 'edit']);
        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('logs.index');
        Route::post('documents/{document}/archive', [DocumentController::class, 'archiveStatus'])->name('documents.archive-status');
    });
});

<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\CompanieController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DocumentApprovalController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DocumentShareController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\ConfigurationController;
use Illuminate\Support\Facades\Route;

// =========================================================================
Route::middleware('guest')->get('/', function () {
    return view('auth.login');
})->name('login');

// =========================================================================
// 2. ESPACE AUTHENTIFIÉ (AUTH)
// =========================================================================
Route::middleware(['auth'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ---------------------------------------------------------------------
    // MODULE : MON PROFIL
    // ---------------------------------------------------------------------
    Route::get('/mon-profil', [ProfileController::class, 'index'])->name('profile.index');
    Route::post('/mon-profil/update', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/mon-profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // ---------------------------------------------------------------------
    // MODULE : DOCUMENTS (ORDRE STRUCTURÉ STRICT)
    // ---------------------------------------------------------------------

    // A. URLs Statiques (Priorité maximale)
    Route::get('documents/shared-with-me', [DocumentController::class, 'sharedWithMe'])->name('documents.shared');
    Route::get('documents/create-internal', [DocumentController::class, 'createInternal'])->name('documents.create_internal');
    Route::post('documents/store-internal', [DocumentController::class, 'storeInternal'])->name('documents.store_internal');

    // B. Corbeille Documents (Prefix & Group)
    Route::prefix('trash/documents')->name('documents.')->group(function () {
        Route::get('/', [DocumentController::class, 'trashed'])->name('trashed');
        Route::patch('/{id}/restore', [DocumentController::class, 'restore'])->name('restore');
        Route::delete('/{id}/force-delete', [DocumentController::class, 'forceDelete'])->name('force-delete');
    });

    // C. Actions Spécifiques avec Variables Dynamiques
    Route::get('documents/{document}/preview', [DocumentController::class, 'preview'])->name('documents.preview');

    // 🌟 Sécurité téléchargement (Utilise l'ID brut pour court-circuiter le binding automatique)
    Route::get('documents/{id}/download', [DocumentController::class, 'download'])->name('documents.download');

    Route::get('documents/{document}/edit-internal', [DocumentController::class, 'editInternal'])->name('documents.edit_internal');
    Route::put('documents/{document}/update-internal', [DocumentController::class, 'updateInternal'])->name('documents.update_internal');

    Route::post('documents/{document}/share', [DocumentShareController::class, 'store'])->name('documents.share.store');
    Route::post('documents/{document}/sign', [DocumentController::class, 'sign'])->name('documents.sign');
    Route::post('documents/{document}/approvals', [DocumentApprovalController::class, 'store'])->name('approvals.store');

    // D. Ressources et Listes Standards (En dernier dans le bloc)
    Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::middleware(['can:creer archives'])->post('documents', [DocumentController::class, 'store'])->name('documents.store');
    Route::middleware(['can:modifier archives'])->put('documents/{document}', [DocumentController::class, 'update'])->name('documents.update');

    Route::resource('documents', DocumentController::class)->except(['create', 'show', 'edit', 'store', 'update']);
    Route::delete('/shares/{share}', [DocumentShareController::class, 'destroy'])->name('documents.share.destroy');

    // ---------------------------------------------------------------------
    // MODULE : UTILISATEURS (Gestion de la Corbeille et des Ressources)
    // ---------------------------------------------------------------------
    Route::middleware(['can:voir utilisateurs'])->group(function () {
        // La route statique de la corbeille doit impérativement être AVANT le resource
        Route::get('/users/trashed', [UserController::class, 'trashed'])->name('users.trashed');

        // Routes spécifiques avec ID
        Route::patch('users/{id}/restore', [UserController::class, 'restore'])->name('users.restore');
        Route::delete('users/{id}/force-delete', [UserController::class, 'forceDelete'])->name('users.force-delete');

        // Resource d'utilisateurs
        Route::resource('users', UserController::class)->except(['create', 'show', 'edit']);
    });

    // ---------------------------------------------------------------------
    // MODULE : STRUCTURES (Départements & Services)
    // ---------------------------------------------------------------------
    Route::middleware(['can:voir structures'])->group(function () {
        Route::resource('departments', DepartmentController::class)->except(['create', 'show', 'edit']);
        Route::resource('services', ServiceController::class)->except(['create', 'show', 'edit']);
    });

    // ---------------------------------------------------------------------
    // MODULE : ADMINISTRATION STRICTE (Rôles & Logs globaux)
    // ---------------------------------------------------------------------
    Route::middleware(['role:Administrateur système'])->group(function () {
        // URLs Statiques d'administration
        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('logs.index');
        Route::get('/admin/logs/signatures', [ActivityLogController::class, 'signatures'])->name('logs.signatures');

        // Actions spécifiques
        Route::post('documents/{document}/archive', [DocumentController::class, 'archiveStatus'])->name('documents.archive-status');
        Route::get('/settings/configuration', [ConfigurationController::class, 'index'])->name('config.index');
        Route::put('/settings/configuration', [ConfigurationController::class, 'update'])->name('config.update');
        // Resource Entreprises
        Route::resource('companies', CompanieController::class)->except(['create', 'show', 'edit']);
    });
});

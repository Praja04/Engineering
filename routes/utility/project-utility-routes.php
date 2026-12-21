<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Utility\EngUtilityProjectController;

Route::middleware(['auth'])->prefix('utility/project')->name('utility.project.')->group(function () {
    // ── 1. Dashboard (Dipisah sesuai request user) ──
    Route::get('/dashboard', [EngUtilityProjectController::class, 'dashboard'])
        ->name('dashboard')
        ->middleware('permission:project_utility_dashboard');

    // ── 1b. Roadmap Timeline Mingguan & View Flow/Schedule (Akses Dashboard atau Menu) ──
    Route::middleware('permission:project_utility_dashboard,project_utility_menu')->group(function () {
        Route::get('/roadmap', [EngUtilityProjectController::class, 'roadmap'])->name('roadmap');
        Route::get('/roadmap-data', [EngUtilityProjectController::class, 'roadmapData'])->name('roadmap.data');
        Route::get('/flow-documents/{docId}', [EngUtilityProjectController::class, 'downloadFlowDocument'])->name('flow.document.download');
    });

    // ── 2. Data Project, Form, Master, Tracking & Mutations ──
    Route::middleware('permission:project_utility_menu')->group(function () {
        Route::get('/data', [EngUtilityProjectController::class, 'data'])->name('data');
        Route::get('/', [EngUtilityProjectController::class, 'data'])->name('index');

        // ── 3. Form Project (Input & Edit), Export & Import ──
        Route::get('/form', [EngUtilityProjectController::class, 'create'])->name('form');
        Route::get('/create', [EngUtilityProjectController::class, 'create'])->name('create');
        Route::post('/', [EngUtilityProjectController::class, 'store'])->name('store');
        Route::get('/template', [EngUtilityProjectController::class, 'downloadTemplate'])->name('template');
        Route::get('/export', [EngUtilityProjectController::class, 'exportExcel'])->name('export');
        Route::post('/import', [EngUtilityProjectController::class, 'import'])->name('import');

        // ── 5. Master Data (Area & Kategori) ── (static routes BEFORE /{id})
        Route::get('/master', [EngUtilityProjectController::class, 'master'])->name('master');
        Route::post('/master/area', [EngUtilityProjectController::class, 'storeArea'])->name('master.area.store');
        Route::put('/master/area/{id}', [EngUtilityProjectController::class, 'updateArea'])->name('master.area.update');
        Route::delete('/master/area/{id}', [EngUtilityProjectController::class, 'destroyArea'])->name('master.area.destroy');

        Route::post('/master/category', [EngUtilityProjectController::class, 'storeCategory'])->name('master.category.store');
        Route::put('/master/category/{id}', [EngUtilityProjectController::class, 'updateCategory'])->name('master.category.update');
        Route::delete('/master/category/{id}', [EngUtilityProjectController::class, 'destroyCategory'])->name('master.category.destroy');

        // ── Delete Flow Document ──
        Route::delete('/flow-documents/{docId}', [EngUtilityProjectController::class, 'destroyFlowDocument'])->name('flow.document.destroy');

        // ── Wildcard /{id} routes (mutations) ──
        Route::get('/{id}/edit', [EngUtilityProjectController::class, 'edit'])->name('edit');
        Route::put('/{id}', [EngUtilityProjectController::class, 'update'])->name('update');
        Route::delete('/{id}', [EngUtilityProjectController::class, 'destroy'])->name('destroy');

        // ── 4. Progress Update, History Logs, 5-Phase Flows & Fase 3 Weekly Schedules ──
        Route::post('/{id}/progress', [EngUtilityProjectController::class, 'updateProgress'])->name('progress.update');
        Route::get('/{id}/history', [EngUtilityProjectController::class, 'history'])->name('history');

        Route::post('/{id}/flows/{flowId}', [EngUtilityProjectController::class, 'updateFlow'])->name('flows.update');
        Route::post('/{id}/flows/{flowId}/documents', [EngUtilityProjectController::class, 'uploadFlowDocument'])->name('flows.documents.store');

        Route::post('/{id}/schedules', [EngUtilityProjectController::class, 'storeSchedule'])->name('schedules.store');
        Route::put('/{id}/schedules/{scheduleId}', [EngUtilityProjectController::class, 'updateSchedule'])->name('schedules.update');
        Route::delete('/{id}/schedules/{scheduleId}', [EngUtilityProjectController::class, 'destroySchedule'])->name('schedules.destroy');
    });

    // ── Read-only Tracking / Flows / Schedules (Akses Dashboard atau Menu, diletakkan setelah route statis) ──
    Route::middleware('permission:project_utility_dashboard,project_utility_menu')->group(function () {
        Route::get('/{id}/tracking', [EngUtilityProjectController::class, 'tracking'])->name('tracking');
        Route::get('/{id}/flows', [EngUtilityProjectController::class, 'getFlows'])->name('flows.index');
        Route::get('/{id}/schedules', [EngUtilityProjectController::class, 'getSchedules'])->name('schedules.index');
    });
});

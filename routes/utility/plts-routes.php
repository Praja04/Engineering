<?php

use App\Http\Controllers\Utility\PltsController;
use Illuminate\Support\Facades\Route;

Route::prefix('utility/plts')->name('plts.')->group(function () {
    Route::get('/', [PltsController::class, 'index'])->name('index');
    Route::get('/json', [PltsController::class, 'getData'])->name('json');
    Route::post('/store', [PltsController::class, 'store'])->name('store');
    Route::put('/update/{id}', [PltsController::class, 'update'])->name('update');
    Route::delete('/delete/{id}', [PltsController::class, 'destroy'])->name('destroy');
    Route::post('/upload-excel', [PltsController::class, 'uploadExcel'])->name('upload-excel');
    Route::get('/download-template', [PltsController::class, 'downloadTemplate'])->name('download-template');
});

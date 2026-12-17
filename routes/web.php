<?php

use App\Http\Controllers\Admin\EstadisticasController;
use App\Http\Controllers\Admin\InformeEstadisticasController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\CatalogoTramitesController;
use Illuminate\Support\Facades\Route;

Route::get('/', CatalogoTramitesController::class)->name('connacionales.index');

Route::get('/connacionales', function () {
    return redirect()->route('connacionales.index');
});

Route::post('/analytics/events', [AnalyticsController::class, 'store'])
    ->middleware('throttle:120,1')->name('analytics.events');

Route::middleware(['auth.basic', 'can:view-analytics'])->prefix('admin/estadisticas')->name('admin.estadisticas.')->group(function (): void {
    Route::get('/', [EstadisticasController::class, 'index'])->name('index');
    Route::get('/datos', [EstadisticasController::class, 'data'])->name('data');
    Route::get('/informe', InformeEstadisticasController::class)->name('informe');
});

<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $catalogo = require resource_path('data/connacionales.php');
    $servicios = collect($catalogo['servicios'])->where('activo', true)->values();

    return view('connacionales.index', [
        'categorias' => $catalogo['categorias'],
        'servicios' => $servicios,
        'dependencias' => $servicios->pluck('dependencia')->unique()->sort()->values(),
        'ventanilla' => config('connacionales.ventanilla'),
    ]);
})->name('connacionales.index');

Route::get('/connacionales', function () {
    return redirect()->route('connacionales.index');
});

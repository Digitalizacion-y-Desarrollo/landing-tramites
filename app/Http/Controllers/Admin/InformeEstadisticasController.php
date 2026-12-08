<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\EstadisticasFilterRequest;
use App\Services\EstadisticasService;
use App\Services\InformeEstadisticasService;
use Illuminate\Contracts\View\View;

class InformeEstadisticasController extends Controller
{
    public function __invoke(
        EstadisticasFilterRequest $request,
        EstadisticasService $estadisticas,
        InformeEstadisticasService $informe
    ): View {
        $datos = $estadisticas->report($request->validated());

        return view('admin.estadisticas.informe', [
            'datos' => $datos,
            'analisis' => $informe->build($datos),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\EstadisticasFilterRequest;
use App\Services\EstadisticasService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

class EstadisticasController extends Controller
{
    public function index(): View
    {
        return view('admin.estadisticas.index');
    }

    public function data(EstadisticasFilterRequest $request, EstadisticasService $service): JsonResponse
    {
        return response()->json($service->report($request->validated()));
    }
}

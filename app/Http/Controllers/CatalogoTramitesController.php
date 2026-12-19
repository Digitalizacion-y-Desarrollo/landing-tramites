<?php

namespace App\Http\Controllers;

use App\Models\CategoriaTramite;
use App\Models\Tramite;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class CatalogoTramitesController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): View
    {
        $categorias = CategoriaTramite::query()
            ->whereHas('tramites', fn (Builder $query): Builder => $query->disponibles())
            ->orderBy('orden')->orderBy('id')->get()->keyBy('clave');
        $clavesPorId = $categorias->pluck('clave', 'id');
        $servicios = Tramite::query()->disponibles()->whereIn('categoria_tramite_id', $clavesPorId->keys())->orderBy('orden')->orderBy('id')->get()->map(
            fn (Tramite $tramite): array => [
                'id' => $tramite->identificador,
                'categoria' => $clavesPorId[$tramite->categoria_tramite_id],
                'homoclave' => $tramite->homoclave,
                'nombre' => $tramite->nombre,
                'dependencia' => $tramite->dependencia,
                'motivo_inclusion' => $tramite->motivo_inclusion,
                'requisitos_observaciones' => $tramite->requisitos_observaciones,
                'contacto' => $tramite->datos_contacto,
            ],
        );

        $categoria = $request->query('categoria');
        $categoriaSeleccionada = is_string($categoria) && $categorias->has($categoria) ? $categoria : null;

        return view('connacionales.index', [
            'categorias' => $categorias,
            'categoriaSeleccionada' => $categoriaSeleccionada,
            'servicios' => $servicios,
            'totalesPorCategoria' => $servicios->countBy('categoria'),
            'dependencias' => $servicios->pluck('dependencia')->unique()->sort()->values(),
            'ventanilla' => config('connacionales.ventanilla'),
        ]);
    }
}

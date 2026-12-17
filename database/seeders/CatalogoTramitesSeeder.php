<?php

namespace Database\Seeders;

use App\Models\CategoriaTramite;
use App\Models\Tramite;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class CatalogoTramitesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $rutaClasificacion = resource_path('data/ventanilla-temporal-clasificacion.json');
        if (! File::exists($rutaClasificacion)) {
            throw new RuntimeException('Falta el archivo con la clasificación confirmada de los trámites.');
        }

        $fuente = File::json(resource_path('data/ventanilla-temporal-neza.json'));
        $clasificacion = File::json($rutaClasificacion);
        $origen = require resource_path('data/connacionales.php');
        $historicos = collect($origen['servicios'])->keyBy('homoclave');
        $filas = collect($fuente['tramites']);
        $tramites = $filas->keyBy('homoclave');
        $categorias = collect($clasificacion);
        $homoclavesOrdenadas = $categorias->pluck('homoclaves')->flatten();

        if ($filas->count() !== 42 || $tramites->count() !== 42
            || $categorias->count() !== 4 || $categorias->keys()->diff(array_keys($origen['categorias']))->isNotEmpty()
            || $homoclavesOrdenadas->count() !== 42 || $homoclavesOrdenadas->duplicates()->isNotEmpty()
            || $homoclavesOrdenadas->diff($tramites->keys())->isNotEmpty()) {
            throw new RuntimeException('La clasificación debe asignar las 42 homoclaves del Excel a las cuatro categorías.');
        }

        $insertados = DB::transaction(function () use ($categorias, $origen, $tramites, $historicos): int {
            $insertados = 0;
            $ordenCategoria = 0;
            $ordenTramite = 0;
            foreach ($categorias as $clave => $grupo) {
                $categoria = CategoriaTramite::query()->firstOrCreate(['clave' => $clave], [
                    ...$origen['categorias'][$clave],
                    ...Arr::only($grupo, ['nombre', 'descripcion']),
                    'estilo' => $clave,
                    'orden' => ++$ordenCategoria,
                ]);

                foreach ($grupo['homoclaves'] as $homoclave) {
                    $datos = $tramites[$homoclave];
                    $historico = $historicos->get($homoclave, []);
                    $contacto = array_filter(Arr::only($historico, ['correo', 'telefono', 'extension']));
                    $tramite = Tramite::query()->firstOrCreate(['homoclave' => $homoclave], [
                        ...$datos,
                        'identificador' => $historico['id'] ?? strtolower(str_replace('/', '-', $homoclave)),
                        'categoria_tramite_id' => $categoria->id,
                        'datos_contacto' => $contacto ?: null,
                        'activo' => true,
                        'orden' => ++$ordenTramite,
                    ]);

                    if ($tramite->only(array_keys($datos)) !== $datos) {
                        throw new RuntimeException("La homoclave {$homoclave} ya existe con datos distintos al Excel.");
                    }

                    $insertados += (int) $tramite->wasRecentlyCreated;
                }
            }

            return $insertados;
        });

        $this->command?->info("Registros verificados: {$tramites->count()}. Nuevos: {$insertados}.");
    }
}

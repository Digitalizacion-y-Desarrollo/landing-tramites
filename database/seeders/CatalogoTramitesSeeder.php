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
            || $categorias->keys()->all() !== ['casa', 'familia', 'emprendimiento'] || $categorias->keys()->diff(array_keys($origen['categorias']))->isNotEmpty()
            || $homoclavesOrdenadas->count() !== 36 || $homoclavesOrdenadas->duplicates()->isNotEmpty()
            || $homoclavesOrdenadas->diff($tramites->keys())->isNotEmpty()) {
            throw new RuntimeException('La clasificación debe asignar 36 homoclaves únicas a las tres categorías.');
        }

        $insertados = DB::transaction(function () use ($categorias, $origen, $tramites, $historicos, $homoclavesOrdenadas): int {
            $insertados = 0;
            $ordenCategoria = 0;
            $ordenTramite = 0;
            foreach ($categorias as $clave => $grupo) {
                $categoria = CategoriaTramite::query()->updateOrCreate(['clave' => $clave], [
                    ...$origen['categorias'][$clave],
                    ...Arr::only($grupo, ['nombre', 'descripcion']),
                    'estilo' => $clave,
                    'orden' => ++$ordenCategoria,
                ]);

                foreach ($grupo['homoclaves'] as $homoclave) {
                    $datos = $tramites[$homoclave];
                    $historico = $historicos->get($homoclave, []);
                    $contacto = array_filter(Arr::only($historico, ['correo', 'telefono', 'extension']));
                    $tramite = Tramite::query()->firstOrNew(['homoclave' => $homoclave], [
                        ...$datos,
                        'identificador' => $historico['id'] ?? strtolower(str_replace('/', '-', $homoclave)),
                        'datos_contacto' => $contacto ?: null,
                        'activo' => true,
                    ]);

                    if ($clave === 'casa' && str_starts_with($homoclave, 'TES/') && $tramite->categoria_tramite_id !== $categoria->id) {
                        $tramite->activo = true;
                    }

                    $tramite->categoria_tramite_id = $categoria->id;
                    $tramite->orden = ++$ordenTramite;
                    $tramite->save();

                    $insertados += (int) $tramite->wasRecentlyCreated;
                }
            }

            Tramite::query()->disponibles()
                ->whereIn('homoclave', $tramites->keys()->diff($homoclavesOrdenadas))
                ->update(['activo' => false]);

            return $insertados;
        });

        $this->command?->info("Registros verificados: {$homoclavesOrdenadas->count()}. Nuevos: {$insertados}.");
    }
}

<?php

namespace Database\Factories;

use App\Models\CategoriaTramite;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;

/**
 * @extends Factory<CategoriaTramite>
 */
class CategoriaTramiteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $catalogo = require resource_path('data/connacionales.php');
        $clasificacion = File::json(resource_path('data/ventanilla-temporal-clasificacion.json'));

        return [
            ...$catalogo['categorias']['familia'],
            ...Arr::only($clasificacion['familia'], ['nombre', 'descripcion']),
            'clave' => 'familia',
            'estilo' => 'familia',
            'orden' => 1,
        ];
    }
}

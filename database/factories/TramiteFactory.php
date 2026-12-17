<?php

namespace Database\Factories;

use App\Models\CategoriaTramite;
use App\Models\Tramite;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\File;

/**
 * @extends Factory<Tramite>
 */
class TramiteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $fuente = File::json(resource_path('data/ventanilla-temporal-neza.json'));
        $datos = collect($fuente['tramites'])->firstWhere('homoclave', 'SHA/02/2026');

        return [
            ...$datos,
            'categoria_tramite_id' => CategoriaTramite::factory(),
            'identificador' => 'archivo-panteon',
            'activo' => false,
        ];
    }
}

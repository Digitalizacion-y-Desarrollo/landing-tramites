<?php

namespace Tests\Feature;

use App\Models\Tramite;
use Database\Seeders\CatalogoTramitesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class CatalogoTramitesTest extends TestCase
{
    use RefreshDatabase;

    public function test_importar_dos_veces_conserva_las_42_filas_sin_duplicados(): void
    {
        $this->seed(CatalogoTramitesSeeder::class);
        $this->seed(CatalogoTramitesSeeder::class);

        $fuente = File::json(resource_path('data/ventanilla-temporal-neza.json'));
        $guardados = Tramite::query()->get()->keyBy('homoclave');
        $this->assertDatabaseCount('tramites', 42);
        $this->assertDatabaseCount('categorias_tramites', 4);
        foreach ($fuente['tramites'] as $fila) {
            $this->assertSame($fila, $guardados[$fila['homoclave']]->only(array_keys($fila)));
        }
        $this->assertSame('archivo-panteon', $guardados['SHA/02/2026']->identificador);
    }

    public function test_las_tarjetas_contienen_el_total_y_el_orden_confirmados(): void
    {
        $this->seed(CatalogoTramitesSeeder::class);

        $response = $this->get(route('connacionales.index', ['categoria' => 'emprendimiento']))->assertOk();

        $response->assertSeeInOrder(['Mi familia y mis proyectos', 'Mi proyecto en Neza', 'Mis derechos', 'Orientación jurídica']);
        $this->assertSame(['familia' => 19, 'emprendimiento' => 20, 'derechos-humanos' => 2, 'juridico' => 1], $response->viewData('totalesPorCategoria')->all());
        $this->assertSame('emprendimiento', $response->viewData('categoriaSeleccionada'));
        $porCategoria = $response->viewData('servicios')->groupBy('categoria')->map->pluck('homoclave');
        $this->assertSame(['SHA/02/2026', 'TES/01/2026'], $porCategoria['familia']->take(2)->all());
        $this->assertSame(['SHA/06/2026', 'DFEYT/31/2026', 'DMV/14/2026'], [
            $porCategoria['emprendimiento'][0], $porCategoria['emprendimiento'][14], $porCategoria['emprendimiento'][19],
        ]);
        $this->assertSame(['DMDH/01/2026', 'DMDH/02/2026'], $porCategoria['derechos-humanos']->all());
        $this->assertSame(['CJ/01/2026'], $porCategoria['juridico']->all());
    }

    public function test_una_reimportacion_respeta_la_disponibilidad_del_tramite(): void
    {
        $this->seed(CatalogoTramitesSeeder::class);
        Tramite::query()->where('homoclave', 'TES/01/2026')->update(['activo' => false]);
        $this->seed(CatalogoTramitesSeeder::class);

        $response = $this->get(route('connacionales.index'))->assertOk();
        $this->assertSame(18, $response->viewData('totalesPorCategoria')->get('familia'));
        $this->assertNotContains('TES/01/2026', $response->viewData('servicios')->pluck('homoclave')->all());
    }
}

<?php

namespace Tests\Feature;

use App\Models\CategoriaTramite;
use App\Models\Tramite;
use Database\Seeders\CatalogoTramitesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class CatalogoTramitesTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_cartel_aparece_en_contacto_y_antes_de_emergencias_nacionales_en_el_panel(): void
    {
        $response = $this->get(route('connacionales.index'))->assertOk();

        $response->assertSeeInOrder([
            'id="contacto"',
            'class="contact-emergency"',
            'assets/emergencia/emergencia.jpg',
            'href="tel:+525557434343"',
            'Números de emergencia',
            'assets/emergencia/emergencia.jpg',
            '55 5743 4343',
            'Emergencias nacionales',
            'href="tel:911"',
            'Municipal – Nezahualcóyotl',
            'Policía Municipal de Nezahualcóyotl',
            'href="tel:+525557434343"',
        ], false);

        $this->assertSame(2, substr_count($response->getContent(), 'href="tel:+525557434343"'));
    }

    public function test_el_directorio_agrupa_las_sedes_y_sus_horarios_por_dependencia(): void
    {
        $this->seed(CatalogoTramitesSeeder::class);

        $response = $this->get(route('connacionales.index'))->assertOk();

        $response->assertSeeInOrder([
            'data-office-directory="Tesorería"',
            'Jefatura de Ingresos Diversos (Palacio Municipal)',
            'Col. Aurora, C.P. 57000',
            'Lunes a viernes',
            '09:00 a 16:00 hrs.',
            'href="tel:+525557169070"',
            'ext. 1508',
            'data-reference-code="TES/01/2026"',
            '$293.00 por cada certificado',
            'href="https://www.neza.gob.mx/tramyserv.php"',
            'data-office-directory="Dirección de Desarrollo Urbano"',
            'Unidad Administrativa Nezahualcóyotl (Zona Norte)',
            'data-office-directory="ODAPAS"',
            '09:00 a 15:00 hrs.',
            'Ver las 12 receptorías',
            'Receptoría Bosques de Aragón',
            '09:00 a 16:00 hrs.',
            'Receptoría La Rielera',
            'data-office-directory="Protección Civil"',
            'href="tel:+525522283029"',
            'data-office-directory="Secretaría del Ayuntamiento"',
            '09:00 a 18:00 hrs.',
            'data-office-directory="Fomento Económico y Turismo"',
            'data-office-codes="DFEYT/31/2026 DFEYT/32/2026"',
            'Subdirección de Apertura Rápida de Empresas (SARE)',
            'Calle Faisán No. 110',
            '09:00 a 18:00 hrs.',
            'ext. 2701',
            'mailto:feconomico@nezahualcoyotl.gob.mx',
            'Módulo de Ventanilla Única',
            'Av. Chimalhuacán S/N',
            '09:00 a 14:00 hrs.',
            'ext. 2704',
            'mailto:sare_nezahualcoyotl_2022@outlook.com',
        ], false);
        $this->assertSame(6, substr_count($response->getContent(), 'data-office-directory='));
    }

    public function test_importar_dos_veces_conserva_las_36_filas_sin_duplicados(): void
    {
        $this->seed(CatalogoTramitesSeeder::class);
        $this->seed(CatalogoTramitesSeeder::class);

        $fuente = File::json(resource_path('data/ventanilla-temporal-neza.json'));
        $guardados = Tramite::query()->get()->keyBy('homoclave');
        $this->assertDatabaseCount('tramites', 36);
        $this->assertDatabaseCount('categorias_tramites', 3);
        $originales = collect($fuente['tramites'])->keyBy('homoclave');
        foreach ($guardados as $homoclave => $tramite) {
            $fila = $originales[$homoclave];
            $this->assertSame($fila, $tramite->only(array_keys($fila)));
        }
    }

    public function test_las_tarjetas_contienen_el_total_y_el_orden_confirmados(): void
    {
        $this->seed(CatalogoTramitesSeeder::class);

        $response = $this->get(route('connacionales.index', ['categoria' => 'emprendimiento']))->assertOk();

        $response->assertSeeInOrder(['Mi casa en Neza', 'Mi familia y mis documentos', 'Mi proyecto en Neza']);
        $this->assertSame(['casa' => 18, 'familia' => 14, 'emprendimiento' => 4], $response->viewData('totalesPorCategoria')->all());
        $this->assertSame('emprendimiento', $response->viewData('categoriaSeleccionada'));
        $this->assertSame([
            'casa' => [
                'TES/01/2026', 'TES/02/2026', 'TES/03/2026', 'TES/05/2026', 'TES/06/2026',
                'TES/08/2026', 'TES/09/2026', 'TES/10/2026', 'TES/12/2026',
                'ODAPAS/05/2026', 'ODAPAS/06/2026', 'ODAPAS/08/2026', 'ODAPAS/18/2026',
                'ODAPAS/19/2027', 'ODAPAS/20/2028', 'DDU/05/2026', 'DDU/20/2026', 'DDU/21/2026',
            ],
            'familia' => [
                'SHA/06/2026', 'SHA/07/2026', 'SHA/09/2026', 'SHA/10/2026', 'SHA/15/2026',
                'SHA/16/2026', 'SHA/19/2026', 'SHA/23/2026', 'SHA/25/2026', 'SHA/26/2026',
                'SHA/27/2026', 'SHA/28/2026', 'SHA/31/2026', 'SHA/33/2026',
            ],
            'emprendimiento' => ['DFEYT/31/2026', 'DFEYT/32/2026', 'CPC/01/2026', 'CPC/05/2026'],
        ], $response->viewData('servicios')->groupBy('categoria')->map->pluck('homoclave')->toArray());
    }

    public function test_reclasifica_los_tramites_existentes_y_oculta_los_retirados_sin_borrarlos(): void
    {
        $anterior = CategoriaTramite::factory()->create(['clave' => 'juridico']);
        $retirado = Tramite::factory()->for($anterior, 'categoria')->create(['activo' => true]);
        $this->seed(CatalogoTramitesSeeder::class);
        $tramite = Tramite::query()->where('homoclave', 'SHA/06/2026')->firstOrFail();
        $tramite->update(['categoria_tramite_id' => $retirado->categoria_tramite_id, 'orden' => 1]);

        $this->seed(CatalogoTramitesSeeder::class);

        $this->assertFalse($retirado->refresh()->activo);
        $this->assertSame('familia', $tramite->refresh()->categoria->clave);
        $this->assertSame(19, $tramite->orden);
        $this->assertSame('sha-06-2026', $tramite->identificador);
        $response = $this->get(route('connacionales.index', ['categoria' => 'juridico']))->assertOk();
        $this->assertNull($response->viewData('categoriaSeleccionada'));
        $this->assertSame(['casa', 'familia', 'emprendimiento'], $response->viewData('categorias')->keys()->all());
    }

    public function test_reincorpora_un_tramite_de_tesoreria_que_estaba_inactivo_en_familia(): void
    {
        $this->seed(CatalogoTramitesSeeder::class);
        $categoriaAnterior = CategoriaTramite::query()->where('clave', 'familia')->firstOrFail();
        $tramite = Tramite::query()->where('homoclave', 'TES/01/2026')->firstOrFail();
        $tramite->update([
            'categoria_tramite_id' => $categoriaAnterior->id,
            'nombre' => 'Certificación de no adeudo del impuesto predial',
            'activo' => false,
        ]);

        $this->seed(CatalogoTramitesSeeder::class);

        $this->assertTrue($tramite->refresh()->activo);
        $this->assertSame('casa', $tramite->categoria->clave);
        $this->assertSame(1, $tramite->orden);
        $this->assertSame('Certificación de no adeudo del impuesto predial', $tramite->nombre);
    }

    public function test_una_reimportacion_respeta_la_disponibilidad_del_tramite(): void
    {
        $this->seed(CatalogoTramitesSeeder::class);
        Tramite::query()->whereIn('homoclave', ['TES/01/2026', 'SHA/06/2026'])->update(['activo' => false]);
        $this->seed(CatalogoTramitesSeeder::class);

        $response = $this->get(route('connacionales.index'))->assertOk();
        $this->assertSame(17, $response->viewData('totalesPorCategoria')->get('casa'));
        $this->assertSame(13, $response->viewData('totalesPorCategoria')->get('familia'));
        $this->assertNotContains('SHA/06/2026', $response->viewData('servicios')->pluck('homoclave')->all());
    }
}

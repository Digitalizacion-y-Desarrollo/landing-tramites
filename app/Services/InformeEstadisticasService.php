<?php

namespace App\Services;

use Illuminate\Support\Carbon;

class InformeEstadisticasService
{
    public function build(array $datos): array
    {
        $metricas = $datos['metrics'];
        $sesiones = $metricas['sessions'];
        $tramites = $datos['tramites'];
        $totalAperturas = $metricas['tramite_views'];
        $periodo = $datos['period'];
        $anterior = $datos['comparison']['metrics'] ?? null;

        $dispositivos = [];
        foreach ([
            'desktop' => 'Computadora',
            'mobile' => 'Teléfono móvil',
            'tablet' => 'Tableta',
            'unknown' => 'Otros o desconocidos',
        ] as $clave => $nombre) {
            $cantidad = $datos['devices'][$clave];
            $dispositivos[] = [
                'name' => $nombre,
                'count' => $cantidad,
                'percentage' => $metricas['visits'] ? round($cantidad / $metricas['visits'] * 100, 1) : null,
            ];
        }

        $horas = [];
        foreach ($datos['hourly_visits'] as $hora => $cantidad) {
            $horas[] = [
                'label' => sprintf('%02d:00', $hora),
                'count' => $cantidad,
                'percentage' => $metricas['visits'] ? round($cantidad / $metricas['visits'] * 100, 1) : null,
            ];
        }
        $franja = ['hour' => 0, 'count' => 0];
        for ($hora = 0; $hora <= 20; $hora++) {
            $cantidad = array_sum(array_slice($datos['hourly_visits'], $hora, 4));
            if ($cantidad > $franja['count']) {
                $franja = ['hour' => $hora, 'count' => $cantidad];
            }
        }

        $etapas = [];
        foreach ([
            'Acceso a la landing',
            'Exploración del catálogo',
            'Consulta de un trámite',
            'Acción de interés',
        ] as $indice => $nombre) {
            $cantidad = $datos['funnel'][$indice];
            $previa = $indice ? $datos['funnel'][$indice - 1] : $cantidad;
            $conversion = $previa ? round($cantidad / $previa * 100, 1) : null;
            $etapas[] = [
                'name' => $nombre,
                'count' => $cantidad,
                'overall' => $datos['funnel'][0] ? round($cantidad / $datos['funnel'][0] * 100, 1) : null,
                'step' => $indice ? $conversion : ($cantidad ? 100.0 : null),
                'lost' => $indice ? $previa - $cantidad : null,
                'loss_rate' => $indice && $conversion !== null ? round(100 - $conversion, 1) : null,
            ];
        }

        $filasTramites = array_map(function (array $tramite) use ($totalAperturas, $datos): array {
            $valorAnterior = $datos['comparison']['tramites'][$tramite['id']] ?? null;

            return $tramite + [
                'share' => $totalAperturas ? round($tramite['views'] / $totalAperturas * 100, 1) : null,
                'previous_views' => $valorAnterior,
                'change' => $valorAnterior ? round(($tramite['views'] - $valorAnterior) / $valorAnterior * 100, 1) : null,
            ];
        }, $tramites);
        $menos = $filasTramites;
        usort($menos, fn (array $a, array $b): int => $a['views'] <=> $b['views'] ?: strcmp($a['code'], $b['code']));
        $masCopiado = collect($filasTramites)->sortByDesc('copies')->first();
        $masImpreso = collect($filasTramites)->sortByDesc('prints')->first();

        $resumen = $metricas['visits'] === 0
            ? ['No se registraron visualizaciones de la landing en el periodo seleccionado. Las tasas sin sesiones se presentan como «Sin datos».']
            : [
                sprintf(
                    'La landing registró %s %s en %s %s de navegación. El promedio fue de %s visitas por día, incluidos los días sin actividad.',
                    $this->number($metricas['visits']),
                    $metricas['visits'] === 1 ? 'visualización' : 'visualizaciones',
                    $this->number($sesiones),
                    $sesiones === 1 ? 'sesión' : 'sesiones',
                    $this->number($metricas['daily_average'], 1),
                ),
                sprintf(
                    '%s sesiones abrieron al menos un trámite, equivalentes al %s de las sesiones con acceso. Se registraron %s aperturas de detalles; una sesión puede abrir varios.',
                    $this->number($metricas['consulting_sessions']),
                    $this->percentage($metricas['consultation_rate']),
                    $this->number($totalAperturas),
                ),
                sprintf(
                    'Se observaron %s copiados exitosos y %s solicitudes de impresión. Estas cifras cuentan acciones, no personas ni impresiones físicas confirmadas.',
                    $this->number($metricas['copies']),
                    $this->number($metricas['prints']),
                ),
            ];

        $resumen[] = $metricas['duration_average'] === null
            ? 'Todavía no hay sesiones con tiempo activo medible para calcular la permanencia.'
            : sprintf(
                'La permanencia activa estimada promedió %s, con una mediana de %s. La cobertura de medición fue de %s de las sesiones.',
                $this->duration($metricas['duration_average']),
                $this->duration((int) $metricas['duration_median']),
                $this->percentage($metricas['duration_coverage']),
            );

        return [
            'period_label' => $this->date($periodo['from']).' al '.$this->date($periodo['to']),
            'comparison_label' => $datos['comparison']
                ? $this->date($datos['comparison']['from']).' al '.$this->date($datos['comparison']['to'])
                : null,
            'updated_label' => Carbon::parse($datos['updated_at'])->timezone('America/Mexico_City')->locale('es')->translatedFormat('j F Y, H:i'),
            'summary' => $resumen,
            'visit_change' => $anterior ? $this->change($metricas['visits'], $anterior['visits']) : null,
            'consultation_change' => $anterior ? $this->change($metricas['consultation_rate'], $anterior['consultation_rate'], true) : null,
            'devices' => $dispositivos,
            'hours' => $horas,
            'peak_window' => $franja['count']
                ? sprintf('%02d:00–%02d:00', $franja['hour'], $franja['hour'] + 4)
                : null,
            'peak_window_count' => $franja['count'],
            'duration_ranges' => array_combine(
                ['Menos de 10 s', '10–29 s', '30–59 s', '1–3 min', '3–5 min', '5 min o más'],
                $datos['duration_buckets'],
            ),
            'funnel' => $etapas,
            'services' => $filasTramites,
            'top' => array_slice($filasTramites, 0, 5),
            'bottom' => array_slice($menos, 0, 5),
            'most_copied' => ($masCopiado['copies'] ?? 0) > 0 ? $masCopiado : null,
            'most_printed' => ($masImpreso['prints'] ?? 0) > 0 ? $masImpreso : null,
        ];
    }

    private function date(string $date): string
    {
        return Carbon::parse($date, 'UTC')->locale('es')->translatedFormat('j F Y');
    }

    private function number(int|float $value, int $precision = 0): string
    {
        return number_format($value, $precision, ',', '.');
    }

    private function percentage(?float $value): string
    {
        return $value === null ? 'Sin datos' : $this->number($value, 1).' %';
    }

    private function duration(int $seconds): string
    {
        if ($seconds < 60) {
            return $seconds.' s';
        }
        if ($seconds < 3600) {
            return floor($seconds / 60).' min '.($seconds % 60).' s';
        }

        return floor($seconds / 3600).' h '.floor(($seconds % 3600) / 60).' min';
    }

    private function change(?float $current, ?float $previous, bool $points = false): string
    {
        if ($current === null || $previous === null || $previous == 0) {
            return 'Sin base de comparación';
        }
        $difference = $points ? $current - $previous : ($current - $previous) / $previous * 100;

        return ($difference > 0 ? '+' : '').$this->number($difference, 1).($points ? ' puntos porcentuales' : ' %');
    }
}

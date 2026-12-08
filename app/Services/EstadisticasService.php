<?php

namespace App\Services;

use App\Models\AnalyticsEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class EstadisticasService
{
    private const TIMEZONE = 'America/Mexico_City';

    public function report(array $filters): array
    {
        [$from, $to] = $this->range($filters);
        $current = $this->snapshot($from, $to);
        $previous = null;
        if ($filters['compare'] ?? false) {
            $days = (int) $from->diffInDays($to) + 1;
            $previous = $this->snapshot($from->copy()->subDays($days), $from->copy()->subDay());
        }
        $current['period'] = ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'granularity' => $current['granularity'], 'timezone' => self::TIMEZONE];
        $current['updated_at'] = Carbon::now(self::TIMEZONE)->toIso8601String();
        $current['comparison'] = $previous ? [
            'from' => $previous['from'], 'to' => $previous['to'],
            'daily_visits' => array_slice(array_pad(array_values($previous['daily_visits']), count($current['daily_visits']), null), 0, count($current['daily_visits'])),
            'metrics' => $previous['metrics'],
            'tramites' => array_column($previous['tramites'], 'views', 'id'),
        ] : null;

        return $current;
    }

    private function range(array $filters): array
    {
        $today = Carbon::now(self::TIMEZONE)->startOfDay();

        return match ($filters['period'] ?? '30d') {
            'today' => [$today->copy(), $today->copy()],
            'yesterday' => [$today->copy()->subDay(), $today->copy()->subDay()],
            '7d' => [$today->copy()->subDays(6), $today->copy()],
            '15d' => [$today->copy()->subDays(14), $today->copy()],
            'month' => [$today->copy()->startOfMonth(), $today->copy()],
            'previous_month' => [$today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->startOfMonth()->subDay()],
            'custom' => [Carbon::parse($filters['from'], self::TIMEZONE)->startOfDay(), Carbon::parse($filters['to'], self::TIMEZONE)->startOfDay()],
            'all' => [Carbon::parse(AnalyticsEvent::where('event_type', 'page_view')->min('occurred_at') ?? $today, 'UTC')->setTimezone(self::TIMEZONE)->startOfDay(), $today->copy()],
            default => [$today->copy()->subDays(29), $today->copy()],
        };
    }

    private function events(Carbon $from, Carbon $to): Builder
    {
        return AnalyticsEvent::query()
            ->where('occurred_at', '>=', $from->copy()->utc())
            ->where('occurred_at', '<', $to->copy()->addDay()->utc());
    }

    private function snapshot(Carbon $from, Carbon $to): array
    {
        $days = (int) $from->diffInDays($to) + 1;
        $granularity = $days > 180 ? 'month' : ($days > 60 ? 'week' : 'day');
        $daily = [];
        for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
            $daily[$this->bucket($day, $granularity)] = 0;
        }
        $sql = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m-%d %H:00:00', occurred_at)"
            : "DATE_FORMAT(occurred_at, '%Y-%m-%d %H:00:00')";
        $hours = array_fill(0, 24, 0);
        foreach ($this->events($from, $to)->where('event_type', 'page_view')->selectRaw("$sql as hour_bucket, COUNT(*) as total")->groupBy('hour_bucket')->get() as $row) {
            $local = Carbon::parse($row->hour_bucket, 'UTC')->setTimezone(self::TIMEZONE);
            $key = $this->bucket($local, $granularity);
            $daily[$key] = ($daily[$key] ?? 0) + (int) $row->total;
            $hours[$local->hour] += (int) $row->total;
        }
        $visits = array_sum($daily);

        $pageSessions = [];
        $funnel = [0, 0, 0, 0];
        $currentSession = null;
        $stage = 0;
        foreach ($this->events($from, $to)->whereIn('event_type', ['page_view', 'catalog_view', 'tramite_view', 'tramite_copy', 'tramite_print'])
            ->select(['id', 'session_id', 'event_type', 'occurred_at'])->orderBy('session_id')->orderBy('occurred_at')->orderBy('id')->cursor() as $event) {
            if ($event->session_id !== $currentSession) {
                $currentSession = $event->session_id;
                $stage = 0;
            }
            $next = match ($event->event_type) {
                'page_view' => 1, 'catalog_view' => 2, 'tramite_view' => 3, default => 4,
            };
            if ($next === $stage + 1) {
                $stage = $next;
                $funnel[$stage - 1]++;
                if ($stage === 1) {
                    $pageSessions[$event->session_id] = true;
                }
            }
        }
        $consulting = $this->events($from, $to)->where('event_type', 'tramite_view')->distinct()->pluck('session_id')
            ->filter(fn ($id) => isset($pageSessions[$id]))->count();
        $durations = $this->events($from, $to)->where('event_type', 'engagement_time')
            ->selectRaw('session_id, SUM(active_seconds) as seconds')->groupBy('session_id')->get()
            ->filter(fn ($row) => isset($pageSessions[$row->session_id]))
            ->pluck('seconds')->map(fn ($seconds) => (int) $seconds)->sort()->values();
        $durationBuckets = [0, 0, 0, 0, 0, 0];
        foreach ($durations as $seconds) {
            $index = $seconds < 10 ? 0 : ($seconds < 30 ? 1 : ($seconds < 60 ? 2 : ($seconds < 180 ? 3 : ($seconds < 300 ? 4 : 5))));
            $durationBuckets[$index]++;
        }
        $localDaySql = DB::connection()->getDriverName() === 'sqlite'
            ? "date(datetime(occurred_at, '-6 hours'))"
            : 'DATE(DATE_SUB(occurred_at, INTERVAL 6 HOUR))';
        $dailyActivity = [];
        foreach ($this->events($from, $to)->whereIn('event_type', ['page_view', 'tramite_view', 'tramite_copy'])
            ->selectRaw("$localDaySql as local_day, event_type, COUNT(*) as total, COUNT(DISTINCT session_id) as sessions")
            ->groupBy('local_day', 'event_type')->get() as $row) {
            $key = $this->bucket(Carbon::parse($row->local_day, self::TIMEZONE), $granularity);
            $dailyActivity[$key][$row->event_type] = ['total' => (int) $row->total, 'sessions' => (int) $row->sessions];
        }
        $dailyDurationSums = [];
        $dailyDurationCounts = [];
        foreach ($this->events($from, $to)->where('event_type', 'engagement_time')
            ->selectRaw("$localDaySql as local_day, session_id, SUM(active_seconds) as seconds")
            ->groupBy('local_day', 'session_id')->get() as $row) {
            if (! isset($pageSessions[$row->session_id])) {
                continue;
            }
            $key = $this->bucket(Carbon::parse($row->local_day, self::TIMEZONE), $granularity);
            $dailyDurationSums[$key] = ($dailyDurationSums[$key] ?? 0) + (int) $row->seconds;
            $dailyDurationCounts[$key] = ($dailyDurationCounts[$key] ?? 0) + 1;
        }
        $durationTrend = [];
        $consultationTrend = [];
        $copyTrend = [];
        foreach (array_keys($daily) as $key) {
            $durationTrend[] = ($dailyDurationCounts[$key] ?? 0) ? round($dailyDurationSums[$key] / $dailyDurationCounts[$key]) : null;
            $pageCount = $dailyActivity[$key]['page_view']['sessions'] ?? 0;
            $viewCount = $dailyActivity[$key]['tramite_view']['sessions'] ?? 0;
            $consultationTrend[] = $pageCount ? round(min($pageCount, $viewCount) / $pageCount * 100, 1) : null;
            $copyTrend[] = $dailyActivity[$key]['tramite_copy']['total'] ?? 0;
        }
        $deviceCounts = $this->events($from, $to)->where('event_type', 'page_view')
            ->join('analytics_sessions', 'analytics_sessions.id', '=', 'analytics_events.session_id')
            ->selectRaw('analytics_sessions.device_type, COUNT(*) as total')
            ->groupBy('analytics_sessions.device_type')->pluck('total', 'device_type');
        $devices = [];
        foreach (['desktop', 'mobile', 'tablet', 'unknown'] as $type) {
            $devices[$type] = (int) ($deviceCounts[$type] ?? 0);
        }
        $counts = $this->events($from, $to)->whereNotNull('tramite_id')
            ->selectRaw('tramite_id')
            ->selectRaw("SUM(CASE WHEN event_type = 'tramite_view' THEN 1 ELSE 0 END) as views")
            ->selectRaw("SUM(CASE WHEN event_type = 'tramite_copy' THEN 1 ELSE 0 END) as copies")
            ->selectRaw("SUM(CASE WHEN event_type = 'tramite_print' THEN 1 ELSE 0 END) as prints")
            ->selectRaw("COUNT(DISTINCT CASE WHEN event_type = 'tramite_view' THEN session_id END) as view_sessions")
            ->selectRaw("COUNT(DISTINCT CASE WHEN event_type IN ('tramite_copy', 'tramite_print') THEN session_id END) as action_sessions")
            ->groupBy('tramite_id')->get()->keyBy('tramite_id');
        $catalog = require resource_path('data/connacionales.php');
        $tramites = collect($catalog['servicios'])->where('activo', true)->map(function (array $item) use ($counts, $funnel): array {
            $count = $counts[$item['id']] ?? null;
            $sessions = (int) ($count?->view_sessions ?? 0);

            return [
                'id' => $item['id'], 'name' => $item['nombre'], 'code' => $item['homoclave'], 'department' => $item['dependencia'],
                'views' => (int) ($count?->views ?? 0), 'view_sessions' => $sessions,
                'copies' => (int) ($count?->copies ?? 0), 'prints' => (int) ($count?->prints ?? 0),
                'consultation_rate' => $funnel[0] ? round($sessions / $funnel[0] * 100, 1) : null,
                'action_rate' => $sessions ? round((int) ($count?->action_sessions ?? 0) / $sessions * 100, 1) : null,
            ];
        })->sort(fn ($a, $b) => $b['views'] <=> $a['views'] ?: strcmp($a['code'], $b['code']))->values()->all();
        $views = array_sum(array_column($tramites, 'views'));
        $copies = array_sum(array_column($tramites, 'copies'));
        $prints = array_sum(array_column($tramites, 'prints'));
        $peak = max($daily ?: [0]);
        $peakHour = max($hours);

        return [
            'from' => $from->toDateString(), 'to' => $to->toDateString(), 'granularity' => $granularity,
            'labels' => array_keys($daily), 'daily_visits' => $daily, 'hourly_visits' => $hours,
            'devices' => $devices, 'duration_buckets' => $durationBuckets, 'duration_trend' => $durationTrend,
            'consultation_trend' => $consultationTrend, 'copy_trend' => $copyTrend,
            'tramites' => $tramites, 'funnel' => $funnel,
            'metrics' => [
                'visits' => $visits, 'daily_average' => round($visits / $days, 1),
                'duration_average' => $durations->count() ? round($durations->avg()) : null,
                'duration_median' => $durations->count() ? $durations->median() : null,
                'duration_coverage' => $funnel[0] ? round($durations->count() / $funnel[0] * 100, 1) : null,
                'tramite_views' => $views, 'consulting_sessions' => $consulting, 'sessions' => $funnel[0],
                'consultation_rate' => $funnel[0] ? round($consulting / $funnel[0] * 100, 1) : null,
                'actions' => $copies + $prints, 'copies' => $copies, 'prints' => $prints,
                'peak_day' => $peak ? array_search($peak, $daily, true) : null, 'peak_day_visits' => $peak,
                'peak_hour' => $peakHour ? array_search($peakHour, $hours, true) : null, 'peak_hour_visits' => $peakHour,
            ],
        ];
    }

    private function bucket(Carbon $day, string $granularity): string
    {
        return match ($granularity) {
            'month' => $day->format('Y-m'),
            'week' => $day->copy()->startOfWeek()->toDateString(),
            default => $day->toDateString(),
        };
    }
}

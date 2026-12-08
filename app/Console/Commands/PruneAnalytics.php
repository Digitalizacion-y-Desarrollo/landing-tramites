<?php

namespace App\Console\Commands;

use App\Models\AnalyticsEvent;
use App\Models\AnalyticsSession;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

#[Signature('analytics:prune')]
#[Description('Elimina eventos y sesiones de analítica fuera del plazo de conservación configurado.')]
class PruneAnalytics extends Command
{
    public function handle(): int
    {
        $cutoff = Carbon::now('UTC')->subDays((int) config('analytics.retention_days'));
        AnalyticsEvent::where('occurred_at', '<', $cutoff)->delete();
        AnalyticsSession::where('last_activity_at', '<', $cutoff)->delete();
        $this->info('Datos de analítica vencidos eliminados.');

        return self::SUCCESS;
    }
}

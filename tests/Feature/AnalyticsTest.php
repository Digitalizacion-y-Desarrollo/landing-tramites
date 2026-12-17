<?php

namespace Tests\Feature;

use App\Models\AnalyticsEvent;
use App\Models\AnalyticsSession;
use App\Models\User;
use Database\Seeders\CatalogoTramitesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected $seeder = CatalogoTramitesSeeder::class;

    public function test_a_visit_and_tramite_interactions_are_recorded_once_per_event(): void
    {
        $token = (string) Str::uuid();
        $page = (string) Str::uuid();
        $this->event($token, 'page_view', null, $page)->assertStatus(202)->assertJsonPath('recorded', true);
        $this->event($token, 'page_view', null, $page)->assertJsonPath('recorded', false);
        $this->event($token, 'catalog_view');
        $this->event($token, 'tramite_view', 'archivo-panteon');
        $this->event($token, 'tramite_copy', 'archivo-panteon');
        $this->event($token, 'tramite_print', 'archivo-panteon');
        $this->event($token, 'engagement_time', null, null, 30);

        $this->assertSame(6, AnalyticsEvent::count());
        $this->assertSame(30, AnalyticsSession::first()->active_seconds);

        $admin = User::factory()->create(['is_admin' => true]);
        $data = $this->actingAs($admin)->getJson(route('admin.estadisticas.data', ['period' => 'today']))
            ->assertOk()->json();

        $this->assertSame(1, $data['metrics']['visits']);
        $this->assertSame(1, $data['metrics']['tramite_views']);
        $this->assertSame(1, $data['metrics']['consulting_sessions']);
        $this->assertSame(100, $data['metrics']['consultation_rate']);
        $this->assertSame(2, $data['metrics']['actions']);
        $this->assertSame([1, 1, 1, 1], $data['funnel']);
        $this->assertSame(30, $data['metrics']['duration_average']);
        $this->assertContains(0, array_column($data['tramites'], 'views'));
        $this->assertSame(1, array_sum($data['hourly_visits']));
    }

    public function test_invalid_events_and_unknown_tramites_are_rejected(): void
    {
        $token = (string) Str::uuid();
        $this->event($token, 'unknown')->assertUnprocessable()->assertJsonValidationErrors('event_type');
        $this->event($token, 'tramite_view', 'not-in-catalog')->assertUnprocessable()->assertJsonValidationErrors('tramite_id');
        $this->event($token, 'engagement_time')->assertUnprocessable()->assertJsonValidationErrors('seconds');
        $this->assertDatabaseCount('analytics_events', 0);
    }

    public function test_statistics_require_an_administrator_and_empty_periods_have_no_rates(): void
    {
        $this->get(route('admin.estadisticas.index'))->assertUnauthorized();
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('admin.estadisticas.index'))->assertForbidden();

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get(route('admin.estadisticas.index'))->assertOk();
        $this->actingAs($admin)->getJson(route('admin.estadisticas.data', ['period' => '7d', 'compare' => 1]))
            ->assertOk()->assertJsonPath('metrics.visits', 0)
            ->assertJsonPath('metrics.consultation_rate', null)
            ->assertJsonPath('comparison.metrics.visits', 0);
    }

    public function test_visits_include_zero_days_and_comparison_uses_the_preceding_equivalent_period(): void
    {
        $this->travelTo(Carbon::parse('2026-12-08 18:00:00', 'UTC'));
        $token = (string) Str::uuid();
        $this->event($token, 'page_view');
        $this->travelTo(Carbon::parse('2026-12-06 18:00:00', 'UTC'));
        $this->event((string) Str::uuid(), 'page_view');
        $this->travelTo(Carbon::parse('2026-11-30 18:00:00', 'UTC'));
        $this->event((string) Str::uuid(), 'page_view');
        $this->travelTo(Carbon::parse('2026-12-08 18:00:00', 'UTC'));

        $admin = User::factory()->create(['is_admin' => true]);
        $data = $this->actingAs($admin)->getJson(route('admin.estadisticas.data', ['period' => '7d', 'compare' => 1]))
            ->assertOk()->json();

        $this->assertSame(2, $data['metrics']['visits']);
        $this->assertSame(0.3, $data['metrics']['daily_average']);
        $this->assertCount(7, $data['daily_visits']);
        $this->assertSame(1, $data['comparison']['metrics']['visits']);
        $this->assertSame(2, array_sum($data['hourly_visits']));
    }

    public function test_funnel_requires_ordered_stages_and_custom_dates_are_validated(): void
    {
        $token = (string) Str::uuid();
        $this->event($token, 'tramite_view', 'archivo-panteon');
        $this->event($token, 'page_view');
        $this->event($token, 'tramite_copy', 'archivo-panteon');
        $this->event($token, 'catalog_view');
        $this->event($token, 'tramite_view', 'archivo-panteon');
        $this->event($token, 'tramite_print', 'archivo-panteon');

        $admin = User::factory()->create(['is_admin' => true]);
        $response = $this->actingAs($admin)->getJson(route('admin.estadisticas.data', ['period' => 'today']));
        $response->assertOk()->assertJsonPath('funnel', [1, 1, 1, 1]);
        $this->actingAs($admin)->getJson(route('admin.estadisticas.data', [
            'period' => 'custom', 'from' => '2026-12-09', 'to' => '2026-12-08',
        ]))->assertUnprocessable();
    }

    public function test_device_type_and_payload_limits_are_applied_without_collecting_personal_data(): void
    {
        $token = (string) Str::uuid();
        $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X)')
            ->event($token, 'page_view')->assertStatus(202);
        $this->assertSame('mobile', AnalyticsSession::first()->device_type);
        $this->assertDatabaseMissing('analytics_sessions', ['session_token' => $token, 'device_type' => 'desktop']);
        $this->postJson(route('analytics.events'), ['padding' => str_repeat('x', 3000)])
            ->assertStatus(413);
    }

    public function test_pruning_removes_only_expired_analytics(): void
    {
        $this->travelTo(Carbon::parse('2025-12-01 18:00:00', 'UTC'));
        $this->event((string) Str::uuid(), 'page_view');
        $this->travelTo(Carbon::parse('2026-12-08 18:00:00', 'UTC'));
        $this->event((string) Str::uuid(), 'page_view');

        $this->artisan('analytics:prune')->assertExitCode(0);
        $this->assertDatabaseCount('analytics_events', 1);
        $this->assertDatabaseCount('analytics_sessions', 1);
    }

    public function test_the_independent_report_is_protected_and_explains_the_selected_real_period(): void
    {
        $this->get(route('admin.estadisticas.informe'))->assertUnauthorized();
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('admin.estadisticas.informe'))->assertForbidden();

        $this->event((string) Str::uuid(), 'page_view');
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get(route('admin.estadisticas.informe', ['period' => 'today']))
            ->assertOk()
            ->assertSee('Resumen ejecutivo')
            ->assertSee('Definiciones y límites')
            ->assertViewHas('datos', fn (array $datos): bool => $datos['metrics']['visits'] === 1)
            ->assertViewHas('analisis', fn (array $analisis): bool => count($analisis['services']) > 0);

        $this->actingAs($admin)->getJson(route('admin.estadisticas.informe', [
            'period' => 'custom', 'from' => '2026-12-09', 'to' => '2026-12-08',
        ]))->assertUnprocessable();
    }

    private function event(string $token, string $type, ?string $tramite = null, ?string $uuid = null, ?int $seconds = null): TestResponse
    {
        return $this->postJson(route('analytics.events'), array_filter([
            'session_token' => $token,
            'event_uuid' => $uuid ?? (string) Str::uuid(),
            'event_type' => $type,
            'tramite_id' => $tramite,
            'seconds' => $seconds,
        ], fn ($item) => $item !== null));
    }
}

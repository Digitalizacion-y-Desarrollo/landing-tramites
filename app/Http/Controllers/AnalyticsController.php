<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnalyticsEventRequest;
use App\Models\AnalyticsEvent;
use App\Models\AnalyticsSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class AnalyticsController extends Controller
{
    public function store(AnalyticsEventRequest $request): JsonResponse
    {
        $agent = $request->userAgent() ?? '';
        if ($request->user()?->is_admin || preg_match('/bot|crawler|spider|headless|lighthouse|pagespeed/i', $agent)) {
            return response()->json(['recorded' => false], 202);
        }

        $data = $request->validated();
        $now = Carbon::now('UTC');
        $session = AnalyticsSession::firstOrCreate(
            ['session_token' => $data['session_token']],
            ['device_type' => $this->deviceType($agent), 'started_at' => $now, 'last_activity_at' => $now],
        );

        if ($session->last_activity_at->lt($now->copy()->subMinutes(30))) {
            return response()->json(['message' => 'La sesión de analítica expiró.'], 409);
        }

        $inserted = AnalyticsEvent::query()->insertOrIgnore([
            'event_uuid' => $data['event_uuid'],
            'session_id' => $session->id,
            'tramite_id' => $data['tramite_id'] ?? null,
            'event_type' => $data['event_type'],
            'active_seconds' => $data['event_type'] === 'engagement_time' ? $data['seconds'] : null,
            'occurred_at' => $now,
            'created_at' => $now,
        ]);

        if ($inserted) {
            if ($data['event_type'] === 'engagement_time') {
                AnalyticsSession::whereKey($session->id)->increment('active_seconds', $data['seconds'], ['last_activity_at' => $now]);
            } else {
                $session->last_activity_at = $now;
                $session->save();
            }
        }

        return response()->json(['recorded' => (bool) $inserted], 202);
    }

    private function deviceType(string $agent): string
    {
        if (preg_match('/ipad|tablet|kindle/i', $agent)) {
            return 'tablet';
        }
        if (preg_match('/mobi|iphone|android/i', $agent)) {
            return 'mobile';
        }
        if (preg_match('/windows|macintosh|linux|x11/i', $agent)) {
            return 'desktop';
        }

        return 'unknown';
    }
}

<?php

namespace AlfaLeaderboard\Http\Controllers;

use AlfaLeaderboard\LeaderboardCollector;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Facades\Extensions;

class LeaderboardController
{
    public function top(Request $request, LeaderboardCollector $collector): JsonResponse
    {
        $settings = Extensions::settings('alfa-leaderboard');
        $defaultMetric = in_array($settings->get('default_metric'), ['cpu', 'memory', 'disk'], true)
            ? $settings->get('default_metric')
            : 'cpu';
        $defaultLimit = min(50, max(5, (int) ($settings->get('default_limit') ?? 10)));
        $metric = in_array($request->query('metric'), ['cpu', 'memory', 'disk'], true)
            ? $request->query('metric')
            : $defaultMetric;
        $limit = min(50, max(5, (int) $request->query('limit', $defaultLimit)));
        $column = match ($metric) {
            'memory' => 'memory_mb',
            'disk' => 'disk_mb',
            default => 'cpu_percent',
        };

        if (DB::table('alfa_leaderboard_stats')->count() === 0) {
            $collector->collect();
        }

        $rows = DB::table('alfa_leaderboard_stats')
            ->where('online', true)
            ->orderByDesc($column)
            ->limit($limit)
            ->get([
                'server_uuid', 'name', 'owner_username', 'cpu_percent', 'memory_mb', 'disk_mb', 'collected_at',
            ]);

        return new JsonResponse([
            'metric' => $metric,
            'limit' => $limit,
            'collected_at' => optional($rows->first())->collected_at,
            'rows' => $rows->map(fn ($row) => [
                'uuid' => $row->server_uuid,
                'name' => $row->name,
                'owner' => $row->owner_username,
                'cpu' => (float) $row->cpu_percent,
                'memory' => (int) $row->memory_mb,
                'disk' => (int) $row->disk_mb,
            ]),
        ]);
    }
}

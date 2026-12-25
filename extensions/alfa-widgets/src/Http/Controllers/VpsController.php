<?php

namespace AlfaWidgets\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Pterodactyl\Facades\Extensions;

class VpsController
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless($request->user()?->root_admin, 403);
        $cacheSeconds = min(60, max(1, (int) (Extensions::settings('alfa-widgets')->get('vps_cache_seconds') ?? 14)));
        $key = 'alfa-widgets:vps:'.gethostname();
        $data = Cache::lock($key.':lock', 3)->block(1, function () use ($key, $cacheSeconds) {
            $now = time();
            $last = Cache::get($key);
            $age = $now - ($last['data']['at'] ?? 0);
            if ($age >= 0 && $age < $cacheSeconds) {
                return $last['data'];
            }

            $stat = @file_get_contents('/proc/stat') ?: '';
            $mem = @file_get_contents('/proc/meminfo') ?: '';
            abort_unless(preg_match('/^cpu\s+([0-9 ]+)/', $stat, $match)
                && preg_match('/^MemTotal:\s+(\d+)/m', $mem, $total)
                && preg_match('/^MemAvailable:\s+(\d+)/m', $mem, $available), 503);
            // guest and guest_nice are already included in user and nice.
            $ticks = array_map('intval', array_slice(preg_split('/\s+/', trim($match[1])), 0, 8));
            $sum = array_sum($ticks);
            $idle = $ticks[3] + ($ticks[4] ?? 0);
            $cpu = null;
            $history = [];
            if ($last && $age > 0 && $age <= 60 && $sum > $last['sum']) {
                $busy = 1 - ($idle - $last['idle']) / ($sum - $last['sum']);
                $cpu = round(max(0, min(1, $busy)) * 100, 1);
                $history = $last['data']['history'];
            }
            $ram = $this->usage((float) $total[1] * 1024, (float) $available[1] * 1024);
            $history[] = [$cpu, $ram['pct']];
            $uptime = @file_get_contents('/proc/uptime');
            $data = [
                'at' => $now, 'cpu' => $cpu, 'cores' => preg_match_all('/^cpu\d+ /m', $stat),
                'ram' => $ram, 'disk' => $this->usage(@disk_total_space('/'), @disk_free_space('/')),
                'load' => sys_getloadavg()[0] ?? null, 'uptime' => $uptime === false ? null : (int) $uptime,
                'history' => array_slice($history, -40),
            ];
            Cache::put($key, compact('sum', 'idle', 'data'), 65);
            return $data;
        });

        return new JsonResponse($data, 200, ['Cache-Control' => 'private, no-store']);
    }

    private function usage(float|false $total, float|false $free): ?array
    {
        if (!$total || $free === false) return null;
        return [
            'used' => round(($total - $free) / 1073741824, 1),
            'total' => round($total / 1073741824, 1),
            'pct' => round(100 * (1 - $free / $total), 1),
        ];
    }
}

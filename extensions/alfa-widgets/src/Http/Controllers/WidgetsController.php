<?php

namespace AlfaWidgets\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Pterodactyl\Facades\Extensions;
use Pterodactyl\Models\Server;
use Throwable;

class WidgetsController
{
    /**
     * UUID server yang container-nya sedang running di host (cache 5 detik).
     * Null kalau helper docker gagal, supaya pemanggil bisa fallback ke snapshot DB.
     *
     * @return list<string>|null
     */
    private function runningServerUuids(): ?array
    {
        return Cache::remember('alfa-widgets:running-servers', 5, function (): ?array {
            try {
                $result = Process::timeout(5)->run(['sudo', '-n', '/usr/local/bin/alfa-running-servers']);
            } catch (Throwable) {
                return null;
            }
            if (! $result->successful()) {
                return null;
            }

            $lines = preg_split('/\r?\n/', trim($result->output())) ?: [];

            return array_values(array_filter(array_map('trim', $lines)));
        });
    }

    public function overview(Request $request): JsonResponse
    {
        $user = $request->user();

        $servers = Server::query()
            ->where('owner_id', $user->id)
            ->orderBy('name')
            ->get(['id', 'uuid', 'uuidShort', 'name', 'status', 'memory', 'disk', 'cpu', 'swap', 'allocation_id']);

        // Status online realtime dari container Docker (cache 5 detik).
        // Fallback ke snapshot leaderboard hanya jika helper docker gagal.
        $runningUuids = $this->runningServerUuids();
        $runningSet = $runningUuids !== null ? array_fill_keys($runningUuids, true) : [];

        $liveStats = $runningUuids === null
            ? DB::table('alfa_leaderboard_stats')->get(['server_uuid', 'online'])
            : collect();
        $liveByUuid = $liveStats->pluck('online', 'server_uuid');
        $hasLive = $runningUuids !== null || $liveStats->isNotEmpty();

        $allocations = DB::table('allocations')
            ->whereIn('id', $servers->pluck('allocation_id')->filter())
            ->get(['id', 'ip', 'port'])
            ->keyBy('id');

        $serverList = $servers->map(function ($server) use ($allocations, $runningUuids, $runningSet, $liveByUuid, $hasLive) {
            $allocation = $allocations->get($server->allocation_id);
            $online = $runningUuids !== null
                ? isset($runningSet[$server->uuid])
                : ($hasLive
                    ? (bool) ($liveByUuid[$server->uuid] ?? false)
                    : ($server->status === null || $server->status === 'running'));

            return [
                'uuid' => $server->uuid,
                'uuidShort' => $server->uuidShort,
                'name' => $server->name,
                'status' => $server->status,
                'online' => $online,
                'memory' => (int) $server->memory,
                'disk' => (int) $server->disk,
                'cpu' => (int) $server->cpu,
                'address' => $allocation ? $allocation->ip . ':' . $allocation->port : null,
            ];
        });

        // Statistik global selalu dihitung dari seluruh server (tanpa scope privasi admin),
        // sedangkan daftar "Server Saya" tetap hanya server milik user yang login.
        $totalServers = DB::table('servers')->count();
        $suspended = DB::table('servers')->where('status', 'suspended')->count();
        $installing = DB::table('servers')->where('status', 'installing')->count();

        if ($runningUuids !== null) {
            $online = $runningUuids === []
                ? 0
                : min($totalServers, DB::table('servers')->whereIn('uuid', $runningUuids)->count());
        } elseif ($hasLive) {
            $online = min($totalServers, (int) $liveStats->sum('online'));
        } else {
            $online = max(0, $totalServers - $suspended - $installing);
        }
        $offline = max(0, $totalServers - $online);
        $nodes = DB::table('nodes')->count();

        // Kuota resource dihitung dari alokasi server milik user yang login saja.
        // Nilai 0 pada limit Pterodactyl berarti unlimited.
        $quotaUnlimited = [
            'memory' => $servers->contains(fn ($s) => (int) $s->memory === 0),
            'disk' => $servers->contains(fn ($s) => (int) $s->disk === 0),
            'cpu' => $servers->contains(fn ($s) => (int) $s->cpu === 0),
            'swap' => $servers->contains(fn ($s) => (int) $s->swap === 0),
        ];
        $quota = [
            'servers' => $servers->count(),
            'memory' => (int) $servers->sum(fn ($s) => (int) $s->memory),
            'disk' => (int) $servers->sum(fn ($s) => (int) $s->disk),
            'cpu' => (int) $servers->sum(fn ($s) => (int) $s->cpu),
            'swap' => (int) $servers->sum(fn ($s) => (int) $s->swap),
            'unlimited' => $quotaUnlimited,
        ];

        return new JsonResponse([
            'network' => [
                'total' => $totalServers,
                'online' => $online,
                'offline' => $offline,
                'suspended' => $suspended,
                'installing' => $installing,
                'nodes' => $nodes,
                'uptime_pct' => $totalServers > 0 ? (int) round($online / $totalServers * 100) : 0,
            ],
            'servers' => $serverList,
            'quota' => $quota,
            'bandwidth' => $this->bandwidth(),
            'traffic' => $this->traffic(),
            'user' => [
                'username' => $user->username,
                'root_admin' => (bool) $user->root_admin,
                'avatar' => $user->avatar_url,
                'joined' => $user->created_at?->toIso8601String(),
            ],
        ]);
    }

    public function announcements(): JsonResponse
    {
        $limit = min(100, max(1, (int) (Extensions::settings('alfa-widgets')->get('announcement_limit') ?? 20)));
        $items = DB::table('alfa_announcements')
            ->where('active', true)
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['id', 'message', 'created_at']);

        return new JsonResponse(['announcements' => $items]);
    }

    public function visit(Request $request): JsonResponse
    {
        $user = $request->user();
        $ip = $request->ip() ?: 'unknown';
        $hash = hash('sha256', $ip . '|' . $user->id . '|' . now()->toDateString());

        DB::table('alfa_visits')->insert([
            'visitor_hash' => $hash,
            'user_id' => $user->id,
            'visited_at' => now(),
        ]);

        return new JsonResponse(['ok' => true]);
    }

    private function bandwidth(): array
    {
        return Cache::remember('alfa-widgets:host-net:out', 3, function (): array {
            $route = @file_get_contents('/proc/net/route') ?: '';
            $defaultIface = preg_match('/^(\S+)\s+00000000\s+/m', $route, $routeMatch) ? $routeMatch[1] : null;
            $raw = @file_get_contents('/proc/net/dev') ?: '';
            $counters = [];
            foreach (preg_split('/\r?\n/', $raw) as $line) {
                if (! str_contains($line, ':')) {
                    continue;
                }
                [$name, $rest] = explode(':', $line, 2);
                $cols = preg_split('/\s+/', trim($rest));
                if (is_array($cols) && count($cols) >= 9) {
                    $counters[trim($name)] = ['rx' => (int) $cols[0], 'tx' => (int) $cols[8]];
                }
            }
            $iface = $defaultIface;
            if ($iface === null || ! isset($counters[$iface])) {
                foreach (['ens34', 'eth0', 'enp0s3'] as $candidate) {
                    if (isset($counters[$candidate])) {
                        $iface = $candidate;
                        break;
                    }
                }
            }
            if ($iface === null || ! isset($counters[$iface])) {
                foreach (array_keys($counters) as $name) {
                    if ($name !== 'lo') {
                        $iface = $name;
                        break;
                    }
                }
            }
            if ($iface === null || ! isset($counters[$iface])) {
                return ['interface' => null, 'rx' => 0, 'tx' => 0, 'rx_bps' => 0, 'tx_bps' => 0];
            }
            $rx = $counters[$iface]['rx'];
            $tx = $counters[$iface]['tx'];
            $now = microtime(true);
            $key = 'alfa-widgets:host-net:last:'.$iface;
            $prev = Cache::get($key);
            $rxBps = 0.0;
            $txBps = 0.0;
            if (is_array($prev) && $now > $prev['at'] && $rx >= $prev['rx'] && $tx >= $prev['tx']) {
                $elapsed = $now - $prev['at'];
                $rxBps = ($rx - $prev['rx']) / $elapsed;
                $txBps = ($tx - $prev['tx']) / $elapsed;
            }
            Cache::put($key, ['at' => $now, 'rx' => $rx, 'tx' => $tx], 120);
            return [
                'interface' => $iface,
                'rx' => $rx,
                'tx' => $tx,
                'rx_bps' => (int) round($rxBps),
                'tx_bps' => (int) round($txBps),
            ];
        });
    }

    private function traffic(): array
    {
        $now = Carbon::now();
        $fiveMin = (clone $now)->subMinutes(5);
        $today = (clone $now)->startOfDay();
        $week = (clone $now)->subDays(7);
        $dayStart = (clone $now)->subHours(23)->startOfHour();

        $online = DB::table('alfa_visits')->where('visited_at', '>=', $fiveMin)->distinct()->count('visitor_hash');
        $todayCount = DB::table('alfa_visits')->where('visited_at', '>=', $today)->distinct()->count('visitor_hash');
        $totalVisits = DB::table('alfa_visits')->count();
        $weekCount = DB::table('alfa_visits')->where('visited_at', '>=', $week)->distinct()->count('visitor_hash');

        $rows = DB::table('alfa_visits')
            ->where('visited_at', '>=', $dayStart)
            ->selectRaw('DATE_FORMAT(visited_at, "%Y-%m-%d %H:00:00") as bucket, count(distinct visitor_hash) as total')
            ->groupBy('bucket')
            ->pluck('total', 'bucket');

        $series = [];
        for ($i = 0; $i < 24; $i++) {
            $hour = (clone $now)->subHours(23 - $i)->startOfHour();
            $key = $hour->format('Y-m-d H:00:00');
            $series[] = (int) ($rows[$key] ?? 0);
        }

        return [
            'online' => $online,
            'today' => $todayCount,
            'total' => $totalVisits,
            'week' => $weekCount,
            'series' => $series,
        ];
    }
}

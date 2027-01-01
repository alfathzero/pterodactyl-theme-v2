<?php

namespace AlfaLeaderboard;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Pterodactyl\Models\Server;
use Illuminate\Process\Exceptions\ProcessTimedOutException;

class LeaderboardCollector
{
    private int $diskTimeout = 5;

    public function collect(): int
    {
        $stats = $this->dockerStats();
        $servers = Server::query()->get(['id', 'uuid', 'uuidShort', 'name', 'owner_id', 'disk']);
        $owners = DB::table('users')->pluck('username', 'id');
        // Satu timestamp per run: loop du 675 volume bisa lama (puluhan menit),
        // jadi collected_at tidak boleh diambil per baris.
        $collectedAt = now();

        $seen = [];
        foreach ($servers as $server) {
            $metric = $stats[$server->uuid] ?? null;
            $diskMb = $this->diskUsage($server->uuid);

            $row = [
                'server_uuid' => $server->uuid,
                'name' => $server->name,
                'owner_id' => $server->owner_id,
                'owner_username' => $owners[$server->owner_id] ?? null,
                'cpu_percent' => $metric['cpu'] ?? 0,
                'memory_mb' => $metric['memory'] ?? 0,
                'disk_mb' => $diskMb,
                'online' => $metric !== null,
                'collected_at' => $collectedAt,
            ];

            DB::table('alfa_leaderboard_stats')->updateOrInsert(['server_id' => $server->id], $row);
            $seen[] = $server->id;
        }

        DB::table('alfa_leaderboard_stats')->whereNotIn('server_id', $seen ?: [0])->delete();

        return count($seen);
    }

    /** @return array<string, array{cpu: float, memory: int}> */
    private function dockerStats(): array
    {
        try {
            $result = Process::timeout(1800)->run([
                'docker', 'stats', '--no-stream', '--format', '{{.Name}}|{{.CPUPerc}}|{{.MemUsage}}',
            ]);
        } catch (ProcessTimedOutException) {
            return [];
        }
        if ($result->failed()) {
            return [];
        }

        $out = [];
        foreach (preg_split('/\r?\n/', trim($result->output())) as $line) {
            $parts = explode('|', $line);
            if (count($parts) < 3) {
                continue;
            }
            [$name, $cpu, $mem] = $parts;
            $memoryPart = trim(explode('/', $mem)[0]);
            $out[trim($name)] = [
                'cpu' => (float) rtrim(trim($cpu), '%'),
                'memory' => $this->toMb($memoryPart),
            ];
        }

        return $out;
    }

    private function toMb(string $value): int
    {
        if (! preg_match('/^([0-9.]+)\s*([A-Za-z]+)/', $value, $matches)) {
            return 0;
        }
        $number = (float) $matches[1];
        $unit = strtolower($matches[2]);

        return (int) match ($unit) {
            'gib', 'gb' => $number * 1024,
            'kib', 'kb' => $number / 1024,
            default => $number,
        };
    }

    private function diskUsage(string $uuid): int
    {
        $path = '/var/lib/pterodactyl/volumes/' . $uuid;
        if (! is_dir($path)) {
            return 0;
        }
        try {
            $result = Process::timeout($this->diskTimeout)->run(['du', '-sm', $path]);
        } catch (ProcessTimedOutException) {
            return 0;
        }
        if ($result->failed()) {
            return 0;
        }
        $first = preg_split('/\s+/', trim($result->output()))[0] ?? '0';

        return max(0, (int) $first);
    }
}

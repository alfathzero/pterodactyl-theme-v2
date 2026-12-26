<?php

namespace AlfaAiAgent\Support;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Facades\Extensions;
use Pterodactyl\Models\Server;
use Throwable;

final class ConfigRepository
{
    public const string CONFIG_TABLE = 'alfa_ai_agent_configs';
    public const string CONVERSATIONS_TABLE = 'alfa_ai_agent_conversations';
    public const string MESSAGES_TABLE = 'alfa_ai_agent_messages';
    public const string AUDIT_TABLE = 'alfa_ai_agent_audit_logs';

    /** @return array{max_steps:int,max_file_bytes:int,request_timeout:int} */
    public static function settings(): array
    {
        $settings = Extensions::settings('alfa-ai-agent');

        return [
            'max_steps' => self::clampInt($settings->get('max_steps'), 12, 1, 30),
            'max_file_bytes' => self::clampInt($settings->get('max_file_bytes'), 1048576, 1024, 4194304),
            'request_timeout' => self::clampInt($settings->get('request_timeout'), 120, 15, 300),
        ];
    }

    public static function find(Server $server): ?object
    {
        $row = DB::table(self::CONFIG_TABLE)->where('server_id', $server->id)->first();

        if ($row === null) {
            return null;
        }

        if ((int) $row->owner_id !== (int) $server->owner_id) {
            self::purgeServer((int) $server->id);

            return null;
        }

        return $row;
    }

    public static function save(Server $server, array $values, bool $clearApiKey = false): object
    {
        $existing = self::find($server);
        $now = now();

        $payload = [
            'owner_id' => (int) $server->owner_id,
            'endpoint' => trim((string) $values['endpoint']),
            'model' => self::nullableString($values['model'] ?? null, 120),
            'custom_instruction' => self::nullableString($values['custom_instruction'] ?? null, 8000),
            'enabled' => (bool) ($values['enabled'] ?? true),
            'updated_at' => $now,
        ];

        if ($clearApiKey) {
            $payload['api_key'] = null;
        } elseif (array_key_exists('api_key', $values) && is_string($values['api_key']) && $values['api_key'] !== '') {
            $payload['api_key'] = Crypt::encryptString($values['api_key']);
        }

        if ($existing === null) {
            $payload['server_id'] = (int) $server->id;
            $payload['created_at'] = $now;
            $payload['api_key'] ??= null;
            DB::table(self::CONFIG_TABLE)->insert($payload);
        } else {
            DB::table(self::CONFIG_TABLE)->where('server_id', $server->id)->update($payload);
        }

        return self::find($server);
    }

    public static function apiKey(?object $config): ?string
    {
        if ($config === null || ! is_string($config->api_key) || $config->api_key === '') {
            return null;
        }

        try {
            return Crypt::decryptString($config->api_key);
        } catch (Throwable) {
            return null;
        }
    }

    public static function payload(?object $config, Server $server): array
    {
        return [
            'configured' => $config !== null,
            'enabled' => $config !== null ? (bool) $config->enabled : true,
            'endpoint' => $config?->endpoint ?? '',
            'model' => $config?->model ?? '',
            'custom_instruction' => $config?->custom_instruction ?? '',
            'has_api_key' => self::apiKey($config) !== null,
            'last_tested_at' => $config?->last_tested_at,
            'last_test_status' => $config?->last_test_status,
            'server' => [
                'id' => (int) $server->id,
                'name' => $server->name,
                'identifier' => $server->uuidShort,
                'uuid' => $server->uuid,
            ],
            'settings' => self::settings(),
        ];
    }

    public static function markTested(Server $server, bool $ok): void
    {
        DB::table(self::CONFIG_TABLE)->where('server_id', $server->id)->update([
            'last_tested_at' => now(),
            'last_test_status' => $ok ? 'ok' : 'failed',
            'updated_at' => now(),
        ]);
    }

    public static function audit(Server $server, int $userId, string $tool, string $action, ?string $target = null, array $meta = []): void
    {
        DB::table(self::AUDIT_TABLE)->insert([
            'server_id' => (int) $server->id,
            'user_id' => $userId,
            'tool' => $tool,
            'action' => $action,
            'target' => $target,
            'meta' => $meta === [] ? null : json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_at' => now(),
        ]);
    }

    /**
     * Hapus config/percakapan lama kalau owner server berubah, supaya API key pemilik lama tidak terbawa.
     */
    public static function purgeIfOwnerMismatch(Server $server): void
    {
        $configMismatch = DB::table(self::CONFIG_TABLE)
            ->where('server_id', $server->id)
            ->where('owner_id', '!=', $server->owner_id)
            ->exists();
        $conversationMismatch = DB::table(self::CONVERSATIONS_TABLE)
            ->where('server_id', $server->id)
            ->where('user_id', '!=', $server->owner_id)
            ->exists();

        if ($configMismatch || $conversationMismatch) {
            self::purgeServer((int) $server->id);
        }
    }

    public static function purgeServer(int $serverId): void
    {
        $conversationIds = DB::table(self::CONVERSATIONS_TABLE)->where('server_id', $serverId)->pluck('id');
        if ($conversationIds->isNotEmpty()) {
            DB::table(self::MESSAGES_TABLE)->whereIn('conversation_id', $conversationIds)->delete();
        }
        DB::table(self::CONVERSATIONS_TABLE)->where('server_id', $serverId)->delete();
        DB::table(self::CONFIG_TABLE)->where('server_id', $serverId)->delete();
        DB::table(self::AUDIT_TABLE)->where('server_id', $serverId)->delete();
    }

    private static function clampInt(mixed $value, int $default, int $min, int $max): int
    {
        $number = is_numeric($value) ? (int) $value : $default;

        return max($min, min($max, $number));
    }

    private static function nullableString(mixed $value, int $max): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string) $value);

        return $value === '' ? null : mb_substr($value, 0, $max);
    }
}

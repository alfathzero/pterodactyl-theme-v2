<?php

namespace AlfaAiAgent\Http\Controllers;

use AlfaAiAgent\Support\AgentRuntime;
use AlfaAiAgent\Support\ConfigRepository;
use AlfaAiAgent\Support\EndpointGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Pterodactyl\Models\Server;

class ConfigController extends AgentController
{
    public function show(Request $request, Server $server): JsonResponse
    {
        $this->guard($request, $server);
        $config = ConfigRepository::find($server);

        return new JsonResponse([
            'config' => ConfigRepository::payload($config, $server),
        ]);
    }

    public function update(Request $request, Server $server): JsonResponse
    {
        $userId = $this->guard($request, $server);

        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:2048'],
            'api_key' => ['nullable', 'string', 'max:4096'],
            'model' => ['nullable', 'string', 'max:191'],
            'custom_instruction' => ['nullable', 'string', 'max:8000'],
            'enabled' => ['sometimes', 'boolean'],
            'clear_api_key' => ['sometimes', 'boolean'],
        ]);

        try {
            $normalized = EndpointGuard::chatCompletionsUrl((string) $data['endpoint'], false);
        } catch (InvalidArgumentException $e) {
            return new JsonResponse(['message' => $e->getMessage()], 422);
        }

        $clearApiKey = (bool) ($data['clear_api_key'] ?? false);
        $apiKey = isset($data['api_key']) ? trim((string) $data['api_key']) : '';

        if (! $clearApiKey && $apiKey === '') {
            $existing = ConfigRepository::find($server);
            if ($existing === null || ConfigRepository::apiKey($existing) === null) {
                return new JsonResponse(['message' => 'API key wajib diisi.'], 422);
            }
        }

        $values = [
            'endpoint' => $normalized,
            'model' => $data['model'] ?? null,
            'custom_instruction' => $data['custom_instruction'] ?? null,
            'enabled' => (bool) ($data['enabled'] ?? true),
        ];
        if ($apiKey !== '') {
            $values['api_key'] = $apiKey;
        }

        $config = ConfigRepository::save($server, $values, $clearApiKey);
        ConfigRepository::audit($server, $userId, 'config', 'update', $normalized);

        return new JsonResponse([
            'message' => 'Konfigurasi AI Agent disimpan.',
            'config' => ConfigRepository::payload($config, $server),
        ]);
    }

    public function test(Request $request, Server $server): JsonResponse
    {
        $userId = $this->guard($request, $server);
        $config = ConfigRepository::find($server);

        if ($config === null) {
            return new JsonResponse(['message' => 'Simpan konfigurasi AI Agent terlebih dahulu.'], 422);
        }

        $runtime = new AgentRuntime($server, $userId);

        try {
            $result = $runtime->callModel($config, [
                ['role' => 'system', 'content' => 'Kamu asisten uji koneksi.'],
                ['role' => 'user', 'content' => 'Balas hanya dengan teks: OK'],
            ], false);
            ConfigRepository::markTested($server, true);
            ConfigRepository::audit($server, $userId, 'config', 'test_ok');

            return new JsonResponse([
                'message' => 'Koneksi endpoint AI berhasil.',
                'reply' => mb_substr((string) ($result['content'] ?? ''), 0, 500),
                'config' => ConfigRepository::payload(ConfigRepository::find($server), $server),
            ]);
        } catch (InvalidArgumentException $e) {
            ConfigRepository::markTested($server, false);
            ConfigRepository::audit($server, $userId, 'config', 'test_failed', null, [
                'error' => mb_substr($e->getMessage(), 0, 400),
            ]);

            return new JsonResponse(['message' => $e->getMessage()], 422);
        }
    }
}

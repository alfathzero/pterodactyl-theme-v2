<?php

namespace AlfaAiAgent\Http\Controllers;

use AlfaAiAgent\Support\AgentRuntime;
use AlfaAiAgent\Support\ConfigRepository;
use AlfaAiAgent\Support\EndpointGuard;
use AlfaAiAgent\Support\ModelCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Pterodactyl\Models\Server;
use Throwable;

class ModelController extends AgentController
{
    public function index(Request $request, Server $server): JsonResponse
    {
        $this->guard($request, $server);
        $config = ConfigRepository::find($server);

        return new JsonResponse([
            'models' => ConfigRepository::models($server),
            'config' => ConfigRepository::payload($config, $server),
        ]);
    }

    public function import(Request $request, Server $server): JsonResponse
    {
        $userId = $this->guard($request, $server);

        $data = $request->validate([
            'endpoint' => ['nullable', 'string', 'max:2048'],
            'api_key' => ['nullable', 'string', 'max:4096'],
            'free_only' => ['sometimes', 'boolean'],
        ]);

        $config = ConfigRepository::find($server);
        $endpoint = trim((string) ($data['endpoint'] ?? ''));
        if ($endpoint === '') {
            $endpoint = trim((string) ($config?->endpoint ?? ''));
        }
        if ($endpoint === '') {
            return new JsonResponse(['message' => 'Endpoint wajib diisi.'], 422);
        }

        $apiKey = trim((string) ($data['api_key'] ?? ''));
        if ($apiKey === '') {
            $apiKey = (string) (ConfigRepository::apiKey($config) ?? '');
        }
        if ($apiKey === '') {
            return new JsonResponse(['message' => 'API key wajib diisi.'], 422);
        }

        $freeOnly = (bool) ($data['free_only'] ?? false);
        $settings = ConfigRepository::settings();

        try {
            $modelsUrl = EndpointGuard::modelsUrl($endpoint);
            $catalog = ModelCatalog::fetch($endpoint, $apiKey, $settings['request_timeout']);
        } catch (InvalidArgumentException $e) {
            return new JsonResponse(['message' => $e->getMessage()], 422);
        }

        $totalFetched = count($catalog['models']);
        $fetched = $catalog['models'];
        $freeFilterApplied = $freeOnly && $catalog['free_filter_supported'];
        if ($freeFilterApplied) {
            $fetched = array_values(array_filter(
                $fetched,
                static fn (array $model): bool => (bool) ($model['is_free'] ?? false)
            ));
        }

        $result = ConfigRepository::importModels($server, $fetched);
        $truncated = $result['skipped'] > 0;
        ConfigRepository::audit($server, $userId, 'models', 'import', $modelsUrl, [
            'total_fetched' => $totalFetched,
            'imported' => $result['imported'],
            'added' => $result['added'],
            'updated' => $result['updated'],
            'skipped' => $result['skipped'],
            'free_only' => $freeOnly,
            'free_filter_applied' => $freeFilterApplied,
        ]);

        $message = 'Ditemukan '.$totalFetched.' model, '.$result['imported']
            .' model diimport ('.$result['added'].' baru, '.$result['updated'].' diperbarui).';
        if ($freeOnly && ! $freeFilterApplied) {
            $message .= ' Metadata harga tidak tersedia, semua model diimport.';
        } elseif ($freeOnly) {
            $message .= ' Filter free only aktif.';
        }
        if ($truncated) {
            $message .= ' '.$result['skipped'].' model dilewati karena batas maksimal '
                .$settings['max_models'].' model tersimpan.';
        }

        return new JsonResponse([
            'message' => $message,
            'models' => ConfigRepository::models($server),
            'total_fetched' => $totalFetched,
            'imported' => $result['imported'],
            'added' => $result['added'],
            'updated' => $result['updated'],
            'skipped' => $result['skipped'],
            'truncated' => $truncated,
        ]);
    }

    public function test(Request $request, Server $server): JsonResponse
    {
        $userId = $this->guard($request, $server);
        $config = ConfigRepository::find($server);

        if ($config === null) {
            return new JsonResponse(['message' => 'Simpan konfigurasi AI Agent terlebih dahulu.'], 422);
        }

        $data = $request->validate([
            'ids' => ['sometimes', 'array', 'max:1000'],
            'ids.*' => ['integer'],
        ]);

        $settings = ConfigRepository::settings();
        $query = DB::table(ConfigRepository::MODELS_TABLE)
            ->where('server_id', $server->id)
            ->orderBy('model_id');
        if (is_array($data['ids'] ?? null) && $data['ids'] !== []) {
            $query->whereIn('id', $data['ids']);
        }

        $rows = $query->get();
        $total = $rows->count();
        $maxTest = $settings['max_test_models'];
        $rows = $rows->take($maxTest);

        $runtime = new AgentRuntime($server, $userId);
        $tested = 0;
        $alive = 0;
        $dead = 0;

        foreach ($rows as $row) {
            $ok = true;
            try {
                $runtime->callModel(
                    $config,
                    [['role' => 'user', 'content' => 'ping']],
                    false,
                    (string) $row->model_id,
                    16
                );
            } catch (Throwable) {
                $ok = false;
            }
            ConfigRepository::updateModelStatus($server, (string) $row->model_id, $ok);
            $tested++;
            if ($ok) {
                $alive++;
            } else {
                $dead++;
            }
        }

        ConfigRepository::audit($server, $userId, 'models', 'test', null, [
            'tested' => $tested,
            'alive' => $alive,
            'dead' => $dead,
            'total' => $total,
        ]);

        $message = 'Tes selesai: '.$alive.' hidup, '.$dead.' mati dari '.$tested.' model.';
        if ($total > $tested) {
            $message .= ' Dibatasi maksimal '.$maxTest.' model per tes.';
        }

        return new JsonResponse([
            'message' => $message,
            'models' => ConfigRepository::models($server),
            'tested' => $tested,
            'alive' => $alive,
            'dead' => $dead,
            'total' => $total,
        ]);
    }

    public function update(Request $request, Server $server, int $id): JsonResponse
    {
        $userId = $this->guard($request, $server);

        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        $row = ConfigRepository::setModelEnabled($server, $id, (bool) $data['enabled']);
        if ($row === null) {
            return new JsonResponse(['message' => 'Model tidak ditemukan.'], 404);
        }

        $enabled = (bool) $data['enabled'];
        ConfigRepository::audit($server, $userId, 'models', $enabled ? 'enable' : 'disable', (string) $row->model_id);

        return new JsonResponse([
            'message' => $enabled ? 'Model diaktifkan.' : 'Model dinonaktifkan.',
            'models' => ConfigRepository::models($server),
        ]);
    }

    public function disableDead(Request $request, Server $server): JsonResponse
    {
        $userId = $this->guard($request, $server);
        $count = ConfigRepository::disableDeadModels($server);
        ConfigRepository::audit($server, $userId, 'models', 'disable_dead', null, ['count' => $count]);

        return new JsonResponse([
            'message' => $count.' model mati dinonaktifkan.',
            'models' => ConfigRepository::models($server),
            'disabled' => $count,
        ]);
    }

    public function destroy(Request $request, Server $server): JsonResponse
    {
        $userId = $this->guard($request, $server);
        $count = ConfigRepository::removeAllModels($server);
        ConfigRepository::audit($server, $userId, 'models', 'remove_all', null, ['count' => $count]);

        return new JsonResponse([
            'message' => $count.' model dihapus.',
            'models' => [],
        ]);
    }
}

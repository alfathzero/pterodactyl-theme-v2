<?php

namespace AlfaAiAgent\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

final class ModelCatalog
{
    /**
     * Ambil daftar model dari endpoint OpenAI-compatible GET /models.
     *
     * @return array{models:list<array{model_id:string,display_name:string,owned_by:?string,is_free:bool}>,free_filter_supported:bool}
     */
    public static function fetch(string $endpoint, string $apiKey, int $timeout): array
    {
        $url = EndpointGuard::modelsUrl($endpoint);

        try {
            $response = Http::withHeaders([
                'Accept' => 'application/json',
                'Authorization' => 'Bearer '.$apiKey,
            ])
                ->timeout($timeout)
                ->connectTimeout(15)
                ->withOptions(['allow_redirects' => false])
                ->get($url)
                ->throw();
        } catch (ConnectionException|RequestException $e) {
            throw new InvalidArgumentException('Gagal mengambil daftar model: '.mb_substr($e->getMessage(), 0, 240));
        }

        $data = $response->json();
        if (! is_array($data)) {
            throw new InvalidArgumentException('Response daftar model bukan JSON.');
        }

        $raw = $data['data'] ?? $data['models'] ?? $data;
        if (! is_array($raw)) {
            throw new InvalidArgumentException('Response daftar model tidak memiliki data.');
        }

        $models = [];
        $freeFilterSupported = false;
        foreach ($raw as $item) {
            $meta = [];
            if (is_string($item)) {
                $id = $item;
            } elseif (is_array($item)) {
                $meta = $item;
                $id = $item['id'] ?? $item['model'] ?? $item['name'] ?? null;
            } else {
                continue;
            }

            if (! is_string($id)) {
                continue;
            }
            $id = trim($id);
            if ($id === '') {
                continue;
            }
            $id = mb_substr($id, 0, 191);
            if (isset($models[$id])) {
                continue;
            }

            $name = is_string($meta['name'] ?? null) && trim($meta['name']) !== ''
                ? mb_substr(trim($meta['name']), 0, 191)
                : $id;
            $ownedBy = is_string($meta['owned_by'] ?? null) && trim($meta['owned_by']) !== ''
                ? mb_substr(trim($meta['owned_by']), 0, 191)
                : null;

            $isFree = self::isFree($id, $meta);
            if ($isFree || is_array($meta['pricing'] ?? null)) {
                $freeFilterSupported = true;
            }

            $models[$id] = [
                'model_id' => $id,
                'display_name' => $name,
                'owned_by' => $ownedBy,
                'is_free' => $isFree,
            ];
        }

        ksort($models);

        return [
            'models' => array_values($models),
            'free_filter_supported' => $freeFilterSupported,
        ];
    }

    /**
     * Deteksi model gratis: suffix ":free" atau metadata pricing (ala OpenRouter) semua nol.
     */
    public static function isFree(string $id, array $meta): bool
    {
        if (str_ends_with(strtolower($id), ':free')) {
            return true;
        }

        $pricing = $meta['pricing'] ?? null;
        if (! is_array($pricing)) {
            return false;
        }

        $found = false;
        $allZero = true;
        foreach (['prompt', 'completion', 'request', 'image', 'input', 'output'] as $key) {
            if (! array_key_exists($key, $pricing)) {
                continue;
            }
            $value = $pricing[$key];
            if (! is_numeric($value)) {
                $allZero = false;
                continue;
            }
            $found = true;
            if ((float) $value > 0) {
                $allZero = false;
            }
        }

        return $found && $allZero;
    }
}

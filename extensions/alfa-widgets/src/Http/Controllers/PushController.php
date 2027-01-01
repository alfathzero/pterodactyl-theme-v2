<?php
namespace AlfaWidgets\Http\Controllers;

use AlfaWidgets\Support\PushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PushController
{
    public function publicKey(): JsonResponse
    {
        return new JsonResponse(['publicKey' => PushService::publicKey()]);
    }

    public function subscribe(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:2048'],
            'keys.p256dh' => ['required', 'string', 'max:512'],
            'keys.auth' => ['required', 'string', 'max:512'],
            'contentEncoding' => ['sometimes', 'nullable', 'string', 'max:32'],
        ]);
        try {
            PushService::subscribe($data, $request->user()?->id, $request->userAgent());
        } catch (\InvalidArgumentException $exception) {
            return new JsonResponse(['message' => $exception->getMessage()], 422);
        }

        return new JsonResponse(['ok' => true]);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:2048'],
        ]);
        PushService::unsubscribe($data['endpoint'], $request->user()?->id);

        return new JsonResponse(['ok' => true]);
    }

    public function serviceWorker(): Response
    {
        $path = dirname(__DIR__, 3).'/resources/push-sw.js';
        $script = is_file($path) ? (string) file_get_contents($path) : '';
        return new Response($script, 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Service-Worker-Allowed' => '/',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }
}

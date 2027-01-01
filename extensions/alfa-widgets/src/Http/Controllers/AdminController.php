<?php

namespace AlfaWidgets\Http\Controllers;

use AlfaWidgets\Support\PushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController
{
    public function index(): JsonResponse
    {
        $items = DB::table('alfa_announcements')->orderByDesc('id')->get(['id', 'message', 'active', 'created_at', 'updated_at']);

        return new JsonResponse(['announcements' => $items]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'min:3', 'max:500'],
            'active' => ['sometimes', 'boolean'],
        ]);

        $id = DB::table('alfa_announcements')->insertGetId([
            'message' => trim($data['message']),
            'active' => (bool) ($data['active'] ?? true),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $item = DB::table('alfa_announcements')->where('id', $id)->first();
        if ($item && (bool) $item->active) {
            $message = (string) $item->message;
            dispatch(function () use ($id, $message): void {
                PushService::sendAnnouncement($id, $message);
            })->afterResponse();
        }

        return new JsonResponse(['announcement' => $item], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'message' => ['sometimes', 'string', 'min:3', 'max:500'],
            'active' => ['sometimes', 'boolean'],
        ]);

        $update = array_filter([
            'message' => isset($data['message']) ? trim($data['message']) : null,
            'active' => $data['active'] ?? null,
        ], fn ($value) => $value !== null);
        $update['updated_at'] = now();

        DB::table('alfa_announcements')->where('id', $id)->update($update);

        return new JsonResponse(['announcement' => DB::table('alfa_announcements')->where('id', $id)->first()]);
    }

    public function destroy(int $id): JsonResponse
    {
        DB::table('alfa_announcements')->where('id', $id)->delete();

        return new JsonResponse(['ok' => true]);
    }
}

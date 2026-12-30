<?php

declare(strict_types=1);

namespace AlfaMaintenance\Http\Controllers;

use AlfaMaintenance\Support\Maintenance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Pterodactyl\Facades\Extensions;

class AdminController
{
    public function state(Request $request): JsonResponse
    {
        $this->authorize($request);

        return new JsonResponse(Maintenance::statePayload());
    }

    public function update(Request $request): JsonResponse
    {
        $this->authorize($request);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'message' => ['required', 'string', 'max:1000'],
            'badge' => ['nullable', 'string', 'max:60'],
            'brand' => ['nullable', 'string', 'max:120'],
            'progress' => ['nullable', 'integer', 'min:0', 'max:100'],
            'eta' => ['nullable', 'string', 'max:120'],
            'admin_ids' => ['nullable', 'string', 'max:2000'],
            'allow_ips' => ['nullable', 'string', 'max:4000'],
        ]);

        $progress = $request->filled('progress') ? (int) $data['progress'] : null;

        Extensions::settings(Maintenance::EXTENSION)->setMany([
            'title' => trim((string) $data['title']),
            'message' => trim((string) $data['message']),
            'badge' => trim((string) ($data['badge'] ?? '')),
            'brand' => trim((string) ($data['brand'] ?? '')),
            'progress' => $progress,
            'eta' => trim((string) ($data['eta'] ?? '')),
            'admin_ids' => $this->formatIds((string) ($data['admin_ids'] ?? '')),
            'allow_ips' => $this->formatIps((string) ($data['allow_ips'] ?? '')),
        ]);

        Maintenance::flush();

        return new JsonResponse([
            'message' => 'Info maintenance disimpan.',
            'state' => Maintenance::statePayload(),
        ]);
    }

    public function toggle(Request $request): JsonResponse
    {
        $this->authorize($request);

        $current = Maintenance::enabled();
        Extensions::settings(Maintenance::EXTENSION)->set('enabled', ! $current);
        Maintenance::flush();

        return new JsonResponse([
            'message' => ! $current ? 'Maintenance mode AKTIF.' : 'Maintenance mode NONAKTIF.',
            'state' => Maintenance::statePayload(),
        ]);
    }

    private function authorize(Request $request): void
    {
        if (! Maintenance::isBypassAdmin($request->user())) {
            abort(403, 'Akses ditolak.');
        }
    }

    private function formatIds(string $raw): string
    {
        $ids = Maintenance::parseAdminIds($raw);

        return implode(', ', $ids);
    }

    private function formatIps(string $raw): string
    {
        return implode("\n", Maintenance::parseIps($raw));
    }
}

<?php

declare(strict_types=1);

namespace AlfaServerPrivacy\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Pterodactyl\Facades\Extensions;
use Throwable;

class MainAdmin
{
    public static function id(): int
    {
        $id = 0;
        try {
            $id = (int) Extensions::settings('alfa-admin-guard')->get('main_admin_id');
        } catch (Throwable) {
        }
        if ($id <= 0) {
            $id = (int) config('alfa-server-privacy.main_admin_id', 0);
        }
        if ($id <= 0) {
            $id = (int) env('PANEL_MAIN_ADMIN_ID', 0);
        }

        return $id;
    }

    public static function is(?Authenticatable $user): bool
    {
        $id = self::id();

        return $user !== null && $id > 0 && (int) $user->getAuthIdentifier() === $id;
    }

    public static function logDenied(Request $request, string $reason): void
    {
        try {
            if (Extensions::settings('alfa-server-privacy')->get('log_denied') !== true) {
                return;
            }

            $channel = Extensions::settings('alfa-server-privacy')->get('log_channel');
            $channel = in_array($channel, ['single', 'daily'], true) ? $channel : 'single';

            Log::channel($channel)->warning('alfa-server-privacy: akses server dibatasi', [
                'user_id' => $request->user()?->getAuthIdentifier(),
                'method' => $request->method(),
                'path' => $request->path(),
                'reason' => $reason,
            ]);
        } catch (Throwable) {
        }
    }
}

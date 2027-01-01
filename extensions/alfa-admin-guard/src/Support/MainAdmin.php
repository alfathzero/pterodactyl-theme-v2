<?php

declare(strict_types=1);

namespace AlfaAdminGuard\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Pterodactyl\Facades\Extensions;
use Throwable;

class MainAdmin
{
    /** Prefix path UI admin yang hanya boleh diakses Admin Utama. */
    public const array UI_PREFIXES = [
        'panel/nodes',
        'panel/locations',
        'panel/databases',
        'panel/mounts',
        'panel/eggs',
        'panel/settings',
        'panel/extensions',
        'panel/themes',
        'panel/widgets',
    ];

    /** Prefix path API admin yang hanya boleh diakses Admin Utama. */
    public const array API_PREFIXES = [
        'api/admin/nodes',
        'api/admin/locations',
        'api/admin/database-hosts',
        'api/admin/mounts',
        'api/admin/eggs',
        'api/admin/settings',
        'api/admin/extensions',
        'api/admin/themes',
    ];

    /**
     * Prefix API admin yang boleh dibaca (GET/HEAD) oleh admin lain agar form
     * Create/Manage Server (/panel/servers/new) tetap berfungsi.
     * Mutasi (POST/PUT/PATCH/DELETE) tetap diblokir.
     */
    public const array API_READ_ALLOWED_PREFIXES = [
        'api/admin/nodes',
        'api/admin/locations',
        'api/admin/database-hosts',
        'api/admin/mounts',
        'api/admin/eggs',
    ];

    /** Prefix path Application API yang hanya boleh diakses Admin Utama. */
    public const array APPLICATION_API_PREFIXES = [
        'api/application/nodes',
        'api/application/locations',
        'api/application/eggs',
    ];

    public const string MESSAGE = 'Maaf area sensitif di larang di akses';

    public static function id(): int
    {
        $id = 0;
        try {
            $id = (int) Extensions::settings('alfa-admin-guard')->get('main_admin_id');
        } catch (Throwable) {
        }

        if ($id <= 0) {
            $id = (int) config('alfa-admin-guard.main_admin_id', 0);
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

    public static function logDenied(Request $request, string $scope): void
    {
        try {
            if (Extensions::settings('alfa-admin-guard')->get('log_denied') !== true) {
                return;
            }

            $channel = Extensions::settings('alfa-admin-guard')->get('log_channel');
            $channel = in_array($channel, ['single', 'daily'], true) ? $channel : 'single';

            Log::channel($channel)->warning('alfa-admin-guard: akses area sensitif diblokir', [
                'user_id' => $request->user()?->getAuthIdentifier(),
                'method' => $request->method(),
                'path' => $request->path(),
                'scope' => $scope,
            ]);
        } catch (Throwable) {
        }
    }

    /**
     * Cocokkan path request (tanpa slash awal) dengan daftar prefix.
     * Prefix cocok kalau path sama persis atau diawali "prefix/".
     *
     * @param  list<string>  $prefixes
     */
    public static function matches(string $path, array $prefixes): bool
    {
        $path = trim($path, '/');

        foreach ($prefixes as $prefix) {
            $prefix = trim($prefix, '/');
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return true;
            }
        }

        return false;
    }
}

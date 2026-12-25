<?php

declare(strict_types=1);

namespace AlfaAdminGuard\Support;

use Illuminate\Contracts\Auth\Authenticatable;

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

    public const string MESSAGE = 'Maaf area sensitif di larang di akses';

    public static function id(): int
    {
        $id = (int) config('alfa-admin-guard.main_admin_id', 0);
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

<?php

declare(strict_types=1);

namespace AlfaServerPrivacy\Support;

use Illuminate\Database\Eloquent\Builder;

final class ApiKeyPrivacy
{
    public const string GLOBAL_SCOPE = 'alfa_api_key_privacy';

    /**
     * Admin non-utama hanya melihat/mengelola API key ptla miliknya sendiri di halaman
     * Application API. Admin Utama tidak dibatasi.
     */
    public static function applyScope(Builder $builder): void
    {
        $request = request();

        if (! $request->is('api/admin/api-keys') && ! $request->is('api/admin/api-keys/*')) {
            return;
        }

        $id = ServerPrivacy::restrictedAdminId();
        if ($id === null) {
            return;
        }

        $builder->where('api_keys.user_id', $id);
    }
}

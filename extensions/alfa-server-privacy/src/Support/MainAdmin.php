<?php

declare(strict_types=1);

namespace AlfaServerPrivacy\Support;

use Illuminate\Contracts\Auth\Authenticatable;

class MainAdmin
{
    public static function id(): int
    {
        $id = (int) config('alfa-server-privacy.main_admin_id', 0);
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
}

<?php

declare(strict_types=1);

namespace AlfaAdminGuard\Support;

use Illuminate\Http\Exceptions\HttpResponseException;
use Pterodactyl\Models\User;

final class AdminAccountGuard
{
    public const string MESSAGE = 'Hanya Admin Utama yang dapat membuat atau mengubah akun admin.';

    public const string CODE = 'ADMIN_ACCOUNT_FORBIDDEN';

    /**
     * ID admin non-utama yang sedang membatasi akun admin. Null berarti tidak dibatasi
     * (tamu, user biasa, Admin Utama, atau CLI).
     */
    private static function restrictedAdminId(): ?int
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return null;
        }

        if (! auth()->hasUser()) {
            return null;
        }

        $user = auth()->user();
        if (! $user instanceof User || ! $user->root_admin) {
            return null;
        }

        if (MainAdmin::is($user)) {
            return null;
        }

        return (int) $user->getAuthIdentifier();
    }

    public static function creating(User $user): void
    {
        if (self::restrictedAdminId() === null) {
            return;
        }

        if ((bool) $user->root_admin) {
            self::deny();
        }
    }

    public static function updating(User $user): void
    {
        $id = self::restrictedAdminId();
        if ($id === null) {
            return;
        }

        // Jangan izinkan promosi/demosi root_admin lewat jalur mana pun.
        if ($user->isDirty('root_admin')) {
            self::deny();
        }

        // Admin non-utama hanya boleh mengubah akunnya sendiri, bukan Admin Utama/admin lain.
        if ((bool) $user->getOriginal('root_admin') && (int) $user->getKey() !== $id) {
            self::deny();
        }
    }

    public static function deleting(User $user): void
    {
        if (self::restrictedAdminId() === null) {
            return;
        }

        if ((bool) $user->root_admin) {
            self::deny();
        }
    }

    private static function deny(): never
    {
        MainAdmin::logDenied(request(), 'admin-account');

        throw new HttpResponseException(response()->json([
            'message' => self::MESSAGE,
            'code' => self::CODE,
        ], 403));
    }
}

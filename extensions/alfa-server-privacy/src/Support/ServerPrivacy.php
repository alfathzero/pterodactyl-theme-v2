<?php

declare(strict_types=1);

namespace AlfaServerPrivacy\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Pterodactyl\Exceptions\DisplayException;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\User;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class ServerPrivacy
{
    public const string GLOBAL_SCOPE = 'alfa_server_privacy';

    private static ?int $loggedRequest = null;

    public const string OWNER_MESSAGE = 'Anda tidak dapat menetapkan pemilik server ke pengguna lain.';

    /**
     * ID admin yang sedang dibatasi ke server miliknya sendiri.
     * Null berarti tidak dibatasi (tamu, user biasa, Admin Utama, atau CLI).
     */
    public static function restrictedAdminId(): ?int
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

    public static function applyScope(Builder $builder): void
    {
        $id = self::restrictedAdminId();
        if ($id === null) {
            return;
        }

        $builder->where('servers.owner_id', $id);

        self::logOnce('scope');
    }

    private static function logOnce(string $reason): void
    {
        $request = request();
        $rid = spl_object_id($request);
        if (self::$loggedRequest === $rid) {
            return;
        }
        self::$loggedRequest = $rid;

        MainAdmin::logDenied($request, $reason);
    }

    public static function guardSave(Server $server): void
    {
        $id = self::restrictedAdminId();
        if ($id === null) {
            return;
        }

        if ($server->exists) {
            if ((int) $server->getOriginal('owner_id') !== $id) {
                throw self::notFound($server);
            }

            if ($server->isDirty('owner_id') && (int) $server->owner_id !== $id) {
                self::logOnce('owner-change');

                throw new AccessDeniedHttpException(self::OWNER_MESSAGE);
            }

            return;
        }

        if ((int) $server->owner_id !== $id) {
            self::logOnce('create-owner');

            throw new AccessDeniedHttpException(self::OWNER_MESSAGE);
        }
    }

    public static function guardDelete(Server $server): void
    {
        $id = self::restrictedAdminId();
        if ($id === null) {
            return;
        }

        if ((int) $server->owner_id !== $id) {
            self::logOnce('delete');

            throw self::notFound($server);
        }
    }

    /**
     * Cegah error foreign key saat admin yang dibatasi menghapus user yang
     * sebenarnya masih memiliki server, karena relasi servers ikut tersembunyi.
     */
    public static function guardUserDelete(User $user): void
    {
        if (self::restrictedAdminId() === null) {
            return;
        }

        $hasServers = Server::query()
            ->withoutGlobalScope(self::GLOBAL_SCOPE)
            ->where('owner_id', $user->getKey())
            ->exists();

        if ($hasServers) {
            self::logOnce('user-delete');

            throw new DisplayException(trans('admin/user.exceptions.user_has_servers'));
        }
    }

    private static function notFound(Server $server): ModelNotFoundException
    {
        return (new ModelNotFoundException)->setModel(Server::class, [$server->getKey()]);
    }
}

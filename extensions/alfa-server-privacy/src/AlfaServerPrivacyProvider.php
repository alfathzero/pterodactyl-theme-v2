<?php

declare(strict_types=1);

namespace AlfaServerPrivacy;

use AlfaServerPrivacy\Support\ServerPrivacy;
use Illuminate\Database\Eloquent\Builder;
use Pterodactyl\Extensions\ExtensionProvider;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\User;

class AlfaServerPrivacyProvider extends ExtensionProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom($this->extensionPath('config', 'alfa-server-privacy.php'), 'alfa-server-privacy');
    }

    public function boot(): void
    {
        Server::addGlobalScope(ServerPrivacy::GLOBAL_SCOPE, function (Builder $builder): void {
            ServerPrivacy::applyScope($builder);
        });

        Server::saving(function (Server $server): void {
            ServerPrivacy::guardSave($server);
        });

        Server::deleting(function (Server $server): void {
            ServerPrivacy::guardDelete($server);
        });

        User::deleting(function (User $user): void {
            ServerPrivacy::guardUserDelete($user);
        });
    }
}

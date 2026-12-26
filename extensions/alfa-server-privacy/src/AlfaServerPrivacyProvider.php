<?php

declare(strict_types=1);

namespace AlfaServerPrivacy;

use AlfaServerPrivacy\Support\ApiKeyPrivacy;
use AlfaServerPrivacy\Support\ServerPrivacy;
use Illuminate\Database\Eloquent\Builder;
use Pterodactyl\Extensions\ExtensionProvider;
use Pterodactyl\Models\ApiKey;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\User;
use Pterodactyl\Services\Extensions\ExtensionSettingDefinition;
use Pterodactyl\Services\Extensions\ExtensionSettingsDefinition;

class AlfaServerPrivacyProvider extends ExtensionProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom($this->extensionPath('config', 'alfa-server-privacy.php'), 'alfa-server-privacy');

        $this->registerSettings(new ExtensionSettingsDefinition($this->settings(), [
            ExtensionSettingDefinition::make('log_denied', 'log_denied', false, ['boolean'])
                ->label('Catat akses ditolak')
                ->help('Tulis log saat admin non-utama dibatasi ke server miliknya. Default mati.')
                ->field('toggle'),
            ExtensionSettingDefinition::make('log_channel', 'log_channel', 'single')
                ->label('Channel log')
                ->help('Channel log Laravel untuk catatan pembatasan server. Default single.')
                ->field('select', [
                    ['value' => 'single', 'label' => 'single (laravel.log)'],
                    ['value' => 'daily', 'label' => 'daily (laravel-YYYY-MM-DD.log)'],
                ]),
        ]));
    }

    public function boot(): void
    {
        Server::addGlobalScope(ServerPrivacy::GLOBAL_SCOPE, function (Builder $builder): void {
            ServerPrivacy::applyScope($builder);
        });

        ApiKey::addGlobalScope(ApiKeyPrivacy::GLOBAL_SCOPE, function (Builder $builder): void {
            ApiKeyPrivacy::applyScope($builder);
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

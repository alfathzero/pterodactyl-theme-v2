<?php

declare(strict_types=1);

namespace AlfaAdminGuard;

use AlfaAdminGuard\Http\Middleware\GuardAdminApi;
use AlfaAdminGuard\Http\Middleware\GuardAdminWeb;
use AlfaAdminGuard\Http\Middleware\GuardApplicationApi;
use AlfaAdminGuard\Support\AdminAccountGuard;
use Pterodactyl\Extensions\ExtensionProvider;
use Pterodactyl\Models\User;
use Pterodactyl\Services\Extensions\ExtensionSettingDefinition;
use Pterodactyl\Services\Extensions\ExtensionSettingsDefinition;

class AlfaAdminGuardProvider extends ExtensionProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom($this->extensionPath('config', 'alfa-admin-guard.php'), 'alfa-admin-guard');

        $this->registerSettings(new ExtensionSettingsDefinition($this->settings(), [
            ExtensionSettingDefinition::make('main_admin_id', 'main_admin_id', (int) env('PANEL_MAIN_ADMIN_ID', 0), ['integer', 'min:1', 'exists:users,id'])
                ->label('ID Admin Utama')
                ->help('ID user yang boleh membuka area admin sensitif. Harus user yang ada dan > 0; kalau kosong/0 semua admin non-utama diblokir.')
                ->field('number')
                ->normalizeUsing(fn (mixed $value): mixed => $value === null ? null : (int) $value),
            ExtensionSettingDefinition::make('log_denied', 'log_denied', false, ['boolean'])
                ->label('Catat akses ditolak')
                ->help('Tulis log saat admin non-utama diblokir dari area sensitif. Default mati.')
                ->field('toggle'),
            ExtensionSettingDefinition::make('log_channel', 'log_channel', 'single')
                ->label('Channel log')
                ->help('Channel log Laravel untuk catatan akses ditolak. Default single.')
                ->field('select', [
                    ['value' => 'single', 'label' => 'single (laravel.log)'],
                    ['value' => 'daily', 'label' => 'daily (laravel-YYYY-MM-DD.log)'],
                ]),
        ]));
    }

    public function boot(): void
    {
        $this->loadExtensionViews();
        $this->registerApiRoutes();

        $router = $this->app['router'];
        $router->pushMiddlewareToGroup('admin-api', GuardAdminApi::class);
        $router->pushMiddlewareToGroup('application-api', GuardApplicationApi::class);
        $router->pushMiddlewareToGroup('web', GuardAdminWeb::class);

        User::creating(function (User $user): void {
            AdminAccountGuard::creating($user);
        });

        User::updating(function (User $user): void {
            AdminAccountGuard::updating($user);
        });

        User::deleting(function (User $user): void {
            AdminAccountGuard::deleting($user);
        });
    }
}

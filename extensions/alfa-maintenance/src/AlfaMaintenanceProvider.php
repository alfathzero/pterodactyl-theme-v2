<?php

declare(strict_types=1);

namespace AlfaMaintenance;

use AlfaMaintenance\Console\Commands\MaintenanceCommand;
use AlfaMaintenance\Http\Middleware\MaintenanceLock;
use Pterodactyl\Extensions\ExtensionProvider;
use Pterodactyl\Services\Extensions\ExtensionSettingDefinition;
use Pterodactyl\Services\Extensions\ExtensionSettingsDefinition;

class AlfaMaintenanceProvider extends ExtensionProvider
{
    public function register(): void
    {
        $this->registerSettings(new ExtensionSettingsDefinition($this->settings(), [
            ExtensionSettingDefinition::make('enabled', 'enabled', false, ['boolean'])
                ->label('Aktifkan maintenance mode')
                ->help('Kalau aktif, semua halaman panel dan API dikunci dengan halaman maintenance.')
                ->field('toggle'),
            ExtensionSettingDefinition::make('title', 'title', 'Maintenance', ['string', 'max:120'])
                ->label('Judul maintenance')
                ->field('text'),
            ExtensionSettingDefinition::make('message', 'message', 'Website sedang dalam pemeliharaan, kembali lagi nanti.', ['string', 'max:1000'])
                ->label('Pesan maintenance')
                ->textarea(1000),
            ExtensionSettingDefinition::make('badge', 'badge', 'PEMELIHARAAN', ['nullable', 'string', 'max:60'])
                ->label('Label badge')
                ->field('text'),
            ExtensionSettingDefinition::make('brand', 'brand', '', ['nullable', 'string', 'max:120'])
                ->label('Nama brand')
                ->help('Kosongkan untuk memakai nama aplikasi panel.')
                ->field('text'),
            ExtensionSettingDefinition::make('progress', 'progress', 60, ['nullable', 'integer', 'min:0', 'max:100'])
                ->label('Progres perbaikan (0-100)')
                ->field('number')
                ->normalizeUsing(fn (mixed $value): mixed => $value === null || $value === '' ? null : (int) $value),
            ExtensionSettingDefinition::make('eta', 'eta', '', ['nullable', 'string', 'max:120'])
                ->label('Estimasi selesai')
                ->field('text'),
            ExtensionSettingDefinition::make('admin_ids', 'admin_ids', '', ['nullable', 'string', 'max:2000'])
                ->label('ID admin bypass')
                ->help('Pisahkan dengan koma. Admin Utama dari alfa-admin-guard otomatis ikut sebagai bypass.')
                ->field('text'),
            ExtensionSettingDefinition::make('allow_ips', 'allow_ips', '', ['nullable', 'string', 'max:4000'])
                ->label('IP whitelist')
                ->help('Satu IP per baris atau pisahkan koma. Mendukung wildcard (*) dan CIDR (mis. 10.0.0.0/24).')
                ->textarea(4000),
        ]));
    }

    public function boot(): void
    {
        $this->loadExtensionViews();
        $this->registerApiRoutes();
        $this->registerCommands([MaintenanceCommand::class]);
        $this->registerWebRoutes($this->extensionPath('routes', 'web-public.php'));
        $this->registerRootRoutes($this->extensionPath('routes', 'root.php'));

        $router = $this->app['router'];
        foreach (['web', 'admin-api', 'client-api', 'application-api'] as $group) {
            $router->pushMiddlewareToGroup($group, MaintenanceLock::class);
        }
    }
}

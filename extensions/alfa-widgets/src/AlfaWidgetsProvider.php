<?php

namespace AlfaWidgets;

use Pterodactyl\Extensions\ExtensionProvider;
use Pterodactyl\Services\Extensions\ExtensionSettingDefinition;
use Pterodactyl\Services\Extensions\ExtensionSettingsDefinition;

class AlfaWidgetsProvider extends ExtensionProvider
{
    public function register(): void
    {
        $this->registerSettings(new ExtensionSettingsDefinition($this->settings(), [
            ExtensionSettingDefinition::make('vps_refresh_seconds', 'vps_refresh_seconds', 15, ['integer', 'min:5', 'max:120'])
                ->label('Refresh widget VPS (detik)')
                ->help('Interval widget VPS Real-Time mengambil data baru. Default 15 detik.')
                ->field('number')
                ->normalizeUsing(fn (mixed $value): mixed => $value === null ? null : (int) $value)
                ->frontend()
                ->frontendType('number'),
            ExtensionSettingDefinition::make('vps_cache_seconds', 'vps_cache_seconds', 14, ['integer', 'min:1', 'max:60'])
                ->label('Cache data VPS (detik)')
                ->help('Data host dipakai ulang selama N detik sebelum dihitung lagi. Default 14 detik.')
                ->field('number')
                ->normalizeUsing(fn (mixed $value): mixed => $value === null ? null : (int) $value),
            ExtensionSettingDefinition::make('announcement_limit', 'announcement_limit', 20, ['integer', 'min:1', 'max:100'])
                ->label('Batas pengumuman')
                ->help('Jumlah pengumuman aktif yang dikirim ke dashboard dan halaman server. Default 20.')
                ->field('number')
                ->normalizeUsing(fn (mixed $value): mixed => $value === null ? null : (int) $value),
        ]));
    }

    public function boot(): void
    {
        $this->registerApiRoutes();
        $webRoutes = $this->extensionPath('routes/web.php');
        if (is_file($webRoutes)) {
            $this->registerWebRoutes($webRoutes);
        }
    }
}

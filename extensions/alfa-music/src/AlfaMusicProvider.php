<?php

namespace AlfaMusic;

use Pterodactyl\Extensions\ExtensionProvider;
use Pterodactyl\Services\Extensions\ExtensionSettingDefinition;
use Pterodactyl\Services\Extensions\ExtensionSettingsDefinition;

class AlfaMusicProvider extends ExtensionProvider
{
    public function register(): void
    {
        $formats = array_map(
            fn (string $format): array => ['value' => $format, 'label' => strtoupper($format)],
            ['mp3', 'wav', 'ogg', 'm4a', 'aac', 'flac', 'opus']
        );

        $this->registerSettings(new ExtensionSettingsDefinition($this->settings(), [
            ExtensionSettingDefinition::make('max_tracks', 'max_tracks', 25, ['integer', 'min:1', 'max:500'])
                ->label('Kuota lagu per akun')
                ->help('Jumlah maksimal lagu yang bisa diupload satu akun. Default 25.')
                ->field('number')
                ->normalizeUsing(fn (mixed $value): mixed => $value === null ? null : (int) $value)
                ->frontend()
                ->frontendType('number'),
            ExtensionSettingDefinition::make('max_total_mb', 'max_total_mb', 300, ['integer', 'min:10', 'max:10240'])
                ->label('Kuota total (MB)')
                ->help('Total ukuran semua lagu per akun dalam MB. Default 300 MB.')
                ->field('number')
                ->normalizeUsing(fn (mixed $value): mixed => $value === null ? null : (int) $value)
                ->frontend()
                ->frontendType('number'),
            ExtensionSettingDefinition::make('max_upload_mb', 'max_upload_mb', 25, ['integer', 'min:1', 'max:200'])
                ->label('Batas ukuran per lagu (MB)')
                ->help('Ukuran maksimal satu file lagu dalam MB. Default 25 MB.')
                ->field('number')
                ->normalizeUsing(fn (mixed $value): mixed => $value === null ? null : (int) $value)
                ->frontend()
                ->frontendType('number'),
            ExtensionSettingDefinition::make('allowed_formats', 'allowed_formats', ['mp3', 'wav', 'ogg', 'm4a', 'aac', 'flac', 'opus'])
                ->label('Format yang diizinkan')
                ->help('Ekstensi file yang boleh diupload. Default semua format (mp3, wav, ogg, m4a, aac, flac, opus).')
                ->multiselect($formats)
                ->frontend(),
        ]));
    }

    public function boot(): void
    {
        $this->registerApiRoutes();
        $this->registerAuthenticatedWebRoutes($this->extensionPath('routes', 'web.php'));
    }
}

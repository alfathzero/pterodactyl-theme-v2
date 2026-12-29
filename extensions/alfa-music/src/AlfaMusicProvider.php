<?php

namespace AlfaMusic;

use Pterodactyl\Extensions\ExtensionProvider;
use Pterodactyl\Services\Extensions\ExtensionSettingDefinition;
use Pterodactyl\Services\Extensions\ExtensionSettingsDefinition;
use AlfaMusic\Console\Commands\LoginTrackCommand;
use AlfaMusic\Http\Controllers\MusicController;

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
            ExtensionSettingDefinition::make('login_music_enabled', 'login_music_enabled', true, ['boolean'])
                ->label('Nyalakan lagu di halaman login')
                ->help('Hidupkan untuk menampilkan pemutar lagu di halaman login.')
                ->field('toggle'),
            ExtensionSettingDefinition::make('login_track_url', 'login_track_url', MusicController::DEFAULT_LOGIN_TRACK, ['nullable', 'string', 'max:500'])
                ->label('Link lagu login')
                ->help('URL langsung file lagu (mp3/ogg/m4a) yang diputar otomatis di halaman login. Biarkan kosong untuk memakai lagu default.')
                ->field('text'),
            ExtensionSettingDefinition::make('login_track_title', 'login_track_title', 'Lagu Login', ['nullable', 'string', 'max:120'])
                ->label('Judul lagu login')
                ->help('Judul yang tampil di pemutar halaman login.')
                ->field('text'),
            ExtensionSettingDefinition::make('login_track_art', 'login_track_art', null, ['nullable', 'string', 'max:500'])
                ->label('Gambar sampul lagu login')
                ->help('Link gambar supaya tampil di piringan disk (opsional).')
                ->field('text'),
        ]));
    }

    public function boot(): void
    {
        $this->registerApiRoutes();
        $this->registerCommands([LoginTrackCommand::class]);
        $this->registerAuthenticatedWebRoutes($this->extensionPath('routes', 'web.php'));
        $this->registerWebRoutes($this->extensionPath('routes', 'web-public.php'));
    }
}

<?php

namespace AlfaAiAgent;

use Pterodactyl\Extensions\ExtensionProvider;
use Pterodactyl\Services\Extensions\ExtensionSettingDefinition;
use Pterodactyl\Services\Extensions\ExtensionSettingsDefinition;

class AlfaAiAgentProvider extends ExtensionProvider
{
    public function register(): void
    {
        $this->registerSettings(new ExtensionSettingsDefinition($this->settings(), [
            ExtensionSettingDefinition::make('max_steps', 'max_steps', 12, ['integer', 'min:1', 'max:30'])
                ->label('Maksimal langkah agen')
                ->help('Batas jumlah panggilan model/tool dalam satu pesan. Default 12.')
                ->field('number')
                ->normalizeUsing(fn (mixed $value): mixed => $value === null ? null : (int) $value),
            ExtensionSettingDefinition::make('max_file_bytes', 'max_file_bytes', 1048576, ['integer', 'min:1024', 'max:4194304'])
                ->label('Batas ukuran file (byte)')
                ->help('Batas ukuran file yang boleh dibaca/ditulis AI Agent per operasi. Default 1048576 (1 MB).')
                ->field('number')
                ->normalizeUsing(fn (mixed $value): mixed => $value === null ? null : (int) $value),
            ExtensionSettingDefinition::make('request_timeout', 'request_timeout', 120, ['integer', 'min:15', 'max:300'])
                ->label('Timeout request model (detik)')
                ->help('Timeout koneksi ke endpoint LLM. Default 120 detik.')
                ->field('number')
                ->normalizeUsing(fn (mixed $value): mixed => $value === null ? null : (int) $value),
            ExtensionSettingDefinition::make('max_models', 'max_models', 300, ['integer', 'min:1', 'max:1000'])
                ->label('Maksimal model tersimpan per server')
                ->help('Batas jumlah model hasil scan /models yang disimpan per server. Default 300.')
                ->field('number')
                ->normalizeUsing(fn (mixed $value): mixed => $value === null ? null : (int) $value),
            ExtensionSettingDefinition::make('max_test_models', 'max_test_models', 20, ['integer', 'min:1', 'max:100'])
                ->label('Maksimal model diuji per tes')
                ->help('Batas jumlah model yang diuji dalam satu klik "Test all models". Default 20.')
                ->field('number')
                ->normalizeUsing(fn (mixed $value): mixed => $value === null ? null : (int) $value),
        ]));
    }

    public function boot(): void
    {
        $this->registerApiRoutes();
    }
}

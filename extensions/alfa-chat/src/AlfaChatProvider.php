<?php

namespace AlfaChat;

use AlfaChat\Console\Commands\PruneChatCommand;
use Illuminate\Console\Scheduling\Schedule;
use Pterodactyl\Extensions\ExtensionProvider;
use Pterodactyl\Services\Extensions\ExtensionSettingDefinition;
use Pterodactyl\Services\Extensions\ExtensionSettingsDefinition;

class AlfaChatProvider extends ExtensionProvider
{
    public function register(): void
    {
        $this->registerSettings(new ExtensionSettingsDefinition($this->settings(), [
            ExtensionSettingDefinition::make('poll_seconds', 'poll_seconds', 3, ['integer', 'min:1', 'max:30'])
                ->label('Refresh chat (detik)')
                ->help('Interval polling pesan baru di layar chat. Default 3 detik.')
                ->field('number')
                ->normalizeUsing(fn (mixed $value): mixed => $value === null ? null : (int) $value)
                ->frontend()
                ->frontendType('number'),
            ExtensionSettingDefinition::make('message_limit', 'message_limit', 100, ['integer', 'min:20', 'max:500'])
                ->label('Jumlah pesan tampil')
                ->help('Jumlah pesan terakhir yang diambil server. Default 100.')
                ->field('number')
                ->normalizeUsing(fn (mixed $value): mixed => $value === null ? null : (int) $value),
            ExtensionSettingDefinition::make('max_message_length', 'max_message_length', 2000, ['integer', 'min:100', 'max:10000'])
                ->label('Panjang pesan maksimal')
                ->help('Batas karakter per pesan chat. Default 2000.')
                ->field('number')
                ->normalizeUsing(fn (mixed $value): mixed => $value === null ? null : (int) $value)
                ->frontend()
                ->frontendType('number'),
            ExtensionSettingDefinition::make('prune_hours', 'prune_hours', 24, ['integer', 'min:1', 'max:720'])
                ->label('Retensi pesan (jam)')
                ->help('Pesan lebih lama dari N jam dihapus oleh prune terjadwal. Default 24 jam.')
                ->field('number')
                ->normalizeUsing(fn (mixed $value): mixed => $value === null ? null : (int) $value),
        ]));
    }

    public function boot(): void
    {
        $this->registerApiRoutes();
        $this->registerCommands([PruneChatCommand::class]);
        $this->registerSchedule(fn (Schedule $schedule) => $schedule->command('alfa-chat:prune')->hourly());
    }
}

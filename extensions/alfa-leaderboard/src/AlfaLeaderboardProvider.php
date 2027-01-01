<?php

namespace AlfaLeaderboard;

use AlfaLeaderboard\Console\Commands\CollectLeaderboardCommand;
use Illuminate\Console\Scheduling\Schedule;
use Pterodactyl\Extensions\ExtensionProvider;
use Pterodactyl\Facades\Extensions;
use Pterodactyl\Services\Extensions\ExtensionSettingDefinition;
use Pterodactyl\Services\Extensions\ExtensionSettingsDefinition;

class AlfaLeaderboardProvider extends ExtensionProvider
{
    public function register(): void
    {
        $metrics = [
            ['value' => 'cpu', 'label' => 'CPU'],
            ['value' => 'memory', 'label' => 'RAM'],
            ['value' => 'disk', 'label' => 'Disk'],
        ];
        $intervals = [
            ['value' => 1, 'label' => 'Setiap 1 menit'],
            ['value' => 5, 'label' => 'Setiap 5 menit'],
            ['value' => 15, 'label' => 'Setiap 15 menit'],
            ['value' => 30, 'label' => 'Setiap 30 menit'],
        ];

        $this->registerSettings(new ExtensionSettingsDefinition($this->settings(), [
            ExtensionSettingDefinition::make('default_metric', 'default_metric', 'cpu')
                ->label('Metrik awal')
                ->help('Metrik yang dipilih saat layar leaderboard dibuka. Default CPU.')
                ->field('select', $metrics)
                ->frontend()
                ->frontendType('string'),
            ExtensionSettingDefinition::make('default_limit', 'default_limit', 10, ['integer', 'min:5', 'max:50'])
                ->label('Jumlah server awal')
                ->help('Banyak baris leaderboard yang ditampilkan. Default 10.')
                ->field('number')
                ->normalizeUsing(fn (mixed $value): mixed => $value === null ? null : (int) $value)
                ->frontend()
                ->frontendType('number'),
            ExtensionSettingDefinition::make('refresh_seconds', 'refresh_seconds', 10, ['integer', 'min:5', 'max:120'])
                ->label('Refresh leaderboard (detik)')
                ->help('Interval layar leaderboard mengambil data baru. Default 10 detik.')
                ->field('number')
                ->normalizeUsing(fn (mixed $value): mixed => $value === null ? null : (int) $value)
                ->frontend()
                ->frontendType('number'),
            ExtensionSettingDefinition::make('collect_every_minutes', 'collect_every_minutes', 1)
                ->label('Interval collector')
                ->help('Seberapa sering statistik resource server dikumpulkan. Default tiap 1 menit.')
                ->field('select', $intervals)
                ->normalizeUsing(fn (mixed $value): mixed => $value === null ? null : (int) $value),
        ]));
    }

    public function boot(): void
    {
        $this->registerApiRoutes();
        $this->registerCommands([CollectLeaderboardCommand::class]);
        $this->registerSchedule(function (Schedule $schedule): void {
            $minutes = (int) rescue(fn (): mixed => Extensions::settings('alfa-leaderboard')->get('collect_every_minutes'), 1, false);
            $event = $schedule->command('alfa-leaderboard:collect')->withoutOverlapping();
            match ($minutes) {
                5 => $event->everyFiveMinutes(),
                15 => $event->everyFifteenMinutes(),
                30 => $event->everyThirtyMinutes(),
                60 => $event->hourly(),
                default => $event->everyMinute(),
            };
        });
    }
}

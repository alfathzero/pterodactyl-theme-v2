<?php

namespace AlfaLeaderboard;

use AlfaLeaderboard\Console\Commands\CollectLeaderboardCommand;
use Illuminate\Console\Scheduling\Schedule;
use Pterodactyl\Extensions\ExtensionProvider;

class AlfaLeaderboardProvider extends ExtensionProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        $this->registerApiRoutes();
        $this->registerCommands([CollectLeaderboardCommand::class]);
        $this->registerSchedule(fn (Schedule $schedule) => $schedule->command('alfa-leaderboard:collect')->everyMinute()->withoutOverlapping());
    }
}

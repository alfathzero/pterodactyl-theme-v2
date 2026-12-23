<?php

namespace AlfaChat;

use AlfaChat\Console\Commands\PruneChatCommand;
use Illuminate\Console\Scheduling\Schedule;
use Pterodactyl\Extensions\ExtensionProvider;

class AlfaChatProvider extends ExtensionProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        $this->registerApiRoutes();
        $this->registerCommands([PruneChatCommand::class]);
        $this->registerSchedule(fn (Schedule $schedule) => $schedule->command('alfa-chat:prune')->hourly());
    }
}

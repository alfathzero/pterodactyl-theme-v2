<?php

namespace AlfaLeaderboard\Console\Commands;

use AlfaLeaderboard\LeaderboardCollector;
use Illuminate\Console\Command;

class CollectLeaderboardCommand extends Command
{
    protected $signature = 'alfa-leaderboard:collect';

    protected $description = 'Kumpulkan statistik resource server untuk leaderboard Alfa';

    public function handle(LeaderboardCollector $collector): int
    {
        $count = $collector->collect();
        $this->info("Collected leaderboard stats for {$count} servers.");

        return self::SUCCESS;
    }
}

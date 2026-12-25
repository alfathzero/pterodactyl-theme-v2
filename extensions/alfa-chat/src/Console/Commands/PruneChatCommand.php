<?php

namespace AlfaChat\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Facades\Extensions;

class PruneChatCommand extends Command
{
    protected $signature = 'alfa-chat:prune {--hours= : Hapus pesan lebih lama dari N jam (default dari setting, 24)}';

    protected $description = 'Hapus pesan chat Alfa yang lebih lama dari N jam';

    public function handle(): int
    {
        $option = $this->option('hours');
        $hours = $option !== null && $option !== ''
            ? (int) $option
            : (int) (Extensions::settings('alfa-chat')->get('prune_hours') ?? 24);
        $hours = max(1, min(720, $hours));
        $cutoff = now()->subHours($hours);

        $ids = DB::table('alfa_chat_messages')->where('created_at', '<', $cutoff)->pluck('id');
        if ($ids->isNotEmpty()) {
            DB::table('alfa_chat_reactions')->whereIn('message_id', $ids)->delete();
            DB::table('alfa_chat_messages')->whereIn('id', $ids)->delete();
        }

        DB::table('alfa_chat_presence')->where('last_seen', '<', now()->subMinutes(10))->delete();
        DB::table('alfa_chat_mutes')->whereNotNull('muted_until')->where('muted_until', '<', now())->delete();

        $this->info('Pruned ' . $ids->count() . ' chat messages older than ' . $hours . 'h.');

        return self::SUCCESS;
    }
}

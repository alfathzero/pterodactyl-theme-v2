<?php

namespace AlfaAiAgent\Jobs;

use AlfaAiAgent\Support\AgentRunner;
use AlfaAiAgent\Support\ConfigRepository;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Models\Server;
use Throwable;

class RunAgentJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;
    public int $timeout = 1800;
    public bool $failOnTimeout = true;

    public function __construct(
        public readonly int $serverId,
        public readonly int $userId,
        public readonly int $conversationId,
        public readonly string $runToken
    ) {}

    public function handle(): void
    {
        $lock = Cache::lock('alfa-ai-agent-run-'.$this->conversationId.'-'.$this->runToken, $this->timeout + 30);
        if (! $lock->get()) {
            return;
        }

        try {
            $conversation = DB::table(ConfigRepository::CONVERSATIONS_TABLE)
                ->where('id', $this->conversationId)
                ->first();

            if (
                $conversation === null
                || (string) ($conversation->run_token ?? '') !== $this->runToken
                || (string) ($conversation->run_status ?? '') !== 'running'
            ) {
                return;
            }

            $server = Server::find($this->serverId);
            if (
                $server === null
                || (int) $server->owner_id !== $this->userId
                || (int) $conversation->server_id !== (int) $server->id
                || (int) $conversation->user_id !== $this->userId
            ) {
                $this->finish('Pemilik server atau percakapan sudah berubah.');
                if ($server !== null && (int) $server->owner_id !== $this->userId) {
                    ConfigRepository::purgeServer((int) $server->id);
                }
                return;
            }

            ConfigRepository::purgeIfOwnerMismatch($server);
            $config = ConfigRepository::find($server);
            if ($config === null || ! (bool) $config->enabled) {
                $this->finish('AI Agent belum dikonfigurasi atau sedang dinonaktifkan.');
                $this->appendMessage('⚠️ Gagal menjalankan AI Agent: AI Agent belum dikonfigurasi atau sedang dinonaktifkan.');
                return;
            }

            $runner = new AgentRunner($server, $this->userId);
            $outcome = $runner->run($config, $conversation, '', $this->runToken, false);
            $this->finish($outcome['error']);
        } catch (Throwable $e) {
            $this->finish($e->getMessage());
            $this->appendMessage('⚠️ Gagal menjalankan AI Agent: '.mb_substr($e->getMessage(), 0, 400));
        } finally {
            try {
                $lock->release();
            } catch (Throwable) {
                // Lock sudah kedaluwarsa atau dipegang proses lain.
            }
        }
    }

    public function failed(Throwable $e): void
    {
        $updated = $this->finish($e->getMessage());
        if ($updated) {
            $this->appendMessage('⚠️ Proses AI Agent terhenti: '.mb_substr($e->getMessage(), 0, 400));
        }
    }

    private function finish(?string $error = null): bool
    {
        return DB::table(ConfigRepository::CONVERSATIONS_TABLE)
            ->where('id', $this->conversationId)
            ->where('run_token', $this->runToken)
            ->where('run_status', 'running')
            ->update([
                'run_status' => 'idle',
                'run_token' => null,
                'run_error' => $error !== null && $error !== '' ? mb_substr($error, 0, 400) : null,
                'cancel_requested' => false,
                'run_heartbeat_at' => now(),
                'updated_at' => now(),
            ]) > 0;
    }

    private function appendMessage(string $content): void
    {
        if (! DB::table(ConfigRepository::CONVERSATIONS_TABLE)->where('id', $this->conversationId)->exists()) {
            return;
        }

        DB::table(ConfigRepository::MESSAGES_TABLE)->insert([
            'conversation_id' => $this->conversationId,
            'role' => 'assistant',
            'content' => $content,
            'created_at' => now(),
        ]);
    }
}

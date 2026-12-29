<?php

namespace AlfaAiAgent\Http\Controllers;

use AlfaAiAgent\Jobs\RunAgentJob;
use AlfaAiAgent\Support\ConfigRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Pterodactyl\Models\Server;
use Throwable;

class ConversationController extends AgentController
{
    public function index(Request $request, Server $server): JsonResponse
    {
        $userId = $this->guard($request, $server);

        $rows = DB::table(ConfigRepository::CONVERSATIONS_TABLE)
            ->where('server_id', $server->id)
            ->where('user_id', $userId)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return new JsonResponse([
            'conversations' => $rows->map(fn (object $row): array => $this->conversationPayload($row))->values()->all(),
            'config' => ConfigRepository::payload(ConfigRepository::find($server), $server),
        ]);
    }

    public function store(Request $request, Server $server): JsonResponse
    {
        $userId = $this->guard($request, $server);
        $data = $request->validate(['title' => ['nullable', 'string', 'max:160']]);
        $now = now();

        $id = DB::table(ConfigRepository::CONVERSATIONS_TABLE)->insertGetId([
            'server_id' => (int) $server->id,
            'user_id' => $userId,
            'title' => trim((string) ($data['title'] ?? '')) ?: 'Percakapan baru',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $row = $this->findConversation($server, $userId, (int) $id);

        return new JsonResponse([
            'message' => 'Percakapan dibuat.',
            'conversation' => $this->conversationPayload($row),
            'messages' => [],
        ], 201);
    }

    public function show(Request $request, Server $server, int $id): JsonResponse
    {
        $userId = $this->guard($request, $server);
        $conversation = $this->findConversation($server, $userId, $id);

        return new JsonResponse([
            'conversation' => $this->conversationPayload($conversation),
            'messages' => $this->messagesFor((int) $conversation->id),
        ]);
    }

    public function update(Request $request, Server $server, int $id): JsonResponse
    {
        $userId = $this->guard($request, $server);
        $conversation = $this->findConversation($server, $userId, $id);
        $data = $request->validate(['title' => ['required', 'string', 'max:160']]);
        $title = trim((string) $data['title']);

        if ($title === '') {
            return new JsonResponse(['message' => 'Judul tidak boleh kosong.'], 422);
        }

        DB::table(ConfigRepository::CONVERSATIONS_TABLE)
            ->where('id', $conversation->id)
            ->update(['title' => mb_substr($title, 0, 160), 'updated_at' => now()]);

        return new JsonResponse([
            'message' => 'Judul percakapan diperbarui.',
            'conversation' => $this->conversationPayload($this->findConversation($server, $userId, $id)),
        ]);
    }

    public function destroy(Request $request, Server $server, int $id): JsonResponse
    {
        $userId = $this->guard($request, $server);
        $conversation = $this->findConversation($server, $userId, $id);

        DB::table(ConfigRepository::MESSAGES_TABLE)->where('conversation_id', $conversation->id)->delete();
        DB::table(ConfigRepository::CONVERSATIONS_TABLE)->where('id', $conversation->id)->delete();

        return new JsonResponse(['message' => 'Percakapan dihapus.']);
    }

    public function sendMessage(Request $request, Server $server, int $id): JsonResponse
    {
        $userId = $this->guard($request, $server);
        $conversation = $this->findConversation($server, $userId, $id);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:20000'],
        ]);
        $prompt = trim((string) $data['message']);
        if ($prompt === '') {
            return new JsonResponse(['message' => 'Pesan tidak boleh kosong.'], 422);
        }

        $config = ConfigRepository::find($server);
        if ($config === null) {
            return new JsonResponse(['message' => 'Konfigurasi AI Agent belum diatur. Isi endpoint, API key, dan model dulu.'], 422);
        }
        if (! (bool) $config->enabled) {
            return new JsonResponse(['message' => 'AI Agent sedang dinonaktifkan untuk server ini.'], 422);
        }

        $token = (string) Str::uuid();
        $stale = ConfigRepository::staleSeconds();
        $claimed = DB::transaction(function () use ($conversation, $userId, $prompt, $token, $stale): bool {
            $now = now();
            $affected = DB::table(ConfigRepository::CONVERSATIONS_TABLE)
                ->where('id', $conversation->id)
                ->where(function ($query) use ($now, $stale): void {
                    $query->where('run_status', '!=', 'running')
                        ->orWhereNull('run_heartbeat_at')
                        ->orWhere('run_heartbeat_at', '<', $now->copy()->subSeconds($stale));
                })
                ->update([
                    'run_status' => 'running',
                    'run_token' => $token,
                    'run_started_at' => $now,
                    'run_heartbeat_at' => $now,
                    'cancel_requested' => false,
                    'run_error' => null,
                    'updated_at' => $now,
                ]);

            if ($affected === 0) {
                return false;
            }

            DB::table(ConfigRepository::MESSAGES_TABLE)->insert([
                'conversation_id' => $conversation->id,
                'role' => 'user',
                'content' => $prompt,
                'created_at' => $now,
            ]);

            if ((string) $conversation->title === 'Percakapan baru') {
                DB::table(ConfigRepository::CONVERSATIONS_TABLE)->where('id', $conversation->id)->update([
                    'title' => mb_substr(preg_replace('/\s+/', ' ', $prompt) ?? $prompt, 0, 80),
                    'updated_at' => $now,
                ]);
            }

            return true;
        });

        if (! $claimed) {
            return new JsonResponse([
                'message' => 'AI Agent masih berjalan di percakapan ini. Tunggu selesai atau klik Stop dulu.',
            ], 409);
        }

        $conversationRow = $this->findConversation($server, $userId, $id);
        $conversationPayload = $this->conversationPayload($conversationRow);
        $messages = $this->messagesFor((int) $conversationRow->id);

        try {
            RunAgentJob::dispatch((int) $server->id, $userId, (int) $conversationRow->id, $token);
        } catch (Throwable $e) {
            $this->finalizeRun((int) $conversationRow->id, $token, 'Gagal memulai worker AI Agent: '.$e->getMessage());

            return new JsonResponse([
                'message' => 'Gagal memulai AI Agent: '.mb_substr($e->getMessage(), 0, 240),
            ], 500);
        }

        return new JsonResponse([
            'conversation' => $conversationPayload,
            'messages' => $messages,
            'error' => null,
        ], 202);
    }

    public function progress(Request $request, Server $server, int $id): JsonResponse
    {
        $userId = $this->guard($request, $server);
        $conversation = $this->findConversation($server, $userId, $id);
        $this->finalizeStale($conversation);
        $conversation = $this->findConversation($server, $userId, $id);
        $afterId = max(0, (int) $request->query('after_id', 0));

        return new JsonResponse([
            'conversation' => $this->conversationPayload($conversation),
            'messages' => $this->messagesFor((int) $conversation->id, $afterId),
            'error' => $conversation->run_error,
        ]);
    }

    public function cancel(Request $request, Server $server, int $id): JsonResponse
    {
        $userId = $this->guard($request, $server);
        $conversation = $this->findConversation($server, $userId, $id);
        $this->finalizeStale($conversation);
        $conversation = $this->findConversation($server, $userId, $id);

        if ((string) ($conversation->run_status ?? 'idle') === 'running') {
            DB::table(ConfigRepository::CONVERSATIONS_TABLE)
                ->where('id', $conversation->id)
                ->where('run_status', 'running')
                ->update(['cancel_requested' => true, 'updated_at' => now()]);
            $conversation = $this->findConversation($server, $userId, $id);
        }

        return new JsonResponse([
            'message' => 'Permintaan berhenti dikirim.',
            'conversation' => $this->conversationPayload($conversation),
        ]);
    }

    private function finalizeStale(object $conversation): void
    {
        if ((string) ($conversation->run_status ?? 'idle') !== 'running') {
            return;
        }

        $heartbeat = $conversation->run_heartbeat_at ?? $conversation->run_started_at ?? null;
        $heartbeatTs = is_string($heartbeat) ? strtotime($heartbeat) : false;
        if ($heartbeatTs !== false && $heartbeatTs >= now()->getTimestamp() - ConfigRepository::staleSeconds()) {
            return;
        }

        $this->finalizeRun((int) $conversation->id, (string) ($conversation->run_token ?? ''), 'Proses terhenti karena worker tidak merespons.');
    }

    private function finalizeRun(int $conversationId, string $token, string $error): void
    {
        $updated = DB::table(ConfigRepository::CONVERSATIONS_TABLE)
            ->where('id', $conversationId)
            ->where('run_status', 'running')
            ->where('run_token', $token)
            ->update([
                'run_status' => 'idle',
                'run_token' => null,
                'run_error' => mb_substr($error, 0, 400),
                'cancel_requested' => false,
                'run_heartbeat_at' => now(),
                'updated_at' => now(),
            ]);

        if ($updated > 0) {
            DB::table(ConfigRepository::MESSAGES_TABLE)->insert([
                'conversation_id' => $conversationId,
                'role' => 'assistant',
                'content' => '⚠️ '.mb_substr($error, 0, 400),
                'created_at' => now(),
            ]);
        }
    }
}

<?php

namespace AlfaAiAgent\Http\Controllers;

use AlfaAiAgent\Support\AgentRunner;
use AlfaAiAgent\Support\ConfigRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Models\Server;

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

        $runner = new AgentRunner($server, $userId);
        $outcome = $runner->run($config, $conversation, $prompt);

        return new JsonResponse([
            'conversation' => $this->conversationPayload($this->findConversation($server, $userId, $id)),
            'messages' => $this->messagesFor((int) $conversation->id),
            'error' => $outcome['error'],
        ]);
    }
}

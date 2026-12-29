<?php

namespace AlfaAiAgent\Http\Controllers;

use AlfaAiAgent\Support\ConfigRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Models\Server;

abstract class AgentController
{
    protected function guard(Request $request, Server $server): int
    {
        $user = $request->user();

        if ($user === null || (int) $server->owner_id !== (int) $user->id) {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                new JsonResponse(['message' => 'Hanya pemilik server yang dapat mengakses AI Agent.'], 403)
            );
        }

        ConfigRepository::purgeIfOwnerMismatch($server);

        return (int) $user->id;
    }

    protected function findConversation(Server $server, int $userId, int $id): object
    {
        $row = DB::table(ConfigRepository::CONVERSATIONS_TABLE)
            ->where('id', $id)
            ->where('server_id', $server->id)
            ->where('user_id', $userId)
            ->first();

        if ($row === null) {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                new JsonResponse(['message' => 'Percakapan tidak ditemukan.'], 404)
            );
        }

        return $row;
    }

    protected function conversationPayload(object $row): array
    {
        $last = DB::table(ConfigRepository::MESSAGES_TABLE)
            ->where('conversation_id', $row->id)
            ->orderByDesc('id')
            ->first();

        $runStatus = (string) ($row->run_status ?? 'idle');
        $heartbeat = $row->run_heartbeat_at ?? $row->run_started_at ?? null;
        $heartbeatTs = is_string($heartbeat) ? strtotime($heartbeat) : false;
        $isRunning = $runStatus === 'running'
            && $heartbeatTs !== false
            && $heartbeatTs >= now()->getTimestamp() - ConfigRepository::staleSeconds();

        return [
            'id' => (int) $row->id,
            'title' => (string) $row->title,
            'created_at' => $row->created_at,
            'updated_at' => $row->updated_at,
            'last_message' => $last?->content !== null ? self::previewText((string) $last->content) : null,
            'run_status' => $isRunning ? 'running' : 'idle',
            'is_running' => $isRunning,
            'run_started_at' => $row->run_started_at ?? null,
            'run_error' => $row->run_error ?? null,
            'cancel_requested' => (bool) ($row->cancel_requested ?? false),
        ];
    }

    protected function messagePayload(object $row): array
    {
        $toolCalls = is_string($row->tool_calls) ? json_decode($row->tool_calls, true) : null;

        return [
            'id' => (int) $row->id,
            'role' => (string) $row->role,
            'content' => $row->content,
            'tool_calls' => is_array($toolCalls) ? $toolCalls : [],
            'tool_call_id' => $row->tool_call_id,
            'name' => $row->name,
            'created_at' => $row->created_at,
        ];
    }

    protected function messagesFor(int $conversationId, int $afterId = 0): array
    {
        return DB::table(ConfigRepository::MESSAGES_TABLE)
            ->where('conversation_id', $conversationId)
            ->when($afterId > 0, fn ($query) => $query->where('id', '>', $afterId))
            ->orderBy('id')
            ->get()
            ->map(fn (object $row): array => $this->messagePayload($row))
            ->values()
            ->all();
    }

    private static function previewText(string $text): string
    {
        $text = preg_replace('/```[\s\S]*?```/', ' [kode] ', $text) ?? $text;
        $text = preg_replace('/\[([^\]]+)\]\((https?:\/\/[^)\s]+)\)/', '$1', $text) ?? $text;
        $text = preg_replace('/[#*_`>~]+/', '', $text) ?? $text;
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? $text);

        return mb_substr($text, 0, 120);
    }
}

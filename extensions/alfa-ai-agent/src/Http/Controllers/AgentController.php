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

        return [
            'id' => (int) $row->id,
            'title' => (string) $row->title,
            'created_at' => $row->created_at,
            'updated_at' => $row->updated_at,
            'last_message' => $last?->content !== null ? mb_substr((string) $last->content, 0, 120) : null,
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

    protected function messagesFor(int $conversationId): array
    {
        return DB::table(ConfigRepository::MESSAGES_TABLE)
            ->where('conversation_id', $conversationId)
            ->orderBy('id')
            ->get()
            ->map(fn (object $row): array => $this->messagePayload($row))
            ->values()
            ->all();
    }
}

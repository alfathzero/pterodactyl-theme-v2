<?php

namespace AlfaChat\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Pterodactyl\Facades\Extensions;
use Pterodactyl\Models\User;

class ChatController
{
    private const REACTIONS = ['👍', '❤️', '😂', '😮', '😢', '🔥'];

    private function avatarUrl(?string $avatar): ?string
    {
        if ($avatar === null || $avatar === '') {
            return null;
        }

        if (str_starts_with($avatar, 'http://') || str_starts_with($avatar, 'https://') || str_starts_with($avatar, '/')) {
            return $avatar;
        }

        return User::make(['avatar' => $avatar])->avatar_url ?? ('/extension-files/user-avatars/' . ltrim($avatar, '/'));
    }

    private function settingInt(string $key, int $default, int $min, int $max): int
    {
        $value = Extensions::settings('alfa-chat')->get($key);

        return min($max, max($min, is_numeric($value) ? (int) $value : $default));
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        // Dashboard badges must not register people as present in the room.
        if ($request->has('since')) {
            $since = $request->integer('since', -1);
            $others = DB::table('alfa_chat_messages')->where('user_id', '!=', $user->id);
            return new JsonResponse([
                'latest' => (int) (clone $others)->max('id'),
                'unread' => $since < 0 ? 0 : $others->where('id', '>', $since)->count(),
            ]);
        }
        $this->touchPresence($user->id);

        $rows = DB::table('alfa_chat_messages as m')
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->orderByDesc('m.id')
            ->limit($this->settingInt('message_limit', 100, 20, 500))
            ->get([
                'm.id', 'm.user_id', 'm.body', 'm.created_at', 'm.updated_at',
                'u.username', 'u.root_admin', 'u.avatar',
            ]);

        $messages = $rows->reverse()->values();
        $ids = $messages->pluck('id');

        $reactions = DB::table('alfa_chat_reactions')
            ->whereIn('message_id', $ids)
            ->get(['message_id', 'user_id', 'emoji']);

        $grouped = [];
        foreach ($reactions as $reaction) {
            $grouped[$reaction->message_id][$reaction->emoji][] = (int) $reaction->user_id;
        }

        $payload = $messages->map(fn ($row) => [
            'id' => (int) $row->id,
            'user_id' => (int) $row->user_id,
            'username' => $row->username,
            'root_admin' => (bool) $row->root_admin,
            'avatar' => $this->avatarUrl($row->avatar),
            'body' => $row->body,
            'created_at' => $row->created_at,
            'reactions' => collect($grouped[$row->id] ?? [])->map(fn ($users, $emoji) => [
                'emoji' => $emoji,
                'count' => count($users),
                'mine' => in_array((int) $user->id, $users, true),
            ])->values(),
        ]);

        $online = DB::table('alfa_chat_presence')
            ->where('last_seen', '>=', now()->subSeconds(35))
            ->count();

        $mute = DB::table('alfa_chat_mutes')->where('user_id', $user->id)->first();
        $mutedUntil = $mute && $mute->muted_until && Carbon::parse($mute->muted_until)->isFuture()
            ? Carbon::parse($mute->muted_until)->toIso8601String()
            : null;

        return new JsonResponse([
            'messages' => $payload,
            'reactions' => self::REACTIONS,
            'online' => $online,
            'me' => [
                'id' => (int) $user->id,
                'username' => $user->username,
                'root_admin' => (bool) $user->root_admin,
                'avatar' => $user->avatar_url ?? $this->avatarUrl($user->avatar),
                'muted_until' => $mutedUntil,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'body' => ['required', 'string', 'min:1', 'max:' . $this->settingInt('max_message_length', 2000, 100, 10000)],
        ]);

        $mute = DB::table('alfa_chat_mutes')->where('user_id', $user->id)->first();
        if ($mute && $mute->muted_until && Carbon::parse($mute->muted_until)->isFuture()) {
            return new JsonResponse([
                'message' => 'Kamu lagi di-mute sampai ' . Carbon::parse($mute->muted_until)->toDateTimeString(),
            ], 403);
        }

        $key = 'alfa-chat:send:' . $user->id;
        if (RateLimiter::tooManyAttempts($key, 40)) {
            return new JsonResponse(['message' => 'Terlalu cepat, coba lagi sebentar.'], 429);
        }
        RateLimiter::hit($key, 60);

        $body = trim($data['body']);
        if ($body === '') {
            return new JsonResponse(['message' => 'Pesan kosong.'], 422);
        }

        $id = DB::table('alfa_chat_messages')->insertGetId([
            'user_id' => $user->id,
            'body' => $body,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->touchPresence($user->id);

        return new JsonResponse(['id' => $id], 201);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $message = DB::table('alfa_chat_messages')->where('id', $id)->first();
        if (! $message) {
            return new JsonResponse(['message' => 'Pesan tidak ditemukan.'], 404);
        }
        if (! $user->root_admin && (int) $message->user_id !== (int) $user->id) {
            return new JsonResponse(['message' => 'Tidak boleh menghapus pesan orang lain.'], 403);
        }

        DB::table('alfa_chat_reactions')->where('message_id', $id)->delete();
        DB::table('alfa_chat_messages')->where('id', $id)->delete();

        return new JsonResponse(['ok' => true]);
    }

    public function react(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'emoji' => ['required', 'string', 'in:' . implode(',', self::REACTIONS)],
        ]);

        if (! DB::table('alfa_chat_messages')->where('id', $id)->exists()) {
            return new JsonResponse(['message' => 'Pesan tidak ditemukan.'], 404);
        }

        $existing = DB::table('alfa_chat_reactions')
            ->where('message_id', $id)
            ->where('user_id', $user->id)
            ->where('emoji', $data['emoji'])
            ->first();

        if ($existing) {
            DB::table('alfa_chat_reactions')->where('id', $existing->id)->delete();
        } else {
            DB::table('alfa_chat_reactions')->insert([
                'message_id' => $id,
                'user_id' => $user->id,
                'emoji' => $data['emoji'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return new JsonResponse(['ok' => true]);
    }

    public function mute(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user->root_admin) {
            return new JsonResponse(['message' => 'Admin only.'], 403);
        }

        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'minutes' => ['required', 'integer', 'in:10,60,1440'],
        ]);

        if ((int) $data['user_id'] === (int) $user->id) {
            return new JsonResponse(['message' => 'Tidak bisa mute diri sendiri.'], 422);
        }

        DB::table('alfa_chat_mutes')->updateOrInsert(
            ['user_id' => $data['user_id']],
            ['muted_until' => now()->addMinutes((int) $data['minutes']), 'created_at' => now(), 'updated_at' => now()]
        );

        return new JsonResponse(['ok' => true]);
    }

    public function unmute(Request $request, int $userId): JsonResponse
    {
        if (! $request->user()->root_admin) {
            return new JsonResponse(['message' => 'Admin only.'], 403);
        }
        DB::table('alfa_chat_mutes')->where('user_id', $userId)->delete();

        return new JsonResponse(['ok' => true]);
    }

    private function touchPresence(int $userId): void
    {
        DB::table('alfa_chat_presence')->updateOrInsert(
            ['user_id' => $userId],
            ['last_seen' => now()]
        );
    }
}

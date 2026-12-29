<?php

namespace AlfaMusic\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Pterodactyl\Facades\Extensions;

class MusicController
{
    private const ALLOWED = ['mp3', 'wav', 'ogg', 'm4a', 'aac', 'flac', 'opus'];

    /** Lagu default yang diputar di halaman login kalau setting kosong. */
    public const DEFAULT_LOGIN_TRACK = 'https://files.catbox.moe/txklmt.mp3';

    private function limitInt(string $key, int $default, int $min, int $max): int
    {
        $value = Extensions::settings('alfa-music')->get($key);

        return min($max, max($min, is_numeric($value) ? (int) $value : $default));
    }

    /** @return list<string> */
    private function allowedFormats(): array
    {
        $value = Extensions::settings('alfa-music')->get('allowed_formats');
        if (! is_array($value)) {
            return self::ALLOWED;
        }

        return array_values(array_filter(self::ALLOWED, fn (string $format): bool => in_array($format, $value, true)));
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();        $tracks = DB::table('alfa_music_tracks')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->get(['id', 'title', 'filename', 'mime', 'size', 'created_at']);
        $maxTotalMb = $this->limitInt('max_total_mb', 300, 10, 10240);

        return new JsonResponse([
            'tracks' => $tracks->map(fn ($track) => [
                'id' => (int) $track->id,
                'title' => $track->title,
                'filename' => $track->filename,
                'size' => (int) $track->size,
                'created_at' => $track->created_at,
                'url' => '/extensions/alfa-music/stream/' . $track->id,
            ]),
            'quota' => [
                'max_tracks' => $this->limitInt('max_tracks', 25, 1, 500),
                'max_bytes' => $maxTotalMb * 1024 * 1024,
                'max_upload_mb' => $this->limitInt('max_upload_mb', 25, 1, 200),
                'allowed_formats' => $this->allowedFormats(),
                'used_bytes' => (int) $tracks->sum('size'),
                'used_tracks' => $tracks->count(),
            ],
        ]);
    }

    /** Endpoint publik (tanpa login) buat lagu halaman login. */
    public function loginTrack(): JsonResponse
    {
        $settings = Extensions::settings('alfa-music');

        $enabled = $settings->get('login_music_enabled', null);
        $enabled = $enabled === null ? true : (bool) $enabled;

        $title = trim((string) $settings->get('login_track_title', ''));
        $art = trim((string) $settings->get('login_track_art', ''));
        if ($art !== '' && ! preg_match('#^https?://#i', $art)) {
            $art = '';
        }

        $file = (new AdminMusicController())->index()->getData(true)['track'] ?? null;
        if (is_array($file)) {
            return new JsonResponse([
                'enabled' => (bool) $enabled,
                'url' => $file['url'],
                'title' => $title !== '' ? $title : 'Lagu Login',
                'art' => $art === '' ? null : $art,
                'source' => 'file',
            ]);
        }

        $url = trim((string) $settings->get('login_track_url', ''));
        if ($url !== '' && preg_match('#^https?://#i', $url)) {
            return new JsonResponse([
                'enabled' => (bool) $enabled,
                'url' => $url,
                'title' => $title !== '' ? $title : 'Lagu Login',
                'art' => $art === '' ? null : $art,
                'source' => 'link',
            ]);
        }

        return new JsonResponse([
            'enabled' => false,
            'url' => null,
            'title' => $title !== '' ? $title : 'Lagu Login',
            'art' => $art === '' ? null : $art,
            'source' => null,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $request->hasFile('file') || ! $request->file('file')->isValid()) {
            return new JsonResponse(['message' => 'File musik tidak valid.'], 422);
        }

        $maxTracks = $this->limitInt('max_tracks', 25, 1, 500);
        $maxTotalMb = $this->limitInt('max_total_mb', 300, 10, 10240);
        $maxUploadMb = $this->limitInt('max_upload_mb', 25, 1, 200);
        $allowed = $this->allowedFormats();

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        if ($allowed === [] || ! in_array($extension, $allowed, true)) {
            $message = $allowed === []
                ? 'Tidak ada format lagu yang diizinkan admin.'
                : 'Format tidak didukung. Pakai ' . implode(', ', $allowed) . '.';

            return new JsonResponse(['message' => $message], 422);
        }
        if ($file->getSize() > $maxUploadMb * 1024 * 1024) {
            return new JsonResponse(['message' => "Maksimal {$maxUploadMb} MB per lagu."], 422);
        }

        $usedTracks = DB::table('alfa_music_tracks')->where('user_id', $user->id)->count();
        $usedBytes = (int) DB::table('alfa_music_tracks')->where('user_id', $user->id)->sum('size');
        if ($usedTracks >= $maxTracks) {
            return new JsonResponse(['message' => "Kuota {$maxTracks} lagu per akun sudah penuh."], 422);
        }
        if ($usedBytes + $file->getSize() > $maxTotalMb * 1024 * 1024) {
            return new JsonResponse(['message' => "Kuota {$maxTotalMb} MB per akun sudah penuh."], 422);
        }

        $directory = storage_path('app/private/alfa-music/' . $user->id);
        if (! is_dir($directory)) {
            mkdir($directory, 0750, true);
        }

        $storedName = Str::uuid()->toString() . '.' . $extension;
        $file->move($directory, $storedName);
        $fullPath = $directory . DIRECTORY_SEPARATOR . $storedName;
        $title = trim(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'Tanpa judul';

        $id = DB::table('alfa_music_tracks')->insertGetId([
            'user_id' => $user->id,
            'title' => mb_substr($title, 0, 120),
            'filename' => $file->getClientOriginalName(),
            'path' => $fullPath,
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return new JsonResponse(['id' => $id], 201);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $track = DB::table('alfa_music_tracks')->where('id', $id)->where('user_id', $user->id)->first();
        if (! $track) {
            return new JsonResponse(['message' => 'Lagu tidak ditemukan.'], 404);
        }
        if (is_file($track->path)) {
            @unlink($track->path);
        }
        DB::table('alfa_music_tracks')->where('id', $id)->delete();

        return new JsonResponse(['ok' => true]);
    }

    public function stream(Request $request, int $id)
    {
        $user = $request->user();
        $track = DB::table('alfa_music_tracks')->where('id', $id)->where('user_id', $user->id)->first();
        if (! $track || ! is_file($track->path)) {
            abort(404);
        }

        return response()->file($track->path, [
            'Content-Type' => $track->mime ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="' . addslashes($track->filename) . '"',
        ]);
    }
}

<?php

namespace AlfaMusic\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MusicController
{
    private const MAX_TRACKS = 25;
    private const MAX_BYTES = 300 * 1024 * 1024;
    private const MAX_UPLOAD_BYTES = 25 * 1024 * 1024;
    private const ALLOWED = ['mp3', 'wav', 'ogg', 'm4a', 'aac', 'flac', 'opus'];

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $tracks = DB::table('alfa_music_tracks')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->get(['id', 'title', 'filename', 'mime', 'size', 'created_at']);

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
                'max_tracks' => self::MAX_TRACKS,
                'max_bytes' => self::MAX_BYTES,
                'used_bytes' => (int) $tracks->sum('size'),
                'used_tracks' => $tracks->count(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $request->hasFile('file') || ! $request->file('file')->isValid()) {
            return new JsonResponse(['message' => 'File musik tidak valid.'], 422);
        }

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, self::ALLOWED, true)) {
            return new JsonResponse(['message' => 'Format tidak didukung. Pakai mp3, wav, ogg, m4a, aac, flac, atau opus.'], 422);
        }
        if ($file->getSize() > self::MAX_UPLOAD_BYTES) {
            return new JsonResponse(['message' => 'Maksimal 25 MB per lagu.'], 422);
        }

        $usedTracks = DB::table('alfa_music_tracks')->where('user_id', $user->id)->count();
        $usedBytes = (int) DB::table('alfa_music_tracks')->where('user_id', $user->id)->sum('size');
        if ($usedTracks >= self::MAX_TRACKS) {
            return new JsonResponse(['message' => 'Kuota 25 lagu per akun sudah penuh.'], 422);
        }
        if ($usedBytes + $file->getSize() > self::MAX_BYTES) {
            return new JsonResponse(['message' => 'Kuota 300 MB per akun sudah penuh.'], 422);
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

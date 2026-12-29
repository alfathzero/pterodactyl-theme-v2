<?php

declare(strict_types=1);

namespace AlfaMusic\Http\Controllers;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Admin upload + streaming for the login-page song. The file lives on a private
 * panel disk so it never depends on an external link.
 */
class AdminMusicController
{
    private const string DIRECTORY = 'alfa-music-login';

    private const array ALLOWED = [
        'mp3' => 'audio/mpeg',
        'wav' => 'audio/wav',
        'ogg' => 'audio/ogg',
        'm4a' => 'audio/mp4',
        'aac' => 'audio/aac',
        'flac' => 'audio/flac',
        'opus' => 'audio/ogg',
    ];

    private const int MAX_KILOBYTES = 30 * 1024;

    private ?string $cached = null;

    private bool $cachedLoaded = false;

    public function index(): JsonResponse
    {
        $file = $this->activeFile();

        return new JsonResponse([
            'track' => $file === null ? null : [
                'size' => $this->size($file),
                'mime' => $this->mimeFor($file),
                'url' => $this->streamUrl(),
            ],
            'max_mb' => (int) (self::MAX_KILOBYTES / 1024),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:' . self::MAX_KILOBYTES],
        ]);

        $upload = $request->file('file');
        $ext = $this->detectExtension($upload->get());
        if ($ext === null) {
            return new JsonResponse(['message' => 'Format tidak didukung. Gunakan mp3, wav, ogg, m4a, aac, flac, atau opus.'], 422);
        }

        $this->disk()->deleteDirectory(self::DIRECTORY);
        $this->disk()->put(self::DIRECTORY . '/' . $this->nameFor($ext), $upload->get());
        $this->clear();

        return $this->index();
    }

    public function destroy(): JsonResponse
    {
        $this->disk()->deleteDirectory(self::DIRECTORY);
        $this->clear();

        return $this->index();
    }

    public function stream(): BinaryFileResponse
    {
        $file = $this->activeFile();
        if ($file === null) {
            abort(404);
        }

        $disk = $this->disk();
        if (! $disk->exists($file)) {
            abort(404);
        }

        return response()->file($disk->path($file), [
            'Content-Type' => $this->mimeFor($file) ?? 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="login-track"',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function streamUrl(): string
    {
        return '/extensions/alfa-music/login-track/stream';
    }

    private function disk(): Filesystem
    {
        return Storage::disk(config('extensions.files_disk', 'local'));
    }

    /** Stored name if exactly one audio file is present, else null. */
    private function activeFile(): ?string
    {
        if ($this->cachedLoaded) {
            return $this->cached;
        }

        $this->cachedLoaded = true;
        $names = $this->disk()->files(self::DIRECTORY);
        $audio = array_values(array_filter(
            $names,
            fn (string $name): bool => in_array(pathinfo($name, PATHINFO_EXTENSION), array_keys(self::ALLOWED), true)
        ));

        return $this->cached = $audio === [] ? null : $audio[0];
    }

    private function clear(): void
    {
        $this->cached = null;
        $this->cachedLoaded = false;
    }

    /** Detect the real type from file content (magic bytes), ignoring client name/type. */
    private function detectExtension(string $bytes): ?string
    {
        $head = substr($bytes, 0, 16);

        if (str_starts_with($head, 'ID3') || ord($bytes[0] ?? "\0") === 0xFF) {
            return 'mp3';
        }
        if (str_starts_with($head, 'RIFF') && str_contains(substr($bytes, 8, 8), 'WAVE')) {
            return 'wav';
        }
        if (str_starts_with($head, 'OggS')) {
            return 'opus';
        }
        if (str_starts_with($head, 'fLaC')) {
            return 'flac';
        }
        if (strlen($bytes) > 8 && substr($bytes, 4, 4) === 'ftyp') {
            return 'm4a';
        }

        return null;
    }

    private function nameFor(string $ext): string
    {
        return bin2hex(random_bytes(8)) . '.' . $ext;
    }

    private function mimeFor(string $name): ?string
    {
        return self::ALLOWED[pathinfo($name, PATHINFO_EXTENSION)] ?? null;
    }

    private function size(string $name): int
    {
        return (int) $this->disk()->size($name);
    }
}

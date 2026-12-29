<?php

namespace AlfaMusic\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class LoginTrackCommand extends Command
{
    private const array ALLOWED = [
        'mp3' => 'audio/mpeg',
        'wav' => 'audio/wav',
        'ogg' => 'audio/ogg',
        'm4a' => 'audio/mp4',
        'aac' => 'audio/aac',
        'flac' => 'audio/flac',
        'opus' => 'audio/ogg',
    ];

    private const string DIRECTORY = 'alfa-music-login';

    private const int MAX_BYTES = 30 * 1024 * 1024;

    protected $signature = 'alfa-music:login-track
        {file? : Path file lagu untuk dipasang di halaman login}
        {--clear : Hapus lagu login}
        {--status : Tampilkan lagu login yang aktif}';

    protected $description = 'Pasang, ganti, atau hapus lagu halaman login dari file lokal panel.';

    public function handle(): int
    {
        $disk = Storage::disk(config('extensions.files_disk', 'local'));

        if ($this->option('clear')) {
            $disk->deleteDirectory(self::DIRECTORY);
            $this->info('Lagu login dihapus.');

            return self::SUCCESS;
        }

        $file = $this->argument('file');
        if ($file === null || $this->option('status')) {
            $files = $disk->files(self::DIRECTORY);
            if ($files === []) {
                $this->info('Belum ada lagu login yang dipasang.');
            } else {
                $name = basename($files[0]);
                $this->info('Lagu login aktif: ' . $name . ' (' . number_format($disk->size($files[0]) / 1048576, 2) . ' MB)');
            }

            return self::SUCCESS;
        }

        if (! is_file($file)) {
            $this->error('File tidak ditemukan: ' . $file);

            return self::FAILURE;
        }

        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (! isset(self::ALLOWED[$ext])) {
            $this->error('Format tidak didukung. Pakai: ' . implode(', ', array_keys(self::ALLOWED)));

            return self::FAILURE;
        }

        $size = (int) filesize($file);
        if ($size <= 0) {
            $this->error('File kosong.');

            return self::FAILURE;
        }
        if ($size > self::MAX_BYTES) {
            $this->error('Ukuran file melebihi 30 MB.');

            return self::FAILURE;
        }

        $disk->deleteDirectory(self::DIRECTORY);
        $name = bin2hex(random_bytes(8)) . '.' . $ext;
        $disk->put(self::DIRECTORY . '/' . $name, file_get_contents($file));
        $this->fixOwnership($disk);

        $this->info('Lagu login dipasang: ' . $name . ' (' . number_format($size / 1048576, 2) . ' MB)');

        return self::SUCCESS;
    }

    /** Kalau command dijalankan sebagai root, file harus tetap bisa dibaca web server (www-data). */
    private function fixOwnership($disk): void
    {
        if (! function_exists('posix_geteuid') || posix_geteuid() !== 0 || ! method_exists($disk, 'path')) {
            return;
        }

        $base = $disk->path(self::DIRECTORY);
        @chown($base, 'www-data');
        @chgrp($base, 'www-data');
        @chmod($base, 0750);

        foreach ($disk->files(self::DIRECTORY) as $file) {
            $path = $disk->path($file);
            @chown($path, 'www-data');
            @chgrp($path, 'www-data');
            @chmod($path, 0640);
        }
    }
}

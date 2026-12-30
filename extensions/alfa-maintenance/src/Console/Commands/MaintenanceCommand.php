<?php

declare(strict_types=1);

namespace AlfaMaintenance\Console\Commands;

use AlfaMaintenance\Support\Maintenance;
use Illuminate\Console\Command;
use Pterodactyl\Facades\Extensions;

class MaintenanceCommand extends Command
{
    protected $signature = 'alfa-maintenance:mode
        {action? : on | off | status}
        {--title= : Judul halaman maintenance}
        {--message= : Pesan maintenance}
        {--badge= : Label badge}
        {--brand= : Nama brand di halaman maintenance}
        {--progress= : Progres 0-100 (kosongkan dengan "none" untuk menyembunyikan)}
        {--eta= : Estimasi selesai}
        {--admin-ids= : Daftar ID admin bypass, pisahkan koma}
        {--allow-ips= : Daftar IP whitelist, pisahkan koma}';

    protected $description = 'Kontrol maintenance mode panel (on/off/status dan ubah info).';

    public function handle(): int
    {
        $action = $this->argument('action');
        $action = is_string($action) ? strtolower(trim($action)) : '';

        if ($action !== '' && ! in_array($action, ['on', 'off', 'status'], true)) {
            $this->error('Aksi tidak dikenal. Pakai: on, off, atau status.');

            return self::FAILURE;
        }

        $changes = [];

        foreach ([
            'title' => 'title',
            'message' => 'message',
            'badge' => 'badge',
            'brand' => 'brand',
            'eta' => 'eta',
            'admin-ids' => 'admin_ids',
            'allow-ips' => 'allow_ips',
        ] as $option => $key) {
            if ($this->option($option) === null) {
                continue;
            }
            $value = trim((string) $this->option($option));
            if ($key === 'admin_ids') {
                $value = implode(', ', Maintenance::parseAdminIds($value));
            } elseif ($key === 'allow_ips') {
                $value = implode("\n", Maintenance::parseIps($value));
            }
            $changes[$key] = $value;
        }

        if ($this->option('progress') !== null) {
            $progress = trim((string) $this->option('progress'));
            if ($progress === '' || strtolower($progress) === 'none') {
                $changes['progress'] = null;
            } elseif (! is_numeric($progress) || (int) $progress < 0 || (int) $progress > 100) {
                $this->error('Progres harus angka 0-100 atau "none".');

                return self::FAILURE;
            } else {
                $changes['progress'] = (int) $progress;
            }
        }

        if ($action === 'on') {
            $changes['enabled'] = true;
        } elseif ($action === 'off') {
            $changes['enabled'] = false;
        }

        if ($changes !== []) {
            Extensions::settings(Maintenance::EXTENSION)->setMany($changes);
            Maintenance::flush();
            $this->info('Pengaturan maintenance diperbarui.');
        }

        $data = Maintenance::read();

        if (($action === 'status' || $changes === []) && ! ($action === 'on' || $action === 'off')) {
            $this->line('Status : ' . ($data['enabled'] ? 'AKTIF' : 'NONAKTIF'));
            $this->line('Judul  : ' . $data['title']);
            $this->line('Badge  : ' . ($data['badge'] !== '' ? $data['badge'] : '-'));
            $this->line('Brand  : ' . ($data['brand'] !== '' ? $data['brand'] : config('app.name')));
            $this->line('Progres: ' . ($data['progress'] === null ? '-' : $data['progress'] . '%'));
            $this->line('ETA    : ' . ($data['eta'] !== '' ? $data['eta'] : '-'));
            $this->line('Admin  : ' . implode(', ', Maintenance::bypassAdminIds()));
            $ips = Maintenance::parseIps((string) $data['allow_ips']);
            $this->line('IP     : ' . ($ips === [] ? '-' : implode(', ', $ips)));
        } else {
            $this->line('Status sekarang: ' . ($data['enabled'] ? 'AKTIF' : 'NONAKTIF'));
        }

        return self::SUCCESS;
    }
}

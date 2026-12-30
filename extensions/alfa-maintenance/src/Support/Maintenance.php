<?php

declare(strict_types=1);

namespace AlfaMaintenance\Support;

use AlfaAdminGuard\Support\MainAdmin;
use Illuminate\Contracts\Auth\Authenticatable;
use Pterodactyl\Facades\Extensions;
use Throwable;

final class Maintenance
{
    public const string EXTENSION = 'alfa-maintenance';

    /** @var array<string, mixed>|null */
    private static ?array $cache = null;

    /** @return array<string, mixed> */
    public static function defaults(): array
    {
        return [
            'enabled' => false,
            'title' => 'Maintenance',
            'message' => 'Website sedang dalam pemeliharaan, kembali lagi nanti.',
            'badge' => 'PEMELIHARAAN',
            'brand' => '',
            'progress' => 60,
            'eta' => '',
            'admin_ids' => '',
            'allow_ips' => '',
        ];
    }

    public static function flush(): void
    {
        self::$cache = null;
    }

    /** @return array<string, mixed> */
    public static function read(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $defaults = self::defaults();
        $stored = [];

        try {
            $all = Extensions::settings(self::EXTENSION)->all();
            if (is_array($all)) {
                $stored = array_intersect_key($all, $defaults);
            }
        } catch (Throwable) {
            $stored = [];
        }

        $data = array_merge($defaults, $stored);

        $data['enabled'] = (bool) $data['enabled'];
        $data['title'] = self::cleanText($data['title'], $defaults['title'], 120);
        $data['message'] = self::cleanText($data['message'], $defaults['message'], 1000);
        $data['badge'] = self::cleanText($data['badge'], '', 60);
        $data['brand'] = self::cleanText($data['brand'], '', 120);
        $data['eta'] = self::cleanText($data['eta'], '', 120);
        $data['admin_ids'] = is_string($data['admin_ids']) ? $data['admin_ids'] : '';
        $data['allow_ips'] = is_string($data['allow_ips']) ? $data['allow_ips'] : '';
        $data['progress'] = self::normalizeProgress($data['progress']);

        return self::$cache = $data;
    }

    public static function enabled(): bool
    {
        return (bool) self::read()['enabled'];
    }

    /** @return array<string, mixed> */
    public static function viewData(): array
    {
        $data = self::read();
        $brand = (string) $data['brand'];
        if ($brand === '') {
            $brand = (string) config('app.name', 'Pterodactyl');
        }

        return [
            'title' => (string) $data['title'],
            'message' => (string) $data['message'],
            'badge' => (string) $data['badge'],
            'brand' => $brand,
            'progress' => $data['progress'],
            'eta' => (string) $data['eta'],
        ];
    }

    /** @return array<string, mixed> */
    public static function statePayload(): array
    {
        $data = self::read();

        return [
            'enabled' => (bool) $data['enabled'],
            'title' => (string) $data['title'],
            'message' => (string) $data['message'],
            'badge' => (string) $data['badge'],
            'brand' => (string) $data['brand'],
            'progress' => $data['progress'],
            'eta' => (string) $data['eta'],
            'admin_ids' => (string) $data['admin_ids'],
            'allow_ips' => (string) $data['allow_ips'],
            'bypass_admin_ids' => self::bypassAdminIds(),
            'preview_url' => '/extensions/alfa-maintenance/maintenance',
            'public_url' => '/maintenance',
        ];
    }

    public static function mainAdminId(): int
    {
        try {
            if (class_exists(MainAdmin::class)) {
                $id = MainAdmin::id();
                if ($id > 0) {
                    return $id;
                }
            }
        } catch (Throwable) {
        }

        $id = (int) config('pterodactyl.panel_main_admin_id', 0);
        if ($id <= 0) {
            $id = (int) config('pterodactyl.main_admin_id', 0);
        }
        if ($id <= 0) {
            $id = (int) env('PANEL_MAIN_ADMIN_ID', 0);
        }

        return $id;
    }

    /** @return list<int> */
    public static function parseAdminIds(string $raw): array
    {
        $parts = preg_split('/[\s,;]+/', $raw) ?: [];
        $ids = [];
        foreach ($parts as $part) {
            $part = trim((string) $part);
            if ($part !== '' && ctype_digit($part)) {
                $ids[] = (int) $part;
            }
        }

        return array_values(array_unique($ids));
    }

    /** @return list<string> */
    public static function parseIps(string $raw): array
    {
        $parts = preg_split('/[\s,;]+/', $raw) ?: [];
        $ips = [];
        foreach ($parts as $part) {
            $part = trim((string) $part);
            if ($part !== '') {
                $ips[] = $part;
            }
        }

        return array_values(array_unique($ips));
    }

    /** @return list<int> */
    public static function bypassAdminIds(): array
    {
        $ids = self::parseAdminIds((string) self::read()['admin_ids']);
        $main = self::mainAdminId();
        if ($main > 0) {
            $ids[] = $main;
        }

        return array_values(array_unique(array_filter($ids, fn (int $id): bool => $id > 0)));
    }

    public static function isBypassAdmin(?Authenticatable $user): bool
    {
        if ($user === null) {
            return false;
        }

        if (! (bool) ($user->root_admin ?? false)) {
            return false;
        }

        return in_array((int) $user->getAuthIdentifier(), self::bypassAdminIds(), true);
    }

    public static function allowsIp(string $ip): bool
    {
        $allowed = self::parseIps((string) self::read()['allow_ips']);
        $ip = trim($ip);
        if ($ip === '') {
            return false;
        }

        foreach ($allowed as $entry) {
            if ($entry === $ip) {
                return true;
            }
            if (str_contains($entry, '*') && fnmatch($entry, $ip)) {
                return true;
            }
            if (str_contains($entry, '/') && self::ipInCidr($ip, $entry)) {
                return true;
            }
        }

        return false;
    }

    public static function isExemptPath(string $path): bool
    {
        $path = trim($path, '/');

        foreach ([
            'up',
            'maintenance',
            'extensions/alfa-maintenance',
            'extensions/alfa-music/login-track',
            'assets/extensions/alfa-maintenance',
        ] as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return true;
            }
        }

        return false;
    }

    public static function isAdminSurface(string $path): bool
    {
        $path = trim($path, '/');

        foreach ([
            'panel/maintenance',
            'api/admin/extensions/alfa-maintenance',
        ] as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return true;
            }
        }

        return false;
    }

    private static function cleanText(mixed $value, string $fallback, int $max): string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return $fallback;
        }

        $text = trim((string) $value);
        if ($text === '' && $fallback !== '') {
            return $fallback;
        }

        return mb_substr($text, 0, $max);
    }

    private static function normalizeProgress(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (! is_numeric($value)) {
            return null;
        }

        return max(0, min(100, (int) $value));
    }

    private static function ipInCidr(string $ip, string $cidr): bool
    {
        [$subnet, $bits] = array_pad(explode('/', $cidr, 2), 2, null);
        if ($subnet === null || $bits === null || ! is_numeric($bits)) {
            return false;
        }

        $ipBin = @inet_pton($ip);
        $subnetBin = @inet_pton((string) $subnet);
        if ($ipBin === false || $subnetBin === false || strlen($ipBin) !== strlen($subnetBin)) {
            return false;
        }

        $bits = (int) $bits;
        $maxBits = strlen($ipBin) * 8;
        if ($bits < 0 || $bits > $maxBits) {
            return false;
        }

        $bytes = intdiv($bits, 8);
        $rem = $bits % 8;

        if ($bytes > 0 && substr($ipBin, 0, $bytes) !== substr($subnetBin, 0, $bytes)) {
            return false;
        }
        if ($rem === 0) {
            return true;
        }

        $mask = (0xFF << (8 - $rem)) & 0xFF;

        return (ord($ipBin[$bytes]) & $mask) === (ord($subnetBin[$bytes]) & $mask);
    }
}

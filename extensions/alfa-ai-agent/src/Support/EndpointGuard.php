<?php

namespace AlfaAiAgent\Support;

use InvalidArgumentException;

final class EndpointGuard
{
    /**
     * Normalisasi endpoint ke URL chat completions lengkap.
     */
    public static function chatCompletionsUrl(string $endpoint, bool $resolve = true): string
    {
        $endpoint = trim($endpoint);
        if ($endpoint === '') {
            throw new InvalidArgumentException('Endpoint wajib diisi.');
        }

        $parts = parse_url($endpoint);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            throw new InvalidArgumentException('Format endpoint tidak valid. Gunakan URL http(s) lengkap.');
        }

        $scheme = strtolower((string) $parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException('Endpoint harus memakai http atau https.');
        }

        $url = $endpoint;

        $path = (string) ($parts['path'] ?? '');
        if (! preg_match('#/chat/completions/?$#i', $path)) {
            $base = rtrim($scheme.'://'.$parts['host']
                .(isset($parts['port']) ? ':'.$parts['port'] : '')
                .rtrim($path, '/'), '/');
            $url = $base.'/chat/completions';
            if (isset($parts['query']) && $parts['query'] !== '') {
                $url .= '?'.$parts['query'];
            }
        }

        self::assertAllowed($url, $resolve);

        return $url;
    }

    /**
     * URL daftar model OpenAI-compatible (/models) dari endpoint yang diisi user.
     * Menerima base URL (https://host/v1), URL chat completions penuh, atau URL /models.
     */
    public static function modelsUrl(string $endpoint, bool $resolve = true): string
    {
        $endpoint = trim($endpoint);
        if ($endpoint === '') {
            throw new InvalidArgumentException('Endpoint wajib diisi.');
        }

        $parts = parse_url($endpoint);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            throw new InvalidArgumentException('Format endpoint tidak valid. Gunakan URL http(s) lengkap.');
        }

        $scheme = strtolower((string) $parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException('Endpoint harus memakai http atau https.');
        }

        $path = rtrim((string) ($parts['path'] ?? ''), '/');
        $path = (string) preg_replace('#/chat/completions$#i', '', $path);
        $path = (string) preg_replace('#/models$#i', '', $path);
        $path = rtrim($path, '/');

        $url = $scheme.'://'.$parts['host']
            .(isset($parts['port']) ? ':'.$parts['port'] : '')
            .$path.'/models';
        if (isset($parts['query']) && $parts['query'] !== '') {
            $url .= '?'.$parts['query'];
        }

        self::assertAllowed($url, $resolve);

        return $url;
    }

    /**
     * Tolak URL internal/private/localhost agar endpoint tidak bisa dipakai SSRF ke jaringan panel.
     */
    public static function assertAllowed(string $url, bool $resolve = true): void
    {
        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            throw new InvalidArgumentException('Format endpoint tidak valid.');
        }

        $scheme = strtolower((string) $parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException('Endpoint harus memakai http atau https.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new InvalidArgumentException('Endpoint tidak boleh berisi username/password.');
        }

        $host = strtolower(trim((string) $parts['host'], '[]'));
        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            throw new InvalidArgumentException('Endpoint tidak boleh mengarah ke host lokal/internal.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            if (self::isForbiddenIp($host)) {
                throw new InvalidArgumentException('Endpoint tidak boleh mengarah ke alamat IP privat/reserved.');
            }

            return;
        }

        if (! $resolve) {
            return;
        }

        $ips = [];
        $v4 = @gethostbynamel($host);
        if (is_array($v4)) {
            $ips = array_merge($ips, $v4);
        }
        $v6 = @dns_get_record($host, DNS_AAAA);
        if (is_array($v6)) {
            foreach ($v6 as $record) {
                if (isset($record['ipv6']) && is_string($record['ipv6'])) {
                    $ips[] = $record['ipv6'];
                }
            }
        }

        $ips = array_values(array_unique($ips));
        if ($ips === []) {
            throw new InvalidArgumentException('Host endpoint tidak dapat di-resolve.');
        }

        foreach ($ips as $ip) {
            if (self::isForbiddenIp($ip)) {
                throw new InvalidArgumentException('Endpoint tidak boleh mengarah ke alamat IP privat/reserved.');
            }
        }
    }

    public static function isForbiddenIp(string $ip): bool
    {
        $ip = trim($ip, '[]');
        $binary = @inet_pton($ip);
        if ($binary === false) {
            return true;
        }

        if (strlen($binary) === 4) {
            return ! self::isPublicIpv4($binary);
        }

        if (strlen($binary) === 16) {
            // IPv4-mapped IPv6 (::ffff:a.b.c.d)
            if (substr($binary, 0, 10) === str_repeat("\0", 10)."\xff\xff") {
                return ! self::isPublicIpv4(substr($binary, 12, 4));
            }

            $first = ord($binary[0]);
            $second = ord($binary[1]);

            // :: dan ::1
            if (substr($binary, 0, 15) === str_repeat("\0", 15) && ord($binary[15]) <= 1) {
                return true;
            }

            // fc00::/7 (ULA), fe80::/10 (link-local), ff00::/8 (multicast)
            if ($first === 0xfc || $first === 0xfd || $first === 0xfe || $first === 0xff) {
                return true;
            }

            // 2001:db8::/32 (documentation)
            if ($first === 0x20 && $second === 0x01 && substr($binary, 0, 4) === "\x20\x01\x0d\xb8") {
                return true;
            }

            return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
        }

        return true;
    }

    private static function isPublicIpv4(string $binary): bool
    {
        $ip = inet_ntop($binary);
        if ($ip === false) {
            return false;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }

        $long = ip2long($ip);
        if ($long === false) {
            return false;
        }
        $long = $long & 0xFFFFFFFF;

        $blocked = [
            [0x00000000, 0xFF000000], // 0.0.0.0/8
            [0x0A000000, 0xFF000000], // 10.0.0.0/8
            [0x64400000, 0xFFC00000], // 100.64.0.0/10 (CGNAT)
            [0x7F000000, 0xFF000000], // 127.0.0.0/8
            [0xA9FE0000, 0xFFFF0000], // 169.254.0.0/16
            [0xAC100000, 0xFFF00000], // 172.16.0.0/12
            [0xC0A80000, 0xFFFF0000], // 192.168.0.0/16
            [0xC6120000, 0xFFFE0000], // 198.18.0.0/15
            [0xE0000000, 0xE0000000], // 224.0.0.0/4 multicast
            [0xF0000000, 0xF0000000], // 240.0.0.0/4 reserved
        ];

        foreach ($blocked as [$network, $mask]) {
            if (($long & $mask) === $network) {
                return false;
            }
        }

        return true;
    }
}

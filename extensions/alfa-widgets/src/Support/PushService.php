<?php
namespace AlfaWidgets\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\VAPID;
use Minishlink\WebPush\WebPush;
use Throwable;

class PushService
{
    public const TABLE = 'alfa_push_subscriptions';

    public static function vapidPath(): string
    {
        return storage_path('app/alfa-push-vapid.json');
    }

    /** @return array{publicKey:string,privateKey:string,subject:string} */
    public static function vapid(): array
    {
        $path = self::vapidPath();
        $data = null;
        if (is_file($path)) {
            try {
                $data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            } catch (Throwable) {
                $data = null;
            }
        }
        if (! is_array($data) || empty($data['publicKey']) || empty($data['privateKey'])) {
            $keys = VAPID::createVapidKeys();
            $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';
            $data = [
                'publicKey' => $keys['publicKey'],
                'privateKey' => $keys['privateKey'],
                'subject' => 'mailto:admin@'.$host,
            ];
            if (! is_dir(dirname($path))) {
                @mkdir(dirname($path), 0775, true);
            }
            file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n", LOCK_EX);
            @chmod($path, 0640);
        }
        if (empty($data['subject'])) {
            $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';
            $data['subject'] = 'mailto:admin@'.$host;
        }

        return [
            'publicKey' => (string) $data['publicKey'],
            'privateKey' => (string) $data['privateKey'],
            'subject' => (string) $data['subject'],
        ];
    }

    public static function publicKey(): string
    {
        return self::vapid()['publicKey'];
    }

    public static function subscribe(array $payload, ?int $userId, ?string $userAgent = null): void
    {
        $endpoint = trim((string) ($payload['endpoint'] ?? ''));
        $keys = is_array($payload['keys'] ?? null) ? $payload['keys'] : [];
        $p256dh = trim((string) ($keys['p256dh'] ?? ''));
        $auth = trim((string) ($keys['auth'] ?? ''));
        if ($endpoint === '' || $p256dh === '' || $auth === '') {
            throw new \InvalidArgumentException('Subscription tidak lengkap.');
        }
        $hash = hash('sha256', $endpoint);
        $now = now();
        $existing = DB::table(self::TABLE)->where('endpoint_hash', $hash)->first();
        $row = [
            'user_id' => $userId,
            'endpoint' => $endpoint,
            'p256dh' => $p256dh,
            'auth' => $auth,
            'content_encoding' => isset($payload['contentEncoding']) ? mb_substr((string) $payload['contentEncoding'], 0, 32) : null,
            'user_agent' => $userAgent ? mb_substr($userAgent, 0, 512) : null,
            'updated_at' => $now,
        ];
        if ($existing === null) {
            $row['endpoint_hash'] = $hash;
            $row['created_at'] = $now;
            DB::table(self::TABLE)->insert($row);
        } else {
            DB::table(self::TABLE)->where('id', $existing->id)->update($row);
        }
    }

    public static function unsubscribe(string $endpoint, ?int $userId = null): void
    {
        $query = DB::table(self::TABLE)->where('endpoint_hash', hash('sha256', trim($endpoint)));
        if ($userId !== null) {
            $query->where('user_id', $userId);
        }
        $query->delete();
    }

    public static function sendAnnouncement(int $id, string $message): void
    {
        if (! class_exists(WebPush::class)) {
            Log::warning('[alfa-push] library web-push tidak ditemukan.');
            return;
        }
        $subscriptions = DB::table(self::TABLE)->orderBy('id')->get();
        if ($subscriptions->isEmpty()) {
            return;
        }
        $vapid = self::vapid();
        $webPush = new WebPush(
            ['VAPID' => ['subject' => $vapid['subject'], 'publicKey' => $vapid['publicKey'], 'privateKey' => $vapid['privateKey']]],
            ['TTL' => 86400, 'urgency' => 'high'],
            new \GuzzleHttp\Client(['timeout' => 10, 'connect_timeout' => 5])
        );
        $payload = json_encode([
            'title' => 'Pengumuman',
            'body' => $message,
            'tag' => 'alfa-announcement-'.$id,
            'url' => rtrim((string) config('app.url'), '/').'/',
            'icon' => '/favicons/android-chrome-192x192.png',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        foreach ($subscriptions as $row) {
            try {
                $subscription = new Subscription(
                    $row->endpoint,
                    $row->p256dh,
                    $row->auth,
                    $row->content_encoding ?: null
                );
                $webPush->queueNotification($subscription, $payload);
            } catch (Throwable $exception) {
                Log::warning('[alfa-push] gagal antre subscription #'.$row->id.': '.$exception->getMessage());
            }
        }
        try {
            foreach ($webPush->flush() as $report) {
                if ($report->isSuccess()) {
                    continue;
                }
                if ($report->isSubscriptionExpired()) {
                    DB::table(self::TABLE)->where('endpoint_hash', hash('sha256', $report->getEndpoint()))->delete();
                } else {
                    Log::warning('[alfa-push] kirim gagal: '.$report->getReason());
                }
            }
        } catch (Throwable $exception) {
            Log::warning('[alfa-push] flush gagal: '.$exception->getMessage());
        }
    }
}

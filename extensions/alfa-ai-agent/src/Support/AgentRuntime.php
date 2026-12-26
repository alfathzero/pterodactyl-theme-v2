<?php

namespace AlfaAiAgent\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Pterodactyl\Facades\Daemon;
use Pterodactyl\Facades\Activity;
use Pterodactyl\Models\Server;
use Throwable;

final class AgentRuntime
{
    public const array TOOLS = [
        [
            'type' => 'function',
            'function' => [
                'name' => 'list_files',
                'description' => 'Daftar file dan folder pada direktori di volume server. Root default "/".',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'path' => ['type' => 'string', 'description' => 'Path direktori relatif di server, contoh "/" atau "plugins".'],
                    ],
                    'additionalProperties' => false,
                ],
            ],
        ],
        [
            'type' => 'function',
            'function' => [
                'name' => 'read_file',
                'description' => 'Baca isi file teks di volume server (maks sesuai batas ukuran).',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'path' => ['type' => 'string', 'description' => 'Path file, contoh "/server.properties" atau "src/index.js".'],
                    ],
                    'required' => ['path'],
                    'additionalProperties' => false,
                ],
            ],
        ],
        [
            'type' => 'function',
            'function' => [
                'name' => 'write_file',
                'description' => 'Buat atau overwrite penuh isi file teks di volume server. Pakai untuk ngoding/ubah kode.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'path' => ['type' => 'string', 'description' => 'Path file yang dibuat atau ditimpa.'],
                        'content' => ['type' => 'string', 'description' => 'Isi lengkap file yang akan ditulis.'],
                    ],
                    'required' => ['path', 'content'],
                    'additionalProperties' => false,
                ],
            ],
        ],
        [
            'type' => 'function',
            'function' => [
                'name' => 'server_logs',
                'description' => 'Baca baris terakhir log console server untuk analisa error.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'lines' => ['type' => 'integer', 'description' => 'Jumlah baris log (1-100), default 100.'],
                    ],
                    'additionalProperties' => false,
                ],
            ],
        ],
        [
            'type' => 'function',
            'function' => [
                'name' => 'send_command',
                'description' => 'Kirim command ke console server (bukan shell host panel).',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'command' => ['type' => 'string', 'description' => 'Command console yang akan dikirim.'],
                    ],
                    'required' => ['command'],
                    'additionalProperties' => false,
                ],
            ],
        ],
        [
            'type' => 'function',
            'function' => [
                'name' => 'server_status',
                'description' => 'Lihat state server dan utilisasi resource terakhir.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [],
                    'additionalProperties' => false,
                ],
            ],
        ],
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public static function tools(): array
    {
        $tools = self::TOOLS;
        foreach ($tools as &$tool) {
            $parameters = $tool['function']['parameters'] ?? null;
            if (is_array($parameters) && array_key_exists('properties', $parameters) && $parameters['properties'] === []) {
                $tool['function']['parameters']['properties'] = (object) [];
            }
        }
        unset($tool);

        return $tools;
    }

    public function __construct(private readonly Server $server, private readonly int $userId) {}

    /**
     * @param  list<array<string, mixed>>  $messages
     * @return array{content:string|null,tool_calls:list<array<string,mixed>>,usage:array<string,mixed>}
     */
    public function callModel(
        object $config,
        array $messages,
        bool $withTools = true,
        ?string $modelOverride = null,
        ?int $maxTokens = null
    ): array {
        $settings = ConfigRepository::settings();
        $url = EndpointGuard::chatCompletionsUrl((string) $config->endpoint);
        $apiKey = ConfigRepository::apiKey($config);
        $model = $modelOverride !== null && trim($modelOverride) !== ''
            ? $modelOverride
            : (is_string($config->model) && $config->model !== '' ? $config->model : 'gpt-4o-mini');

        $headers = ['Accept' => 'application/json'];
        if ($apiKey !== null) {
            $headers['Authorization'] = 'Bearer '.$apiKey;
        }

        $payload = [
            'model' => $model,
            'messages' => $messages,
            'temperature' => 0.3,
            'max_tokens' => $maxTokens ?? 4096,
        ];
        if ($withTools) {
            $payload['tools'] = self::tools();
            $payload['tool_choice'] = 'auto';
        }

        try {
            $response = Http::withHeaders($headers)
                ->timeout($settings['request_timeout'])
                ->connectTimeout(15)
                ->withOptions(['allow_redirects' => false])
                ->post($url, $payload)
                ->throw();
        } catch (ConnectionException|RequestException $e) {
            throw new InvalidArgumentException('Gagal menghubungi endpoint AI: '.mb_substr($e->getMessage(), 0, 240));
        }

        $data = $response->json();
        if (! is_array($data)) {
            throw new InvalidArgumentException('Response endpoint AI bukan JSON.');
        }

        $choice = $data['choices'][0]['message'] ?? null;
        if (! is_array($choice)) {
            throw new InvalidArgumentException('Response endpoint AI tidak memiliki choices[0].message.');
        }

        $toolCalls = [];
        foreach ($choice['tool_calls'] ?? [] as $call) {
            if (! is_array($call) || ! isset($call['function']['name'])) {
                continue;
            }
            $toolCalls[] = [
                'id' => is_string($call['id'] ?? null) ? $call['id'] : ('call_'.bin2hex(random_bytes(6))),
                'type' => 'function',
                'function' => [
                    'name' => (string) $call['function']['name'],
                    'arguments' => is_string($call['function']['arguments'] ?? null) ? $call['function']['arguments'] : '{}',
                ],
            ];
        }

        return [
            'content' => is_string($choice['content'] ?? null) ? $choice['content'] : null,
            'tool_calls' => $toolCalls,
            'usage' => is_array($data['usage'] ?? null) ? $data['usage'] : [],
        ];
    }

    /**
     * @return array{ok:bool,output:string}
     */
    public function runTool(string $name, string $rawArguments): array
    {
        $arguments = json_decode($rawArguments, true);
        if (! is_array($arguments)) {
            return ['ok' => false, 'output' => 'Argumen tool bukan JSON valid.'];
        }

        $settings = ConfigRepository::settings();
        $daemon = Daemon::server($this->server);

        try {
            $output = match ($name) {
                'list_files' => $this->listFiles($daemon->files(), self::cleanPath($arguments['path'] ?? '/')),
                'read_file' => $this->readFile($daemon->files(), self::cleanPath($arguments['path'] ?? ''), $settings['max_file_bytes']),
                'write_file' => $this->writeFile($daemon->files(), self::cleanPath($arguments['path'] ?? ''), (string) ($arguments['content'] ?? ''), $settings['max_file_bytes']),
                'server_logs' => $this->logs($daemon, (int) ($arguments['lines'] ?? 100)),
                'send_command' => $this->command($daemon, (string) ($arguments['command'] ?? '')),
                'server_status' => $this->status($daemon),
                default => throw new InvalidArgumentException('Tool tidak dikenal: '.$name),
            };

            ConfigRepository::audit($this->server, $this->userId, $name, 'ok', self::auditTarget($name, $arguments));

            return ['ok' => true, 'output' => $output];
        } catch (Throwable $e) {
            ConfigRepository::audit($this->server, $this->userId, $name, 'error', self::auditTarget($name, $arguments), [
                'error' => mb_substr($e->getMessage(), 0, 400),
            ]);

            return ['ok' => false, 'output' => 'Tool error: '.mb_substr($e->getMessage(), 0, 400)];
        }
    }

    private static function cleanPath(string $path): string
    {
        $path = trim(str_replace('\\', '/', $path));
        $path = '/'.ltrim($path, '/');
        $segments = [];
        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                array_pop($segments);
                continue;
            }
            $segments[] = $segment;
        }

        return '/'.implode('/', $segments);
    }

    private static function auditTarget(string $tool, array $arguments): ?string
    {
        if (in_array($tool, ['list_files', 'read_file', 'write_file'], true)) {
            return self::cleanPath((string) ($arguments['path'] ?? '/'));
        }

        return $tool === 'send_command' ? mb_substr((string) ($arguments['command'] ?? ''), 0, 240) : null;
    }

    private function formatDirectory(array $entries): string
    {
        $lines = [];
        foreach ($entries as $entry) {
            $lines[] = sprintf('%s %s (%s bytes)',
                ($entry['file'] ?? false) ? 'FILE' : 'DIR ',
                (string) ($entry['name'] ?? '?'),
                (string) ($entry['size'] ?? 0)
            );
        }

        return $lines === [] ? '(direktori kosong)' : implode("\n", array_slice($lines, 0, 200));
    }

    private function listFiles($files, string $path): string
    {
        $entries = $files->getDirectory($path);
        Activity::event('server:file.read-directory')->subject($this->server)->property('directory', $path)->log();

        return $this->formatDirectory($entries);
    }

    private function readFile($files, string $path, int $maxBytes): string
    {
        if ($path === '/') {
            throw new InvalidArgumentException('Path file wajib diisi.');
        }

        try {
            $content = $files->getContent(ltrim($path, '/'), $maxBytes);
        } catch (Throwable $e) {
            if (str_contains($e::class, 'FileSizeTooLarge')) {
                throw new InvalidArgumentException('File terlalu besar (maks '.round($maxBytes / 1024).' KB).');
            }
            throw $e;
        }

        if (strlen($content) > $maxBytes) {
            throw new InvalidArgumentException('File terlalu besar (maks '.round($maxBytes / 1024).' KB).');
        }

        Activity::event('server:file.read')->subject($this->server)->property('file', $path)->log();

        return mb_substr($content, 0, 200000);
    }

    private function writeFile($files, string $path, string $content, int $maxBytes): string
    {
        if ($path === '/') {
            throw new InvalidArgumentException('Path file wajib diisi.');
        }
        if (strlen($content) > $maxBytes) {
            throw new InvalidArgumentException('Isi file melebihi batas '.round($maxBytes / 1024).' KB.');
        }

        $files->putContent(ltrim($path, '/'), $content);
        Activity::event('server:file.write')->subject($this->server)->property('file', $path)->log();

        return 'File '.$path.' berhasil ditulis ('.strlen($content).' bytes).';
    }

    private function logs($daemon, int $lines): string
    {
        $lines = max(1, min(100, $lines));
        $rows = $daemon->logs($lines);

        return $rows === [] ? '(log kosong)' : implode("\n", $rows);
    }

    private function command($daemon, string $command): string
    {
        $command = trim($command);
        if ($command === '') {
            throw new InvalidArgumentException('Command kosong.');
        }
        if (strlen($command) > 1000) {
            throw new InvalidArgumentException('Command terlalu panjang.');
        }

        $daemon->commands($command);
        Activity::event('server:console.command')->subject($this->server)->property('command', $command)->log();

        return 'Command dikirim ke console: '.$command;
    }

    private function status($daemon): string
    {
        $details = $daemon->details();
        $utilization = $details['utilization'] ?? [];

        return json_encode([
            'state' => $details['state'] ?? 'unknown',
            'suspended' => (bool) ($details['is_suspended'] ?? false),
            'utilization' => $utilization,
        ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }
}

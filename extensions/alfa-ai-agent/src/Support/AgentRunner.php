<?php

namespace AlfaAiAgent\Support;

use Illuminate\Support\Facades\DB;
use Pterodactyl\Models\Server;
use Throwable;

final class AgentRunner
{
    private ?string $runToken = null;

    public function __construct(
        private readonly Server $server,
        private readonly int $userId
    ) {}

    /**
     * Simpan pesan user lalu jalankan loop tool calling sampai model memberi jawaban akhir.
     *
     * @return array{error:?string}
     */
    public function run(
        object $config,
        object $conversation,
        string $prompt,
        ?string $runToken = null,
        bool $insertUserMessage = true
    ): array {
        $conversationId = (int) $conversation->id;
        $this->runToken = $runToken;

        if ($insertUserMessage) {
            $now = now();
            DB::table(ConfigRepository::MESSAGES_TABLE)->insert([
                'conversation_id' => $conversationId,
                'role' => 'user',
                'content' => $prompt,
                'created_at' => $now,
            ]);

            if ((string) $conversation->title === 'Percakapan baru') {
                DB::table(ConfigRepository::CONVERSATIONS_TABLE)->where('id', $conversationId)->update([
                    'title' => mb_substr(preg_replace('/\s+/', ' ', $prompt) ?? $prompt, 0, 80),
                    'updated_at' => $now,
                ]);
            } else {
                DB::table(ConfigRepository::CONVERSATIONS_TABLE)->where('id', $conversationId)->update(['updated_at' => $now]);
            }
        }

        $runtime = new AgentRuntime($this->server, $this->userId);
        $settings = ConfigRepository::settings();
        $messages = $this->buildMessages($conversationId, $config);
        $error = null;
        $finalAnswer = null;
        $cancelled = false;

        try {
            for ($step = 0; $step < $settings['max_steps']; $step++) {
                $this->heartbeat($conversationId);

                if ($this->isCancelled($conversationId)) {
                    $cancelled = true;
                    break;
                }

                $response = $runtime->callModel($config, $messages, true);
                $toolCalls = $response['tool_calls'];
                $content = $response['content'];

                if ($toolCalls !== []) {
                    $this->storeMessage($conversationId, 'assistant', $content, $toolCalls);

                    $assistantMessage = [
                        'role' => 'assistant',
                        'content' => $content ?? '',
                        'tool_calls' => $toolCalls,
                    ];
                    $messages[] = $assistantMessage;

                    foreach ($toolCalls as $call) {
                        $this->heartbeat($conversationId);
                        $result = $runtime->runTool(
                            (string) $call['function']['name'],
                            (string) $call['function']['arguments']
                        );
                        $toolMessage = [
                            'role' => 'tool',
                            'tool_call_id' => (string) $call['id'],
                            'content' => $result['output'],
                        ];
                        $this->storeMessage(
                            $conversationId,
                            'tool',
                            $toolMessage['content'],
                            null,
                            (string) $call['id'],
                            (string) $call['function']['name']
                        );
                        $messages[] = $toolMessage;
                    }

                    continue;
                }

                $finalAnswer = $content ?? '';
                $this->storeMessage($conversationId, 'assistant', $finalAnswer !== '' ? $finalAnswer : '(tidak ada jawaban)');
                break;
            }

            if ($cancelled) {
                $this->storeMessage($conversationId, 'assistant', '⏹️ Dihentikan oleh pengguna.');
            } elseif ($finalAnswer === null) {
                $this->storeMessage(
                    $conversationId,
                    'assistant',
                    'Agen mencapai batas langkah maksimum ('.$settings['max_steps'].'). Jawaban berhenti di sini.'
                );
            }
        } catch (Throwable $e) {
            $error = $e->getMessage();
            $this->storeMessage(
                $conversationId,
                'assistant',
                '⚠️ Gagal menjalankan AI Agent: '.mb_substr($error, 0, 400)
            );
        }

        $this->heartbeat($conversationId);

        return ['error' => $error];
    }

    private function heartbeat(int $conversationId): void
    {
        $now = now();
        DB::table(ConfigRepository::CONVERSATIONS_TABLE)->where('id', $conversationId)->update([
            'updated_at' => $now,
            'run_heartbeat_at' => $now,
        ]);
    }

    private function isCancelled(int $conversationId): bool
    {
        return (bool) DB::table(ConfigRepository::CONVERSATIONS_TABLE)
            ->where('id', $conversationId)
            ->value('cancel_requested');
    }

    private function storeMessage(
        int $conversationId,
        string $role,
        ?string $content,
        ?array $toolCalls = null,
        ?string $toolCallId = null,
        ?string $name = null
    ): void {
        DB::table(ConfigRepository::MESSAGES_TABLE)->insert([
            'conversation_id' => $conversationId,
            'role' => $role,
            'content' => $content,
            'tool_calls' => $toolCalls === null ? null : json_encode($toolCalls, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'tool_call_id' => $toolCallId,
            'name' => $name,
            'created_at' => now(),
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildMessages(int $conversationId, object $config): array
    {
        $rows = DB::table(ConfigRepository::MESSAGES_TABLE)
            ->where('conversation_id', $conversationId)
            ->orderBy('id')
            ->get(['role', 'content', 'tool_calls', 'tool_call_id', 'name']);

        // Riwayat dibatasi 120 pesan terakhir agar prompt tidak membengkak.
        $rows = $rows->slice(-120)->values();

        // Buang pesan tool yatim di awal potongan riwayat.
        while ($rows->isNotEmpty() && $rows->first()->role === 'tool') {
            $rows->shift();
        }

        $messages = [['role' => 'system', 'content' => $this->systemPrompt($config)]];

        foreach ($rows as $row) {
            if ($row->role === 'assistant') {
                $toolCalls = is_string($row->tool_calls) ? json_decode($row->tool_calls, true) : null;
                if (is_array($toolCalls) && $toolCalls !== []) {
                    $messages[] = [
                        'role' => 'assistant',
                        'content' => $row->content ?? '',
                        'tool_calls' => $toolCalls,
                    ];
                } else {
                    $messages[] = [
                        'role' => 'assistant',
                        'content' => (string) ($row->content ?? ''),
                    ];
                }
                continue;
            }

            if ($row->role === 'tool') {
                $messages[] = [
                    'role' => 'tool',
                    'tool_call_id' => (string) ($row->tool_call_id ?? ''),
                    'content' => (string) ($row->content ?? ''),
                ];
                continue;
            }

            $messages[] = [
                'role' => 'user',
                'content' => (string) ($row->content ?? ''),
            ];
        }

        return $messages;
    }

    private function systemPrompt(object $config): string
    {
        $name = (string) $this->server->name;
        $identifier = (string) $this->server->uuidShort;

        $lines = [
            "Kamu adalah AI Agent di panel Pterodactyl untuk server \"{$name}\" (identifier: {$identifier}).",
            'Kamu membantu pemilik server menganalisa bug dan mengembangkan kode di dalam volume server.',
            '',
            'Tools yang tersedia:',
            '- list_files: melihat daftar file/folder di volume server.',
            '- read_file: membaca isi file teks.',
            '- write_file: membuat atau menimpa isi file (tulis isi lengkap).',
            '- server_logs: membaca baris terakhir log console server.',
            '- send_command: mengirim command ke console server (bukan shell host panel).',
            '- server_status: melihat state server dan resource.',
            '',
            'Aturan kerja:',
            '- Semua path relatif terhadap root volume server ("/"). Path di luar volume server tidak bisa diakses.',
            '- Kamu boleh membaca/menulis file dan mengirim command console tanpa minta izin.',
            '- Sebelum mengubah file, baca dulu isinya kalau memungkinkan.',
            '- Jangan membaca ulang file yang sama berulang kali bila isinya belum berubah; gunakan hasil tool sebelumnya.',
            '- Setelah mengubah kode, jelaskan file yang diubah dan langkah restart/reload jika perlu.',
            '- Jika butuh output error, ambil server_logs atau kirim command console yang sesuai.',
            '- Jawab ringkas dan jelas dalam bahasa Indonesia.',
        ];

        $custom = trim((string) ($config->custom_instruction ?? ''));
        if ($custom !== '') {
            $lines[] = '';
            $lines[] = 'Instruksi tambahan dari pemilik server:';
            $lines[] = $custom;
        }

        return implode("\n", $lines);
    }
}

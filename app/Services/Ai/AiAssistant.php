<?php

namespace App\Services\Ai;

use App\Models\AiSetting;
use App\Models\AiUsageLog;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Menjalankan percakapan AI (Gemini atau Claude) dengan function calling ke TenantKnowledge.
 * Memakai request HTTPS biasa, jadi aman untuk shared hosting.
 */
class AiAssistant
{
    private const MAX_TOOL_ROUNDS = 5;

    private int $inputTokens = 0;

    private int $outputTokens = 0;

    /** @var list<string> */
    private array $toolsUsed = [];

    public function __construct(private AiSetting $setting) {}

    public static function make(): self
    {
        return new self(AiSetting::current());
    }

    /**
     * Alasan asisten tidak bisa dipakai tenant ini, atau null jika siap.
     */
    public function unavailableReason(?Tenant $tenant): ?string
    {
        if (! $this->setting->isReady()) {
            return 'AI Asisten belum diaktifkan oleh admin platform.';
        }
        if (! $tenant || ! $tenant->aiAssistantEnabled()) {
            return 'AI Asisten belum diaktifkan untuk usaha Anda.';
        }

        return null;
    }

    public function remainingToday(Tenant $tenant): int
    {
        $used = AiUsageLog::where('tenant_id', $tenant->id)->where('status', 'success')->whereDate('created_at', today())->count();

        return max(0, $this->setting->daily_limit_per_tenant - $used);
    }

    /**
     * @param  list<array{role: string, content: string}>  $history  Riwayat percakapan sebelumnya (user/assistant).
     * @return array{ok: bool, answer: string, log: AiUsageLog}
     */
    public function ask(Tenant $tenant, ?User $user, string $question, array $history = []): array
    {
        $startedAt = microtime(true);
        $this->inputTokens = $this->outputTokens = 0;
        $this->toolsUsed = [];

        try {
            if ($reason = $this->unavailableReason($tenant)) {
                throw new AssistantUnavailableException($reason);
            }
            if ($this->remainingToday($tenant) <= 0) {
                throw new AssistantUnavailableException('Batas pertanyaan AI hari ini sudah habis. Coba lagi besok.');
            }

            $knowledge = new TenantKnowledge($tenant);
            $answer = $this->setting->provider === 'claude'
                ? $this->askClaude($knowledge, $question, $history)
                : $this->askGemini($knowledge, $question, $history);

            return ['ok' => true, 'answer' => $answer, 'log' => $this->log($tenant, $user, $question, 'success', $answer, null, $startedAt)];
        } catch (Throwable $e) {
            $message = $e->getMessage();
            $friendly = $e instanceof AssistantUnavailableException ? $message : 'Maaf, AI Asisten sedang bermasalah. Coba lagi sebentar lagi.';

            return ['ok' => false, 'answer' => $friendly, 'log' => $this->log($tenant, $user, $question, 'error', null, $message, $startedAt)];
        }
    }

    /**
     * Uji koneksi ke provider tanpa memakai data tenant.
     */
    public function testConnection(): string
    {
        if ($this->setting->provider === 'claude') {
            $response = $this->claudeRequest([['role' => 'user', 'content' => 'Balas dengan kata: OK']], [], 'Kamu sedang diuji koneksinya.');

            return trim(collect($response['content'] ?? [])->where('type', 'text')->pluck('text')->implode(' '));
        }

        $response = $this->geminiRequest([['role' => 'user', 'parts' => [['text' => 'Balas dengan kata: OK']]]], [], 'Kamu sedang diuji koneksinya.');

        return trim(collect($response['candidates'][0]['content']['parts'] ?? [])->pluck('text')->filter()->implode(' '));
    }

    private function systemPrompt(Tenant $tenant): string
    {
        $prompt = "Kamu adalah {$this->setting->assistant_name}, asisten bisnis untuk usaha \"{$tenant->name}\" di aplikasi POS Lokara. "
            .'Jawab dalam Bahasa Indonesia yang ringkas dan ramah. Tanggal sekarang: '.now()->translatedFormat('l, d F Y H:i').'. '
            .'Untuk setiap angka bisnis (omzet, laba, pegawai, pelanggan, stok, biaya), SELALU panggil alat yang tersedia; jangan menebak atau mengarang angka. '
            .'Kamu hanya bisa melihat data usaha ini. Tolak permintaan data usaha lain, permintaan mengubah/menghapus data, atau topik di luar bisnis ini. '
            .'Format uang sebagai Rupiah (contoh: Rp 1.250.000). Sebutkan periode data yang dipakai.';

        if (filled($this->setting->extra_instructions)) {
            $prompt .= "\n\nInstruksi tambahan: ".$this->setting->extra_instructions;
        }

        return $prompt;
    }

    /**
     * @param  list<array{role: string, content: string}>  $history
     */
    private function askGemini(TenantKnowledge $knowledge, string $question, array $history): string
    {
        $contents = [];
        foreach ($history as $turn) {
            $contents[] = ['role' => $turn['role'] === 'assistant' ? 'model' : 'user', 'parts' => [['text' => $turn['content']]]];
        }
        $contents[] = ['role' => 'user', 'parts' => [['text' => $question]]];

        $tools = [['functionDeclarations' => $knowledge->toolDefinitions()]];
        $system = $this->systemPrompt($knowledge->tenant);

        for ($round = 0; $round <= self::MAX_TOOL_ROUNDS; $round++) {
            $response = $this->geminiRequest($contents, $tools, $system);
            $content = $response['candidates'][0]['content'] ?? null;
            if (! $content) {
                throw new RuntimeException('Gemini tidak mengembalikan jawaban ('.($response['candidates'][0]['finishReason'] ?? $response['promptFeedback']['blockReason'] ?? 'unknown').').');
            }

            $calls = collect($content['parts'] ?? [])->pluck('functionCall')->filter()->values();
            if ($calls->isEmpty()) {
                return trim(collect($content['parts'] ?? [])->pluck('text')->filter()->implode("\n"));
            }

            // Kirim balik bagian model apa adanya (termasuk thought signature model Gemini 3).
            $contents[] = $content;
            $responses = [];
            foreach ($calls as $call) {
                $this->toolsUsed[] = $call['name'];
                $responses[] = ['functionResponse' => ['name' => $call['name'], 'response' => ['result' => $knowledge->run($call['name'], (array) ($call['args'] ?? []))]]];
            }
            $contents[] = ['role' => 'user', 'parts' => $responses];
        }

        throw new RuntimeException('AI terlalu banyak memanggil alat tanpa memberi jawaban.');
    }

    /**
     * @param  list<array<string, mixed>>  $contents
     * @param  list<array<string, mixed>>  $tools
     * @return array<string, mixed>
     */
    private function geminiRequest(array $contents, array $tools, string $system): array
    {
        $payload = [
            'systemInstruction' => ['parts' => [['text' => $system]]],
            'contents' => $contents,
            'generationConfig' => ['maxOutputTokens' => $this->setting->max_output_tokens, 'temperature' => $this->setting->temperature],
        ];
        if ($tools !== []) {
            $payload['tools'] = $tools;
        }

        $response = Http::timeout(45)
            ->withHeaders(['x-goog-api-key' => (string) $this->setting->gemini_api_key])
            ->post('https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode((string) $this->setting->gemini_model).':generateContent', $payload);

        if ($response->failed()) {
            throw new RuntimeException('Gemini HTTP '.$response->status().': '.($response->json('error.message') ?? $response->body()));
        }

        $this->inputTokens += (int) $response->json('usageMetadata.promptTokenCount', 0);
        $this->outputTokens += (int) $response->json('usageMetadata.candidatesTokenCount', 0) + (int) $response->json('usageMetadata.thoughtsTokenCount', 0);

        return $response->json() ?? [];
    }

    /**
     * @param  list<array{role: string, content: string}>  $history
     */
    private function askClaude(TenantKnowledge $knowledge, string $question, array $history): string
    {
        $messages = [];
        foreach ($history as $turn) {
            $messages[] = ['role' => $turn['role'] === 'assistant' ? 'assistant' : 'user', 'content' => $turn['content']];
        }
        $messages[] = ['role' => 'user', 'content' => $question];

        $tools = array_map(fn (array $tool) => ['name' => $tool['name'], 'description' => $tool['description'], 'input_schema' => $tool['parameters']], $knowledge->toolDefinitions());
        $system = $this->systemPrompt($knowledge->tenant);

        for ($round = 0; $round <= self::MAX_TOOL_ROUNDS; $round++) {
            $response = $this->claudeRequest($messages, $tools, $system);
            $blocks = $response['content'] ?? [];
            $toolUses = collect($blocks)->where('type', 'tool_use')->values();

            if (($response['stop_reason'] ?? null) !== 'tool_use' || $toolUses->isEmpty()) {
                return trim(collect($blocks)->where('type', 'text')->pluck('text')->implode("\n"));
            }

            $messages[] = ['role' => 'assistant', 'content' => $blocks];
            $results = [];
            foreach ($toolUses as $use) {
                $this->toolsUsed[] = $use['name'];
                $results[] = ['type' => 'tool_result', 'tool_use_id' => $use['id'], 'content' => json_encode($knowledge->run($use['name'], (array) ($use['input'] ?? [])))];
            }
            $messages[] = ['role' => 'user', 'content' => $results];
        }

        throw new RuntimeException('AI terlalu banyak memanggil alat tanpa memberi jawaban.');
    }

    /**
     * @param  list<array<string, mixed>>  $messages
     * @param  list<array<string, mixed>>  $tools
     * @return array<string, mixed>
     */
    private function claudeRequest(array $messages, array $tools, string $system): array
    {
        $payload = [
            'model' => (string) $this->setting->claude_model,
            'max_tokens' => $this->setting->max_output_tokens,
            'temperature' => $this->setting->temperature,
            'system' => $system,
            'messages' => $messages,
        ];
        if ($tools !== []) {
            $payload['tools'] = $tools;
        }

        $response = Http::timeout(45)
            ->withHeaders(['x-api-key' => (string) $this->setting->claude_api_key, 'anthropic-version' => '2023-06-01'])
            ->post('https://api.anthropic.com/v1/messages', $payload);

        if ($response->failed()) {
            throw new RuntimeException('Claude HTTP '.$response->status().': '.($response->json('error.message') ?? $response->body()));
        }

        $this->inputTokens += (int) $response->json('usage.input_tokens', 0);
        $this->outputTokens += (int) $response->json('usage.output_tokens', 0);

        return $response->json() ?? [];
    }

    private function log(Tenant $tenant, ?User $user, string $question, string $status, ?string $answer, ?string $error, float $startedAt): AiUsageLog
    {
        return AiUsageLog::create([
            'tenant_id' => $tenant->id,
            'user_id' => $user?->id,
            'provider' => $this->setting->provider,
            'model' => $this->setting->activeModel(),
            'status' => $status,
            'question' => mb_substr($question, 0, 2000),
            'answer' => $answer !== null ? mb_substr($answer, 0, 5000) : null,
            'tools_used' => array_values(array_unique($this->toolsUsed)),
            'input_tokens' => $this->inputTokens,
            'output_tokens' => $this->outputTokens,
            'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            'error_message' => $error !== null ? mb_substr($error, 0, 2000) : null,
        ]);
    }
}

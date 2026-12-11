<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiSetting extends Model
{
    public const PROVIDERS = ['gemini', 'claude'];

    /** @var array<string, list<string>> Saran model; nama model tetap bisa diisi bebas. */
    public const MODEL_SUGGESTIONS = [
        'gemini' => ['gemini-3.5-flash-lite', 'gemini-3.5-flash', 'gemini-3.5-pro'],
        'claude' => ['claude-sonnet-5-5', 'claude-haiku-5-5', 'claude-opus-5-5'],
    ];

    protected $guarded = [];

    protected $hidden = ['gemini_api_key', 'claude_api_key'];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'gemini_api_key' => 'encrypted',
            'claude_api_key' => 'encrypted',
            'max_output_tokens' => 'integer',
            'temperature' => 'float',
            'daily_limit_per_tenant' => 'integer',
        ];
    }

    /**
     * Pengaturan AI platform (satu baris).
     */
    public static function current(): self
    {
        return static::query()->first() ?? new static([
            'is_enabled' => false,
            'provider' => 'gemini',
            'max_output_tokens' => 1024,
            'temperature' => 0.3,
            'daily_limit_per_tenant' => 100,
            'assistant_name' => 'Asisten Lokara',
        ]);
    }

    public function activeApiKey(): ?string
    {
        return $this->provider === 'claude' ? $this->claude_api_key : $this->gemini_api_key;
    }

    public function activeModel(): ?string
    {
        return $this->provider === 'claude' ? $this->claude_model : $this->gemini_model;
    }

    public function isReady(): bool
    {
        return $this->is_enabled && filled($this->activeApiKey()) && filled($this->activeModel());
    }

    public static function maskKey(?string $key): string
    {
        if (blank($key)) {
            return 'Belum diisi';
        }

        return str_repeat('•', 8).substr($key, -4);
    }
}

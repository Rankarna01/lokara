<?php

namespace App\Livewire\SuperAdmin\Concerns;

use App\Models\AiSetting;
use App\Models\AiUsageLog;
use App\Models\PlatformActivityLog;
use App\Models\Tenant;
use App\Services\Ai\AiAssistant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Throwable;

trait HasAiAssistantSettings
{
    public bool $aiEnabled = false;

    public string $aiProvider = 'gemini';

    public string $aiGeminiKey = '';

    public string $aiGeminiModel = '';

    public string $aiClaudeKey = '';

    public string $aiClaudeModel = '';

    public int $aiMaxOutputTokens = 1024;

    public float $aiTemperature = 0.3;

    public int $aiDailyLimit = 100;

    public string $aiAssistantName = 'Asisten Lokara';

    public string $aiExtraInstructions = '';

    public string $aiLogStatus = 'all';

    public string $aiTenantSearch = '';

    public bool $aiSettingsLoaded = false;

    public function loadAiSettings(): void
    {
        $setting = AiSetting::current();
        $this->aiEnabled = (bool) $setting->is_enabled;
        $this->aiProvider = $setting->provider ?: 'gemini';
        $this->aiGeminiModel = (string) ($setting->gemini_model ?? AiSetting::MODEL_SUGGESTIONS['gemini'][0]);
        $this->aiClaudeModel = (string) ($setting->claude_model ?? AiSetting::MODEL_SUGGESTIONS['claude'][0]);
        $this->aiMaxOutputTokens = (int) $setting->max_output_tokens;
        $this->aiTemperature = (float) $setting->temperature;
        $this->aiDailyLimit = (int) $setting->daily_limit_per_tenant;
        $this->aiAssistantName = (string) $setting->assistant_name;
        $this->aiExtraInstructions = (string) ($setting->extra_instructions ?? '');
        $this->aiGeminiKey = '';
        $this->aiClaudeKey = '';
        $this->aiSettingsLoaded = true;
    }

    public function saveAiSettings(): void
    {
        abort_unless(Auth::user()?->isSuperAdmin(), 403);

        $this->validate([
            'aiProvider' => ['required', Rule::in(AiSetting::PROVIDERS)],
            'aiGeminiModel' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9._\-\/]*$/'],
            'aiClaudeModel' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9._\-\/]*$/'],
            'aiGeminiKey' => ['nullable', 'string', 'max:500'],
            'aiClaudeKey' => ['nullable', 'string', 'max:500'],
            'aiMaxOutputTokens' => ['required', 'integer', 'min:128', 'max:16000'],
            'aiTemperature' => ['required', 'numeric', 'min:0', 'max:1'],
            'aiDailyLimit' => ['required', 'integer', 'min:1', 'max:10000'],
            'aiAssistantName' => ['required', 'string', 'max:60'],
            'aiExtraInstructions' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'aiGeminiModel' => 'model Gemini', 'aiClaudeModel' => 'model Claude', 'aiMaxOutputTokens' => 'maks token jawaban',
            'aiTemperature' => 'temperature', 'aiDailyLimit' => 'batas harian', 'aiAssistantName' => 'nama asisten',
        ]);

        $setting = AiSetting::query()->first() ?? new AiSetting;
        $setting->fill([
            'is_enabled' => $this->aiEnabled,
            'provider' => $this->aiProvider,
            'gemini_model' => trim($this->aiGeminiModel) ?: null,
            'claude_model' => trim($this->aiClaudeModel) ?: null,
            'max_output_tokens' => $this->aiMaxOutputTokens,
            'temperature' => $this->aiTemperature,
            'daily_limit_per_tenant' => $this->aiDailyLimit,
            'assistant_name' => trim($this->aiAssistantName),
            'extra_instructions' => trim($this->aiExtraInstructions) ?: null,
        ]);
        // Key hanya diganti bila diisi, supaya key lama tidak terhapus.
        if (filled($this->aiGeminiKey)) {
            $setting->gemini_api_key = trim($this->aiGeminiKey);
        }
        if (filled($this->aiClaudeKey)) {
            $setting->claude_api_key = trim($this->aiClaudeKey);
        }
        $setting->save();

        $this->aiGeminiKey = '';
        $this->aiClaudeKey = '';

        if ($this->aiEnabled && ! $setting->isReady()) {
            $this->notify('Tersimpan, tapi AI belum siap: isi API key dan model untuk provider '.ucfirst($this->aiProvider).'.', 'error');

            return;
        }

        $this->notify('Pengaturan AI Asisten berhasil disimpan.');
    }

    public function clearAiKey(string $provider): void
    {
        abort_unless(Auth::user()?->isSuperAdmin(), 403);
        abort_unless(in_array($provider, AiSetting::PROVIDERS, true), 404);

        $setting = AiSetting::query()->first();
        if ($setting) {
            $setting->{$provider.'_api_key'} = null;
            $setting->save();
        }

        $this->notify('API key '.ucfirst($provider).' dihapus.');
    }

    public function testAiConnection(): void
    {
        abort_unless(Auth::user()?->isSuperAdmin(), 403);

        $setting = AiSetting::current();
        if (blank($setting->activeApiKey()) || blank($setting->activeModel())) {
            $this->notify('Simpan dulu API key dan model untuk provider aktif.', 'error');

            return;
        }

        try {
            $reply = (new AiAssistant($setting))->testConnection();
            $this->notify('Koneksi '.ucfirst($setting->provider).' ('.$setting->activeModel().') berhasil: "'.str($reply)->limit(40).'"');
        } catch (Throwable $e) {
            AiUsageLog::create([
                'provider' => $setting->provider, 'model' => $setting->activeModel(), 'status' => 'error',
                'question' => '[Uji koneksi super admin]', 'error_message' => mb_substr($e->getMessage(), 0, 2000),
            ]);
            $this->notify('Koneksi gagal: '.str($e->getMessage())->limit(160), 'error');
        }
    }

    public function toggleTenantAi(int $tenantId): void
    {
        abort_unless(Auth::user()?->isSuperAdmin(), 403);

        $tenant = Tenant::findOrFail($tenantId);
        $settings = $tenant->settings ?? [];
        $settings['ai_assistant_enabled'] = ! $tenant->aiAssistantEnabled();
        $tenant->settings = $settings;
        $tenant->save();

        PlatformActivityLog::create([
            'action' => 'tenant.ai_assistant',
            'icon' => 'fa-solid fa-robot',
            'icon_color' => 'orange',
            'ip_address' => request()->ip(),
            'description' => ($settings['ai_assistant_enabled'] ? 'Mengaktifkan' : 'Menonaktifkan')." AI Asisten untuk tenant {$tenant->name}",
        ]);

        $this->notify(($settings['ai_assistant_enabled'] ? 'AI Asisten diaktifkan' : 'AI Asisten dinonaktifkan')." untuk {$tenant->name}.");
    }

    /**
     * @return array<string, mixed>
     */
    public function getAiAssistantData(): array
    {
        if (! $this->aiSettingsLoaded) {
            $this->loadAiSettings();
        }

        $setting = AiSetting::current();
        $since = now()->subDays(29)->startOfDay();

        $usage = AiUsageLog::where('created_at', '>=', $since)
            ->selectRaw("COUNT(*) AS total, SUM(CASE WHEN status = 'error' THEN 1 ELSE 0 END) AS errors, COALESCE(SUM(input_tokens), 0) AS input_tokens, COALESCE(SUM(output_tokens), 0) AS output_tokens")
            ->first();

        $tenantUsage = AiUsageLog::where('created_at', '>=', $since)->whereNotNull('tenant_id')
            ->selectRaw('tenant_id, COUNT(*) AS total, COALESCE(SUM(input_tokens + output_tokens), 0) AS tokens, MAX(created_at) AS last_used')
            ->groupBy('tenant_id')->get()->keyBy('tenant_id');

        $tenants = Tenant::query()
            ->when($this->aiTenantSearch !== '', fn ($q) => $q->where('name', 'like', '%'.$this->aiTenantSearch.'%'))
            ->orderBy('name')->limit(100)->get();

        $logs = AiUsageLog::with(['tenant:id,name', 'user:id,name'])
            ->when($this->aiLogStatus !== 'all', fn ($q) => $q->where('status', $this->aiLogStatus))
            ->latest()->limit(30)->get();

        return [
            'setting' => $setting,
            'geminiKeyMask' => AiSetting::maskKey($setting->gemini_api_key),
            'claudeKeyMask' => AiSetting::maskKey($setting->claude_api_key),
            'modelSuggestions' => AiSetting::MODEL_SUGGESTIONS,
            'usage' => [
                'today' => AiUsageLog::whereDate('created_at', today())->count(),
                'total' => (int) $usage->total,
                'errors' => (int) $usage->errors,
                'input_tokens' => (int) $usage->input_tokens,
                'output_tokens' => (int) $usage->output_tokens,
            ],
            'tenants' => $tenants,
            'tenantUsage' => $tenantUsage,
            'enabledTenantCount' => Tenant::all(['id', 'settings'])->filter(fn (Tenant $t) => $t->aiAssistantEnabled())->count(),
            'logs' => $logs,
        ];
    }
}

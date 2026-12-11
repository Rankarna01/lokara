<?php

namespace App\Livewire\Tenant;

use App\Models\AiSetting;
use App\Models\Tenant;
use App\Services\Ai\AiAssistant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/**
 * Widget chat AI melayang di backoffice. Tenant selalu diambil dari user yang login, bukan dari input.
 */
class AiAssistantWidget extends Component
{
    private const ALLOWED_ROLES = ['owner', 'manager'];

    private const MAX_HISTORY = 10;

    /** @var list<array{role: string, content: string, at: string}> */
    public array $messages = [];

    public string $question = '';

    /**
     * Badge knowledge: topik yang bisa dijawab asisten, sekaligus pertanyaan cepat.
     *
     * @return list<array{label: string, icon: string, prompt: string}>
     */
    public function knowledgeBadges(): array
    {
        return [
            ['label' => 'Omzet & Laba', 'icon' => 'fa-solid fa-sack-dollar', 'prompt' => 'Berapa omzet, laba kotor, dan laba bersih hari ini?'],
            ['label' => 'Periode Pembukuan', 'icon' => 'fa-solid fa-calendar-days', 'prompt' => 'Ringkas laba rugi periode pembukuan berjalan.'],
            ['label' => 'Pegawai', 'icon' => 'fa-solid fa-user-tie', 'prompt' => 'Berapa total pegawai aktif saat ini?'],
            ['label' => 'Fee Pegawai', 'icon' => 'fa-solid fa-hand-holding-dollar', 'prompt' => 'Siapa pegawai dengan fee terbesar bulan ini?'],
            ['label' => 'Terlaris', 'icon' => 'fa-solid fa-fire', 'prompt' => '5 produk atau layanan terlaris 7 hari terakhir?'],
            ['label' => 'Biaya Operasional', 'icon' => 'fa-solid fa-receipt', 'prompt' => 'Berapa total biaya operasional bulan ini per kategori?'],
            ['label' => 'Pelanggan', 'icon' => 'fa-solid fa-users', 'prompt' => 'Berapa pelanggan baru bulan ini dan siapa yang belanja terbanyak?'],
            ['label' => 'Stok Menipis', 'icon' => 'fa-solid fa-box-open', 'prompt' => 'Produk apa saja yang stoknya menipis?'],
        ];
    }

    public function ask(?string $prompt = null): void
    {
        $tenant = $this->tenant();
        if (! $tenant) {
            return;
        }

        $question = trim($prompt ?? $this->question);
        if ($question === '') {
            return;
        }
        $question = mb_substr($question, 0, 1000);

        $limiterKey = 'ai-assistant:'.Auth::id();
        if (RateLimiter::tooManyAttempts($limiterKey, 6)) {
            $this->pushMessage('assistant', 'Terlalu cepat. Tunggu '.RateLimiter::availableIn($limiterKey).' detik lalu coba lagi.');

            return;
        }
        RateLimiter::hit($limiterKey, 60);

        $history = array_map(fn (array $m) => ['role' => $m['role'], 'content' => $m['content']], array_slice($this->messages, -self::MAX_HISTORY));

        $this->pushMessage('user', $question);
        $this->question = '';

        $result = AiAssistant::make()->ask($tenant, Auth::user(), $question, $history);
        $this->pushMessage('assistant', $result['answer'] !== '' ? $result['answer'] : 'Maaf, saya belum bisa menjawab itu.');
        $this->dispatch('ai-answered');
    }

    public function clearChat(): void
    {
        $this->messages = [];
    }

    public function render()
    {
        $tenant = $this->tenant();
        $assistant = AiAssistant::make();

        return view('livewire.tenant.ai-assistant-widget', [
            'visible' => $tenant !== null && $assistant->unavailableReason($tenant) === null,
            'remaining' => $tenant ? $assistant->remainingToday($tenant) : 0,
            'assistantName' => AiSetting::current()->assistant_name,
            'badges' => $this->knowledgeBadges(),
        ]);
    }

    private function tenant(): ?Tenant
    {
        $user = Auth::user();
        if (! $user || ! $user->tenant_id || ! in_array($user->role, self::ALLOWED_ROLES, true)) {
            return null;
        }

        return Tenant::find($user->tenant_id);
    }

    private function pushMessage(string $role, string $content): void
    {
        $this->messages[] = ['role' => $role, 'content' => $content, 'at' => now()->format('H:i')];
        $this->messages = array_slice($this->messages, -30);
    }
}

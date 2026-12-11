<?php

namespace Tests\Feature;

use App\Livewire\SuperAdmin\PlatformDashboard;
use App\Livewire\Tenant\AiAssistantWidget;
use App\Models\AiSetting;
use App\Models\AiUsageLog;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Ai\AiAssistant;
use App\Services\Ai\TenantKnowledge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class AiAssistantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_knowledge_only_reads_data_of_its_own_tenant(): void
    {
        [$ownerA, $ownerB] = $this->twoOwners();
        $this->recordOrder($ownerA, 150000);
        $this->recordOrder($ownerB, 999000);

        $summaryA = (new TenantKnowledge(Tenant::find($ownerA->tenant_id)))->run('sales_summary', ['period' => 'today', 'tenant_id' => $ownerB->tenant_id]);
        $baselineA = $summaryA['revenue'];

        $this->recordOrder($ownerB, 500000);
        $again = (new TenantKnowledge(Tenant::find($ownerA->tenant_id)))->run('sales_summary', ['period' => 'today']);

        $this->assertEquals($baselineA, $again['revenue']);
        $this->assertGreaterThanOrEqual(150000, $baselineA);
    }

    public function test_gemini_function_call_is_answered_with_tenant_data_and_logged(): void
    {
        [$owner] = $this->twoOwners();
        $this->enableAi('gemini', Tenant::find($owner->tenant_id));

        Http::fakeSequence()
            ->push(['candidates' => [['content' => ['role' => 'model', 'parts' => [['functionCall' => ['name' => 'sales_summary', 'args' => ['period' => 'today']]]]]]], 'usageMetadata' => ['promptTokenCount' => 100, 'candidatesTokenCount' => 10]])
            ->push(['candidates' => [['content' => ['role' => 'model', 'parts' => [['text' => 'Omzet hari ini Rp 150.000.']]]]], 'usageMetadata' => ['promptTokenCount' => 200, 'candidatesTokenCount' => 20]]);

        $result = AiAssistant::make()->ask(Tenant::find($owner->tenant_id), $owner, 'Omzet hari ini?');

        $this->assertTrue($result['ok']);
        $this->assertSame('Omzet hari ini Rp 150.000.', $result['answer']);
        $this->assertSame(['sales_summary'], $result['log']->tools_used);
        $this->assertSame(300, $result['log']->input_tokens);

        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'models/gemini-test:generateContent')
            && $request->hasHeader('x-goog-api-key', 'gemini-secret'));
    }

    public function test_claude_provider_error_is_logged_with_friendly_answer(): void
    {
        [$owner] = $this->twoOwners();
        $this->enableAi('claude', Tenant::find($owner->tenant_id));

        Http::fake(['api.anthropic.com/*' => Http::response(['error' => ['message' => 'invalid x-api-key']], 401)]);

        $result = AiAssistant::make()->ask(Tenant::find($owner->tenant_id), $owner, 'Laba hari ini?');

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('bermasalah', $result['answer']);
        $this->assertDatabaseHas('ai_usage_logs', ['status' => 'error', 'provider' => 'claude', 'tenant_id' => $owner->tenant_id]);
        $this->assertStringContainsString('invalid x-api-key', AiUsageLog::latest('id')->first()->error_message);
    }

    public function test_widget_hidden_when_tenant_not_enabled_and_daily_limit_enforced(): void
    {
        [$owner] = $this->twoOwners();
        $this->enableAi('gemini', null);
        Http::fake();

        Livewire::actingAs($owner, 'web')->test(AiAssistantWidget::class)->assertDontSee('Tanya omzet');

        $tenant = Tenant::find($owner->tenant_id);
        $tenant->update(['settings' => array_merge($tenant->settings ?? [], ['ai_assistant_enabled' => true])]);
        AiSetting::query()->update(['daily_limit_per_tenant' => 1]);
        AiUsageLog::create(['tenant_id' => $tenant->id, 'provider' => 'gemini', 'status' => 'success', 'question' => 'x']);

        Livewire::actingAs($owner, 'web')->test(AiAssistantWidget::class)
            ->assertSee('Tanya omzet')
            ->set('question', 'Omzet?')
            ->call('ask')
            ->assertSee('Batas pertanyaan AI hari ini sudah habis');

        Http::assertNothingSent();
    }

    public function test_super_admin_saves_settings_keeps_key_encrypted_and_toggles_tenant(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();
        $tenant = Tenant::firstOrFail();

        Livewire::actingAs($admin, 'web')->test(PlatformDashboard::class)
            ->call('setTab', 'ai-assistant')
            ->set('aiEnabled', true)
            ->set('aiProvider', 'gemini')
            ->set('aiGeminiKey', 'AIza-test-key-1234')
            ->set('aiGeminiModel', 'gemini-3-flash')
            ->call('saveAiSettings')
            ->assertHasNoErrors()
            ->assertSee('1234')
            ->assertDontSee('AIza-test-key-1234')
            ->set('aiGeminiKey', '')
            ->call('saveAiSettings')
            ->call('toggleTenantAi', $tenant->id);

        $setting = AiSetting::current();
        $this->assertSame('AIza-test-key-1234', $setting->gemini_api_key);
        $this->assertNotSame('AIza-test-key-1234', \DB::table('ai_settings')->value('gemini_api_key'));
        $this->assertTrue($setting->isReady());
        $this->assertTrue($tenant->fresh()->aiAssistantEnabled());
    }

    public function test_cashier_cannot_use_assistant(): void
    {
        [$owner] = $this->twoOwners();
        $this->enableAi('gemini', Tenant::find($owner->tenant_id));
        $cashier = User::where('tenant_id', $owner->tenant_id)->where('role', 'cashier')->first()
            ?? User::factory()->create(['tenant_id' => $owner->tenant_id, 'role' => 'cashier']);
        Http::fake();

        Livewire::actingAs($cashier, 'web')->test(AiAssistantWidget::class)
            ->assertDontSee('Tanya omzet')
            ->call('ask', 'Omzet?');

        Http::assertNothingSent();
    }

    /**
     * @return array{0: User, 1: User}
     */
    private function twoOwners(): array
    {
        $owners = User::where('role', 'owner')->whereNotNull('tenant_id')->get()->unique('tenant_id')->values();
        $this->assertGreaterThanOrEqual(2, $owners->count());

        return [$owners[0], $owners[1]];
    }

    private function enableAi(string $provider, ?Tenant $tenant): void
    {
        AiSetting::create([
            'is_enabled' => true,
            'provider' => $provider,
            'gemini_api_key' => 'gemini-secret',
            'gemini_model' => 'gemini-test',
            'claude_api_key' => 'claude-secret',
            'claude_model' => 'claude-test',
        ]);

        if ($tenant) {
            $tenant->update(['settings' => array_merge($tenant->settings ?? [], ['ai_assistant_enabled' => true])]);
        }
    }

    private function recordOrder(User $owner, int $total): void
    {
        Order::create([
            'tenant_id' => $owner->tenant_id,
            'outlet_id' => Outlet::where('tenant_id', $owner->tenant_id)->value('id'),
            'user_id' => $owner->id,
            'order_number' => 'ORD-AI-'.uniqid(),
            'order_type' => 'dine_in',
            'subtotal' => $total,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'service_amount' => 0,
            'total_amount' => $total,
            'status' => 'completed',
            'payment_status' => 'paid',
            'paid_at' => now(),
        ]);
    }
}

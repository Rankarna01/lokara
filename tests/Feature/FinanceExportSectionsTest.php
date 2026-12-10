<?php

namespace Tests\Feature;

use App\Livewire\Tenant\BackofficeDashboard;
use App\Models\Category;
use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

class FinanceExportSectionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_excel_export_contains_only_selected_sections(): void
    {
        $owner = $this->ownerWithCommissionAndExpense();

        $component = Livewire::actingAs($owner, 'web')
            ->test(BackofficeDashboard::class)
            ->set('financeDateFilter', 'all')
            ->set('financeExportSections', ['opex']);

        $html = $this->streamedContent($component->instance()->exportFinanceExcel());

        $this->assertStringContainsString('RINCIAN BEBAN OPERASIONAL TOKO (OPEX)', $html);
        $this->assertStringNotContainsString('RINCIAN LABA RUGI PRODUK MASTER', $html);
        $this->assertStringNotContainsString('RINCIAN KOMISI PEGAWAI PER LAYANAN', $html);
        $this->assertStringNotContainsString('RINGKASAN LABA RUGI EKSEKUTIF', $html);
    }

    public function test_excel_export_includes_commission_section_when_selected(): void
    {
        $owner = $this->ownerWithCommissionAndExpense();

        $component = Livewire::actingAs($owner, 'web')
            ->test(BackofficeDashboard::class)
            ->set('financeDateFilter', 'all')
            ->set('financeExportSections', ['commission']);

        $html = $this->streamedContent($component->instance()->exportFinanceExcel());

        $this->assertStringContainsString('RINCIAN KOMISI PEGAWAI PER LAYANAN', $html);
        $this->assertStringNotContainsString('RINCIAN BEBAN OPERASIONAL TOKO (OPEX)', $html);
    }

    public function test_pdf_export_renders_only_selected_sections(): void
    {
        Cache::spy();
        $owner = $this->ownerWithCommissionAndExpense();

        $component = Livewire::actingAs($owner, 'web')
            ->test(BackofficeDashboard::class)
            ->set('financeDateFilter', 'all')
            ->set('financeExportSections', ['commission']);

        $component->instance()->exportFinancePdf();

        Cache::shouldHaveReceived('put')->withArgs(function (string $key, array $payload): bool {
            return str_starts_with($key, 'tenant-finance-pdf:')
                && str_contains($payload['html'], 'Rincian Komisi Pegawai per Layanan')
                && ! str_contains($payload['html'], 'Daftar Pengeluaran &amp; Beban Operasional (OPEX)');
        })->once();
    }

    public function test_opening_modal_resets_sections_to_all(): void
    {
        $owner = $this->ownerWithCommissionAndExpense();

        Livewire::actingAs($owner, 'web')
            ->test(BackofficeDashboard::class)
            ->call('openFinanceExportModal', 'pdf')
            ->assertSet('showFinanceExportModal', true)
            ->assertSet('financeExportFormat', 'pdf')
            ->assertSet('financeExportSections', ['summary', 'products', 'services', 'commission', 'opex'])
            ->set('financeExportSections', [])
            ->call('confirmFinanceExport')
            ->assertSet('showFinanceExportModal', true)
            ->call('closeFinanceExportModal')
            ->assertSet('showFinanceExportModal', false);
    }

    public function test_confirm_downloads_excel_when_excel_format_selected(): void
    {
        $owner = $this->ownerWithCommissionAndExpense();

        Livewire::actingAs($owner, 'web')
            ->test(BackofficeDashboard::class)
            ->call('openFinanceExportModal', 'excel')
            ->call('confirmFinanceExport')
            ->assertFileDownloaded(null, null, 'application/vnd.ms-excel; charset=UTF-8')
            ->assertSet('showFinanceExportModal', false);
    }

    private function ownerWithCommissionAndExpense(): User
    {
        $owner = User::where('email', 'arsihapis@putribeautycare.site')->firstOrFail();
        $outletId = Outlet::where('tenant_id', $owner->tenant_id)->value('id');

        $service = Product::create([
            'tenant_id' => $owner->tenant_id,
            'category_id' => Category::where('tenant_id', $owner->tenant_id)->firstOrFail()->id,
            'type' => 'service',
            'name' => 'Layanan Ekspor Uji',
            'slug' => 'layanan-ekspor-uji',
            'sku' => 'SRV-EKSPORUJI',
            'base_price' => 60000,
            'cost_price' => 0,
            'duration_minutes' => 30,
            'commission_type' => 'fixed',
            'commission_value' => 10000,
            'is_active' => true,
            'is_available' => true,
        ]);

        $order = Order::create([
            'tenant_id' => $owner->tenant_id,
            'outlet_id' => $outletId,
            'user_id' => $owner->id,
            'order_number' => 'ORD-EXPORT-SECTION',
            'order_type' => 'salon_order',
            'subtotal' => 60000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'service_amount' => 0,
            'total_amount' => 60000,
            'status' => 'completed',
            'payment_status' => 'paid',
            'paid_at' => now(),
        ]);

        OrderItem::create([
            'tenant_id' => $owner->tenant_id,
            'order_id' => $order->id,
            'product_id' => $service->id,
            'product_name' => $service->name,
            'qty' => 1,
            'unit_price' => 60000,
            'subtotal' => 60000,
            'commission_amount' => 10000,
        ]);

        Expense::create([
            'tenant_id' => $owner->tenant_id,
            'outlet_id' => $outletId,
            'category' => 'Sewa',
            'title' => 'Sewa Uji Ekspor',
            'amount' => 50000,
            'expense_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'notes' => null,
        ]);

        return $owner;
    }

    private function streamedContent(StreamedResponse $response): string
    {
        ob_start();
        $response->sendContent();

        return (string) ob_get_clean();
    }
}

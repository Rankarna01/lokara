<?php

namespace Tests\Feature;

use App\Livewire\Tenant\BackofficeDashboard;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FinanceSectionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_sidebar_sub_menu_opens_each_finance_section(): void
    {
        $owner = $this->salonOwner();

        $component = Livewire::actingAs($owner, 'web')
            ->test(BackofficeDashboard::class)
            ->assertSee('Kalkulator Pendapatan')
            ->call('openFinanceSection', 'opex')
            ->assertSet('activeTab', 'finance')
            ->assertSet('financeSubTab', 'opex')
            ->assertSee('Rincian Beban Biaya Operasional (OPEX)')
            ->call('openFinanceSection', 'categories')
            ->assertSee('Rekap Laba Rugi per Kategori Layanan')
            ->assertDontSee('Rincian Beban Biaya Operasional (OPEX)');

        $component->call('openFinanceSection', 'unknown')
            ->assertSet('financeSubTab', 'products');
    }

    public function test_service_category_recap_groups_sales_and_links_to_services(): void
    {
        $owner = $this->salonOwner();
        $category = Category::create(['tenant_id' => $owner->tenant_id, 'name' => 'Kategori Rekap Uji', 'slug' => 'kategori-rekap-uji']);
        $service = $this->makeService($owner->tenant_id, $category->id, 'Layanan Rekap Uji', 80000, 15000);
        $this->recordSale($owner, $service, 2);

        $component = Livewire::actingAs($owner, 'web')
            ->test(BackofficeDashboard::class)
            ->call('openFinanceSection', 'categories')
            ->set('financeDateFilter', 'all');

        $row = collect($component->instance()->getFinanceBreakdownData()['serviceCategoryRows'])->firstWhere('category_id', $category->id);
        $this->assertEquals(160000, $row['gross_sales']);
        $this->assertEquals(30000, $row['total_commission']);
        $this->assertEquals(2, $row['sessions_count']);

        $component->call('showCategoryServices', $category->id)
            ->assertSet('financeSubTab', 'services')
            ->assertSet('financeCategoryFilter', (string) $category->id)
            ->assertSee('Layanan Rekap Uji');
    }

    public function test_revenue_calculator_breaks_down_selected_products(): void
    {
        $owner = $this->salonOwner();
        $category = Category::create(['tenant_id' => $owner->tenant_id, 'name' => 'Kategori Kalkulator Uji', 'slug' => 'kategori-kalkulator-uji']);
        $service = $this->makeService($owner->tenant_id, $category->id, 'Layanan Kalkulator Uji', 100000, 20000);

        $component = Livewire::actingAs($owner, 'web')
            ->test(BackofficeDashboard::class)
            ->call('openFinanceSection', 'calculator')
            ->assertCount('calculatorLines', 1)
            ->set('calculatorLines.0.category_id', (string) $category->id)
            ->set('calculatorLines.0.product_id', (string) $service->id)
            ->set('calculatorLines.0.qty', 3)
            ->assertSee('Layanan Kalkulator Uji');

        $totals = $component->instance()->getRevenueCalculatorData()['totals'];
        $this->assertEquals(300000, $totals['revenue']);
        $this->assertEquals(60000, $totals['commission']);
        $this->assertEquals(240000, $totals['profit']);

        $component->set('calculatorLines.0.category_id', '')
            ->assertSet('calculatorLines.0.product_id', '')
            ->call('addCalculatorLine')
            ->assertCount('calculatorLines', 2)
            ->call('removeCalculatorLine', 1)
            ->assertCount('calculatorLines', 1);
    }

    public function test_table_period_uses_its_own_range_instead_of_intersecting_summary_period(): void
    {
        $owner = $this->salonOwner();
        $category = Category::where('tenant_id', $owner->tenant_id)->firstOrFail();
        $service = $this->makeService($owner->tenant_id, $category->id, 'Layanan Periode Lepas Uji', 50000, 5000);
        $this->recordSale($owner, $service, 1, now()->subMonths(3));

        $component = Livewire::actingAs($owner, 'web')
            ->test(BackofficeDashboard::class)
            ->call('openFinanceSection', 'services')
            ->set('financeDateFilter', 'today')
            ->call('setFinancePeriodMode', 'services', 'range')
            ->set('financePeriods.services.start', now()->subMonths(3)->subDay()->toDateString())
            ->set('financePeriods.services.end', now()->subMonths(3)->addDay()->toDateString());

        $row = collect($component->instance()->getFinanceBreakdownData(forExport: true)['serviceRows'])->firstWhere('id', $service->id);
        $this->assertEquals(50000, $row['gross_sales']);
    }

    public function test_service_infobox_follows_category_filter(): void
    {
        $owner = $this->salonOwner();
        $category = Category::create(['tenant_id' => $owner->tenant_id, 'name' => 'Kategori Infobox Uji', 'slug' => 'kategori-infobox-uji']);
        $service = $this->makeService($owner->tenant_id, $category->id, 'Layanan Infobox Uji', 70000, 7000);
        $this->recordSale($owner, $service, 2);

        $component = Livewire::actingAs($owner, 'web')
            ->test(BackofficeDashboard::class)
            ->call('openFinanceSection', 'services')
            ->set('financeCategoryFilter', (string) $category->id);

        $summary = $component->instance()->getFinanceBreakdownData()['serviceTableSummary'];
        $this->assertEquals(140000, $summary['total_sales']);
        $this->assertEquals(14000, $summary['total_commission']);
    }

    private function salonOwner(): User
    {
        return User::where('email', 'arsihapis@putribeautycare.site')->firstOrFail();
    }

    private function makeService(int $tenantId, int $categoryId, string $name, int $price, int $commission): Product
    {
        return Product::create([
            'tenant_id' => $tenantId,
            'category_id' => $categoryId,
            'type' => 'service',
            'name' => $name,
            'slug' => str($name)->slug()->toString(),
            'sku' => 'SRV-'.str($name)->slug('')->upper()->toString(),
            'base_price' => $price,
            'cost_price' => 0,
            'duration_minutes' => 30,
            'commission_type' => 'fixed',
            'commission_value' => $commission,
            'is_active' => true,
            'is_available' => true,
        ]);
    }

    private function recordSale(User $owner, Product $service, int $qty, $at = null): void
    {
        $at ??= now();
        $order = Order::create([
            'tenant_id' => $owner->tenant_id,
            'outlet_id' => Outlet::where('tenant_id', $owner->tenant_id)->value('id'),
            'user_id' => $owner->id,
            'order_number' => 'ORD-SEC-'.$service->id,
            'order_type' => 'salon_order',
            'subtotal' => $service->base_price * $qty,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'service_amount' => 0,
            'total_amount' => $service->base_price * $qty,
            'status' => 'completed',
            'payment_status' => 'paid',
            'paid_at' => $at,
            'created_at' => $at,
        ]);

        OrderItem::create([
            'tenant_id' => $owner->tenant_id,
            'order_id' => $order->id,
            'product_id' => $service->id,
            'product_name' => $service->name,
            'qty' => $qty,
            'unit_price' => $service->base_price,
            'subtotal' => $service->base_price * $qty,
        ]);
    }
}

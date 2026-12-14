<?php

namespace Tests\Feature;

use App\Livewire\SuperAdmin\PlatformDashboard;
use App\Livewire\Tenant\BackofficeDashboard;
use App\Models\Category;
use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FinancePeriodStartDayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_default_period_starts_on_first_of_calendar_month(): void
    {
        $tenant = new Tenant(['settings' => []]);

        $this->assertSame(1, $tenant->financePeriodStartDay());
        $this->assertSame('2026-12-01', $tenant->financeCycleStart(Carbon::parse('2026-12-05'))->toDateString());
    }

    public function test_custom_period_start_day_builds_cycles_from_that_day(): void
    {
        $tenant = new Tenant(['settings' => ['finance_period_start_day' => 11]]);

        $this->assertSame('2026-11-11', $tenant->financeCycleStart(Carbon::parse('2026-12-05'))->toDateString());
        $this->assertSame('2026-12-11', $tenant->financeCycleStart(Carbon::parse('2026-12-12'))->toDateString());
        $this->assertSame('2026-12-10', $tenant->financeCycleEnd(Carbon::parse('2026-11-11'))->toDateString());
        $this->assertSame('2026-11-11', $tenant->financeCycleStartForMonth(Carbon::parse('2026-11-01'))->toDateString());
    }

    public function test_out_of_range_period_start_day_falls_back_to_first(): void
    {
        $tenant = new Tenant(['settings' => ['finance_period_start_day' => 31]]);

        $this->assertSame(1, $tenant->financePeriodStartDay());
    }

    public function test_super_admin_sets_period_start_day_per_tenant(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();
        $tenant = Tenant::where('slug', 'putrybeautycare')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(PlatformDashboard::class)
            ->call('updateFinancePeriodStartDay', $tenant->id, 11);

        $this->assertSame(11, $tenant->fresh()->financePeriodStartDay());

        Livewire::actingAs($admin)
            ->test(PlatformDashboard::class)
            ->call('updateFinancePeriodStartDay', $tenant->id, 29);

        $this->assertSame(11, $tenant->fresh()->financePeriodStartDay());
    }

    public function test_profit_loss_summary_excludes_sales_before_tenant_cycle_start(): void
    {
        $owner = User::where('email', 'arsihapis@putribeautycare.site')->firstOrFail();
        $tenant = Tenant::findOrFail($owner->tenant_id);
        $tenant->update(['settings' => array_merge($tenant->settings ?? [], ['finance_period_start_day' => 28])]);
        $service = $this->makeService($tenant);

        $component = Livewire::actingAs($owner, 'web')
            ->test(BackofficeDashboard::class)
            ->call('switchTab', 'finance');

        $cycleStart = $tenant->fresh()->financeCycleStart(now());
        $before = $component->instance()->getFinanceBreakdownData()['serviceSummary']['total_sales'];

        $this->recordSaleAt($owner, $service, $cycleStart->copy()->subDay()->setTime(12, 0));
        $this->assertSame($before, $component->instance()->getFinanceBreakdownData()['serviceSummary']['total_sales']);

        $this->recordSaleAt($owner, $service, $cycleStart->copy()->setTime(12, 0));
        $this->assertSame($before + 60000, $component->instance()->getFinanceBreakdownData()['serviceSummary']['total_sales']);
    }

    public function test_backoffice_opex_total_follows_tenant_cycle(): void
    {
        Carbon::setTestNow('2026-12-07 10:00:00');

        try {
            $owner = User::where('email', 'arsihapis@putribeautycare.site')->firstOrFail();
            $tenant = Tenant::findOrFail($owner->tenant_id);
            $tenant->update(['settings' => array_merge($tenant->settings ?? [], ['finance_period_start_day' => 11])]);

            $this->recordExpense($owner, '2026-11-15', 50000);
            $this->recordExpense($owner, '2026-11-05', 70000);

            Livewire::actingAs($owner, 'web')
                ->test(BackofficeDashboard::class)
                ->assertViewHas('totalOpex', 50000);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_dashboard_gross_profit_only_counts_sales_in_tenant_cycle(): void
    {
        Carbon::setTestNow('2026-12-14 10:00:00');

        try {
            $owner = User::where('email', 'arsihapis@putribeautycare.site')->firstOrFail();
            $tenant = Tenant::findOrFail($owner->tenant_id);
            $tenant->update(['settings' => array_merge($tenant->settings ?? [], ['finance_period_start_day' => 11])]);
            $service = $this->makeService($tenant);
            $grossProfit = fn () => Livewire::actingAs($owner, 'web')->test(BackofficeDashboard::class)->viewData('grossProfit');

            $before = $grossProfit();
            $this->recordSaleAt($owner, $service, Carbon::parse('2026-12-10 12:00:00'));
            $this->assertEquals($before, $grossProfit());

            $this->recordSaleAt($owner, $service, Carbon::parse('2026-12-11 12:00:00'));
            $this->assertEquals($before + 60000, $grossProfit());
        } finally {
            Carbon::setTestNow();
        }
    }

    private function recordExpense(User $owner, string $date, int $amount): void
    {
        Expense::create([
            'tenant_id' => $owner->tenant_id,
            'outlet_id' => Outlet::where('tenant_id', $owner->tenant_id)->value('id'),
            'category' => 'Sewa',
            'title' => 'Uji Siklus '.$date,
            'amount' => $amount,
            'expense_date' => $date,
            'payment_method' => 'cash',
            'notes' => null,
        ]);
    }

    private function makeService(Tenant $tenant): Product
    {
        return Product::create([
            'tenant_id' => $tenant->id,
            'category_id' => Category::where('tenant_id', $tenant->id)->firstOrFail()->id,
            'type' => 'service',
            'name' => 'Layanan Siklus Uji',
            'slug' => 'layanan-siklus-uji',
            'sku' => 'SRV-SIKLUSUJI',
            'base_price' => 60000,
            'cost_price' => 0,
            'duration_minutes' => 30,
            'commission_type' => 'fixed',
            'commission_value' => 10000,
            'is_active' => true,
            'is_available' => true,
        ]);
    }

    private function recordSaleAt(User $owner, Product $service, Carbon $at): void
    {
        $order = Order::create([
            'tenant_id' => $owner->tenant_id,
            'outlet_id' => Outlet::where('tenant_id', $owner->tenant_id)->value('id'),
            'user_id' => $owner->id,
            'order_number' => 'ORD-CYCLE-'.$at->format('YmdHis'),
            'order_type' => 'salon_order',
            'subtotal' => 60000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'service_amount' => 0,
            'total_amount' => 60000,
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
            'qty' => 1,
            'unit_price' => 60000,
            'subtotal' => 60000,
        ]);
    }
}

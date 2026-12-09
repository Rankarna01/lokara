<?php

namespace Tests\Feature;

use App\Livewire\Tenant\BackofficeDashboard;
use App\Models\Category;
use App\Models\Employee;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EmployeeFeeServiceFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_fee_recap_can_be_filtered_to_one_service_with_fee(): void
    {
        $owner = User::where('email', 'arsihapis@putribeautycare.site')->firstOrFail();
        $outletId = Outlet::where('tenant_id', $owner->tenant_id)->value('id');
        $employee = Employee::create([
            'tenant_id' => $owner->tenant_id,
            'outlet_id' => $outletId,
            'name' => 'Pegawai Uji Filter',
            'role_title' => 'Terapis / Stylist',
            'is_active' => true,
        ]);

        $serviceA = $this->makeService($owner->tenant_id, 'Jasa Fee Uji A', 10000);
        $serviceB = $this->makeService($owner->tenant_id, 'Jasa Fee Uji B', 20000);

        $this->recordItem($owner, $outletId, $serviceA, $employee, 10000);
        $this->recordItem($owner, $outletId, $serviceB, $employee, 20000);

        $component = Livewire::actingAs($owner, 'web')->test(BackofficeDashboard::class);

        $this->assertContains($serviceA->id, $component->viewData('employeesData')['serviceOptions']->pluck('id')->all());

        $component->set('selectedFeeServiceId', (string) $serviceA->id);

        $filtered = $component->viewData('employeesData');
        $this->assertEquals(10000, $filtered['summary']['total_fee']);
        $this->assertEquals(1, $filtered['summary']['total_sessions']);
    }

    public function test_fee_recap_can_be_exported_to_excel_and_pdf(): void
    {
        $owner = User::where('email', 'arsihapis@putribeautycare.site')->firstOrFail();
        $outletId = Outlet::where('tenant_id', $owner->tenant_id)->value('id');
        $employee = Employee::create([
            'tenant_id' => $owner->tenant_id,
            'outlet_id' => $outletId,
            'name' => 'Pegawai Uji Export',
            'role_title' => 'Terapis / Stylist',
            'is_active' => true,
        ]);
        $service = $this->makeService($owner->tenant_id, 'Jasa Fee Uji Export', 15000);
        $this->recordItem($owner, $outletId, $service, $employee, 15000);

        $component = Livewire::actingAs($owner, 'web')
            ->test(BackofficeDashboard::class)
            ->call('switchTab', 'employees')
            ->assertSee('Filter Jasa:')
            ->assertSee('Cetak PDF');

        $component->call('exportEmployeeFeeExcel')
            ->assertFileDownloaded(null, null, 'application/vnd.ms-excel; charset=UTF-8');

        $component->call('exportEmployeeFeePdf')
            ->assertDispatched('open-employee-fee-pdf');
    }

    private function makeService(int $tenantId, string $name, int $commission): Product
    {
        return Product::create([
            'tenant_id' => $tenantId,
            'category_id' => Category::where('tenant_id', $tenantId)->firstOrFail()->id,
            'type' => 'service',
            'name' => $name,
            'slug' => str($name)->slug()->toString(),
            'sku' => 'SRV-'.str($name)->slug('')->upper()->toString(),
            'base_price' => 60000,
            'cost_price' => 0,
            'duration_minutes' => 30,
            'commission_type' => 'fixed',
            'commission_value' => $commission,
            'is_active' => true,
            'is_available' => true,
        ]);
    }

    private function recordItem(User $owner, int $outletId, Product $service, Employee $employee, int $fee): void
    {
        $order = Order::create([
            'tenant_id' => $owner->tenant_id,
            'outlet_id' => $outletId,
            'user_id' => $owner->id,
            'order_number' => 'ORD-FEE-'.$service->id,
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
            'employee_id' => $employee->id,
            'employee_name' => $employee->name,
            'qty' => 1,
            'unit_price' => 60000,
            'subtotal' => 60000,
            'commission_amount' => $fee,
        ]);
    }
}

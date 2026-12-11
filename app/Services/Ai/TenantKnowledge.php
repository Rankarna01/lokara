<?php

namespace App\Services\Ai;

use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Knowledge base AI per tenant. Semua query dikunci ke $tenant->id dan hanya membaca data.
 * AI tidak pernah mengirim tenant_id; ia hanya memilih alat dan periode.
 */
class TenantKnowledge
{
    public const PERIODS = ['today', 'yesterday', 'this_week', 'last_7_days', 'this_month', 'last_month', 'finance_cycle', 'last_30_days', 'this_year'];

    public function __construct(public Tenant $tenant) {}

    /**
     * Definisi alat (netral provider) yang boleh dipanggil AI.
     *
     * @return list<array{name: string, description: string, parameters: array<string, mixed>}>
     */
    public function toolDefinitions(): array
    {
        $period = ['type' => 'string', 'enum' => self::PERIODS, 'description' => 'Periode data. finance_cycle = periode pembukuan berjalan tenant.'];

        return [
            ['name' => 'business_profile', 'description' => 'Profil usaha: nama, jenis usaha, outlet, jumlah produk dan layanan.', 'parameters' => ['type' => 'object', 'properties' => new \stdClass]],
            ['name' => 'sales_summary', 'description' => 'Omzet, jumlah transaksi, HPP/modal bahan, komisi pegawai, biaya operasional (OPEX), laba kotor dan laba bersih untuk periode.', 'parameters' => ['type' => 'object', 'properties' => ['period' => $period], 'required' => ['period']]],
            ['name' => 'top_items', 'description' => 'Produk atau layanan terlaris berdasarkan omzet pada periode.', 'parameters' => ['type' => 'object', 'properties' => ['period' => $period, 'item_type' => ['type' => 'string', 'enum' => ['all', 'product', 'service']], 'limit' => ['type' => 'integer', 'description' => '1-20']], 'required' => ['period']]],
            ['name' => 'employee_overview', 'description' => 'Jumlah pegawai aktif/nonaktif dan daftar pegawai beserta jabatannya, serta jumlah akun staf/kasir.', 'parameters' => ['type' => 'object', 'properties' => new \stdClass]],
            ['name' => 'employee_fees', 'description' => 'Rekap fee/komisi per pegawai pada periode.', 'parameters' => ['type' => 'object', 'properties' => ['period' => $period], 'required' => ['period']]],
            ['name' => 'expenses_summary', 'description' => 'Biaya operasional (OPEX) per kategori pada periode.', 'parameters' => ['type' => 'object', 'properties' => ['period' => $period], 'required' => ['period']]],
            ['name' => 'customers_overview', 'description' => 'Jumlah pelanggan, sebaran tier membership, pelanggan baru pada periode, dan pelanggan dengan belanja terbesar.', 'parameters' => ['type' => 'object', 'properties' => ['period' => $period], 'required' => ['period']]],
            ['name' => 'stock_alerts', 'description' => 'Produk dengan stok di bawah atau sama dengan stok minimum.', 'parameters' => ['type' => 'object', 'properties' => new \stdClass]],
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public function run(string $tool, array $arguments): array
    {
        return match ($tool) {
            'business_profile' => $this->businessProfile(),
            'sales_summary' => $this->salesSummary($this->period($arguments)),
            'top_items' => $this->topItems($this->period($arguments), (string) ($arguments['item_type'] ?? 'all'), (int) ($arguments['limit'] ?? 5)),
            'employee_overview' => $this->employeeOverview(),
            'employee_fees' => $this->employeeFees($this->period($arguments)),
            'expenses_summary' => $this->expensesSummary($this->period($arguments)),
            'customers_overview' => $this->customersOverview($this->period($arguments)),
            'stock_alerts' => $this->stockAlerts(),
            default => ['error' => "Alat '{$tool}' tidak tersedia."],
        };
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array{key: string, start: Carbon, end: Carbon, label: string}
     */
    public function period(array $arguments): array
    {
        $key = in_array($arguments['period'] ?? null, self::PERIODS, true) ? $arguments['period'] : 'today';
        $now = now();

        [$start, $end] = match ($key) {
            'yesterday' => [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay()],
            'this_week' => [$now->copy()->startOfWeek(), $now->copy()->endOfDay()],
            'last_7_days' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()],
            'this_month' => [$now->copy()->startOfMonth(), $now->copy()->endOfDay()],
            'last_month' => [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()],
            'finance_cycle' => [$cycle = $this->tenant->financeCycleStart($now), $this->tenant->financeCycleEnd($cycle)],
            'last_30_days' => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay()],
            'this_year' => [$now->copy()->startOfYear(), $now->copy()->endOfDay()],
            default => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
        };

        return ['key' => $key, 'start' => $start, 'end' => $end, 'label' => $start->format('d M Y').' - '.$end->format('d M Y')];
    }

    /**
     * @return array<string, mixed>
     */
    private function businessProfile(): array
    {
        $tenantId = $this->tenant->id;

        return [
            'name' => $this->tenant->name,
            'business_type' => $this->tenant->businessType?->name,
            'finance_period_start_day' => $this->tenant->financePeriodStartDay(),
            'outlets' => DB::table('outlets')->where('tenant_id', $tenantId)->pluck('name')->all(),
            'active_products' => DB::table('products')->where('tenant_id', $tenantId)->where('type', '!=', 'service')->where('is_active', true)->count(),
            'active_services' => DB::table('products')->where('tenant_id', $tenantId)->where('type', 'service')->where('is_active', true)->count(),
            'today' => now()->format('l, d M Y H:i'),
        ];
    }

    /**
     * @param  array{key: string, start: Carbon, end: Carbon, label: string}  $period
     * @return array<string, mixed>
     */
    private function salesSummary(array $period): array
    {
        $orders = $this->completedOrders($period);
        $revenue = (float) (clone $orders)->sum('total_amount');
        $orderCount = (clone $orders)->count();

        $items = $this->completedItems($period)
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->selectRaw('COALESCE(SUM(order_items.qty * COALESCE(products.cost_price, 0)), 0) AS material_cost, COALESCE(SUM(order_items.commission_amount), 0) AS commission')
            ->first();

        $materialCost = (float) $items->material_cost;
        $commission = (float) $items->commission;
        $opex = $this->expensesTotal($period);
        $grossProfit = $revenue - $materialCost - $commission;

        return [
            'period' => $period['label'],
            'revenue' => $revenue,
            'transactions' => $orderCount,
            'average_ticket' => $orderCount > 0 ? round($revenue / $orderCount) : 0,
            'material_cost_hpp' => $materialCost,
            'employee_commission' => $commission,
            'gross_profit' => $grossProfit,
            'operating_expenses_opex' => $opex,
            'net_profit' => $grossProfit - $opex,
            'voided_orders' => DB::table('orders')->where('tenant_id', $this->tenant->id)->whereIn('status', ['void', 'cancelled'])->whereBetween('created_at', [$period['start'], $period['end']])->count(),
            'currency' => 'IDR',
        ];
    }

    /**
     * @param  array{key: string, start: Carbon, end: Carbon, label: string}  $period
     * @return array<string, mixed>
     */
    private function topItems(array $period, string $itemType, int $limit): array
    {
        $query = $this->completedItems($period)
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id');

        if ($itemType === 'service') {
            $query->where('products.type', 'service');
        } elseif ($itemType === 'product') {
            $query->where(fn ($q) => $q->where('products.type', '!=', 'service')->orWhereNull('products.type'));
        }

        $rows = $query->selectRaw('order_items.product_name AS name, SUM(order_items.qty) AS qty, SUM(order_items.subtotal) AS revenue')
            ->groupBy('order_items.product_name')
            ->orderByDesc('revenue')
            ->limit(max(1, min(20, $limit)))
            ->get()
            ->map(fn ($row) => ['name' => $row->name, 'qty' => (float) $row->qty, 'revenue' => (float) $row->revenue])
            ->all();

        return ['period' => $period['label'], 'item_type' => $itemType, 'items' => $rows];
    }

    /**
     * @return array<string, mixed>
     */
    private function employeeOverview(): array
    {
        $employees = DB::table('employees')->where('tenant_id', $this->tenant->id)->orderBy('name')->get(['name', 'role_title', 'is_active']);

        return [
            'total_employees' => $employees->count(),
            'active_employees' => $employees->where('is_active', true)->count(),
            'inactive_employees' => $employees->where('is_active', false)->count(),
            'employees' => $employees->take(50)->map(fn ($e) => ['name' => $e->name, 'role' => $e->role_title, 'active' => (bool) $e->is_active])->values()->all(),
            'user_accounts_by_role' => DB::table('users')->where('tenant_id', $this->tenant->id)->selectRaw('role, COUNT(*) AS total')->groupBy('role')->pluck('total', 'role')->all(),
        ];
    }

    /**
     * @param  array{key: string, start: Carbon, end: Carbon, label: string}  $period
     * @return array<string, mixed>
     */
    private function employeeFees(array $period): array
    {
        $rows = $this->completedItems($period)
            ->whereNotNull('order_items.employee_id')
            ->selectRaw('order_items.employee_name AS name, COUNT(*) AS jobs, SUM(order_items.subtotal) AS revenue, SUM(order_items.commission_amount) AS fee')
            ->groupBy('order_items.employee_name')
            ->orderByDesc('fee')
            ->get()
            ->map(fn ($row) => ['name' => $row->name, 'jobs' => (int) $row->jobs, 'revenue' => (float) $row->revenue, 'fee' => (float) $row->fee])
            ->all();

        return ['period' => $period['label'], 'total_fee' => array_sum(array_column($rows, 'fee')), 'employees' => $rows];
    }

    /**
     * @param  array{key: string, start: Carbon, end: Carbon, label: string}  $period
     * @return array<string, mixed>
     */
    private function expensesSummary(array $period): array
    {
        $rows = $this->expensesQuery($period)
            ->selectRaw('category, COUNT(*) AS entries, SUM(amount) AS total')
            ->groupBy('category')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => ['category' => $row->category, 'entries' => (int) $row->entries, 'total' => (float) $row->total])
            ->all();

        return ['period' => $period['label'], 'total' => array_sum(array_column($rows, 'total')), 'by_category' => $rows];
    }

    /**
     * @param  array{key: string, start: Carbon, end: Carbon, label: string}  $period
     * @return array<string, mixed>
     */
    private function customersOverview(array $period): array
    {
        $customers = DB::table('customers')->where('tenant_id', $this->tenant->id);

        return [
            'period' => $period['label'],
            'total_customers' => (clone $customers)->count(),
            'new_customers_in_period' => (clone $customers)->whereBetween('created_at', [$period['start'], $period['end']])->count(),
            'by_membership_tier' => (clone $customers)->selectRaw("COALESCE(membership_tier, 'none') AS tier, COUNT(*) AS total")->groupBy('tier')->pluck('total', 'tier')->all(),
            'top_spenders' => (clone $customers)->orderByDesc('total_spent')->limit(5)->get(['name', 'total_spent', 'visit_count'])
                ->map(fn ($c) => ['name' => $c->name, 'total_spent' => (float) $c->total_spent, 'visits' => (int) $c->visit_count])->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function stockAlerts(): array
    {
        $rows = DB::table('products')
            ->where('tenant_id', $this->tenant->id)
            ->where('track_stock', true)
            ->where('is_active', true)
            ->whereColumn('stock_quantity', '<=', 'minimum_stock')
            ->orderBy('stock_quantity')
            ->limit(30)
            ->get(['name', 'stock_quantity', 'minimum_stock', 'unit'])
            ->map(fn ($p) => ['name' => $p->name, 'stock' => (float) $p->stock_quantity, 'minimum' => (float) $p->minimum_stock, 'unit' => $p->unit])
            ->all();

        return ['low_stock_count' => count($rows), 'items' => $rows];
    }

    /**
     * @param  array{key: string, start: Carbon, end: Carbon, label: string}  $period
     */
    private function completedOrders(array $period): Builder
    {
        return DB::table('orders')
            ->where('tenant_id', $this->tenant->id)
            ->where('status', 'completed')
            ->whereBetween('created_at', [$period['start'], $period['end']]);
    }

    /**
     * @param  array{key: string, start: Carbon, end: Carbon, label: string}  $period
     */
    private function completedItems(array $period): Builder
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.tenant_id', $this->tenant->id)
            ->where('orders.status', 'completed')
            ->whereBetween('orders.created_at', [$period['start'], $period['end']]);
    }

    /**
     * @param  array{key: string, start: Carbon, end: Carbon, label: string}  $period
     */
    private function expensesQuery(array $period): Builder
    {
        return DB::table('expenses')
            ->where('tenant_id', $this->tenant->id)
            ->whereBetween('expense_date', [$period['start']->toDateString(), $period['end']->toDateString()]);
    }

    /**
     * @param  array{key: string, start: Carbon, end: Carbon, label: string}  $period
     */
    private function expensesTotal(array $period): float
    {
        return (float) $this->expensesQuery($period)->sum('amount');
    }
}

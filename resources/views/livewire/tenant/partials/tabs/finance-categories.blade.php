@php
    $categoryRows = $fd['serviceCategoryRows'];
    $categoryTotals = [
        'gross_sales' => array_sum(array_column($categoryRows, 'gross_sales')),
        'sessions_count' => array_sum(array_column($categoryRows, 'sessions_count')),
        'total_commission' => array_sum(array_column($categoryRows, 'total_commission')),
        'net_profit' => array_sum(array_column($categoryRows, 'net_profit')),
    ];
@endphp

<div class="space-y-4">
    @include('livewire.tenant.partials.tabs.finance-period-filter', ['periodKey' => 'categories', 'periodLabel' => $fd['serviceCategoryPeriodLabel']])

    <!-- Statistik Kategori Layanan -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <div class="p-3.5 bg-white rounded-xl border border-slate-200/80 shadow-sm">
            <div class="text-[11px] text-slate-500 font-medium">Total Omzet Layanan</div>
            <div class="text-base font-bold text-slate-900 mt-1">Rp {{ number_format($categoryTotals['gross_sales'], 0, ',', '.') }}</div>
        </div>
        <div class="p-3.5 bg-white rounded-xl border border-slate-200/80 shadow-sm">
            <div class="text-[11px] text-slate-500 font-medium">Total Sesi Dikerjakan</div>
            <div class="text-base font-bold text-indigo-600 mt-1">{{ number_format($categoryTotals['sessions_count'], 0, ',', '.') }} sesi</div>
        </div>
        <div class="p-3.5 bg-white rounded-xl border border-slate-200/80 shadow-sm">
            <div class="text-[11px] text-slate-500 font-medium">Total Komisi</div>
            <div class="text-base font-bold text-amber-600 mt-1">Rp {{ number_format($categoryTotals['total_commission'], 0, ',', '.') }}</div>
        </div>
        <div class="p-3.5 bg-white rounded-xl border border-slate-200/80 shadow-sm">
            <div class="text-[11px] text-slate-500 font-medium">Laba Bersih Layanan</div>
            <div class="text-base font-bold text-emerald-600 mt-1">Rp {{ number_format($categoryTotals['net_profit'], 0, ',', '.') }}</div>
        </div>
    </div>

    <!-- Tabel Rekap per Kategori Layanan -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between gap-3">
            <div>
                <h3 class="font-bold text-slate-900 text-sm">Rekap Laba Rugi per Kategori Layanan</h3>
                <p class="text-xs text-slate-400 mt-0.5">Klik "Lihat Layanan" untuk membuka rincian layanan dalam kategori tersebut</p>
            </div>
            <span class="text-xs font-semibold px-2.5 py-1 rounded-md bg-orange-50 text-orange-700 whitespace-nowrap">
                {{ count($categoryRows) }} kategori
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 border-b border-slate-200/80 text-[11px] text-slate-500 uppercase font-semibold">
                    <tr>
                        <th class="py-3 px-4">Kategori Layanan</th>
                        <th class="py-3 px-3 text-center">Layanan Aktif</th>
                        <th class="py-3 px-3 text-center">Sesi</th>
                        <th class="py-3 px-3 text-right">Total Omzet</th>
                        <th class="py-3 px-3 text-right">Modal Bahan</th>
                        <th class="py-3 px-3 text-right">Komisi</th>
                        <th class="py-3 px-3 text-right">Laba Bersih</th>
                        <th class="py-3 px-3 text-right">Porsi Omzet</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($categoryRows as $row)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="py-3 px-4">
                                <div class="font-semibold text-slate-900">{{ $row['category_name'] }}</div>
                                <div class="text-[11px] text-slate-400">{{ $row['service_count'] }} layanan terdaftar</div>
                            </td>
                            <td class="py-3 px-3 text-center text-slate-700">{{ $row['active_service_count'] }}</td>
                            <td class="py-3 px-3 text-center font-bold text-indigo-600">{{ number_format($row['sessions_count'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right font-semibold text-slate-900">Rp {{ number_format($row['gross_sales'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right text-rose-600">Rp {{ number_format($row['total_material_cost'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right text-amber-600">Rp {{ number_format($row['total_commission'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right font-bold {{ $row['net_profit'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                Rp {{ number_format($row['net_profit'], 0, ',', '.') }}
                                <div class="text-[10px] font-medium text-slate-400">Margin {{ $row['margin_pct'] }}%</div>
                            </td>
                            <td class="py-3 px-3 text-right">
                                <div class="text-xs font-semibold text-slate-700">{{ $row['share_pct'] }}%</div>
                                <div class="mt-1 h-1.5 w-20 ml-auto rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full bg-orange-500 rounded-full" style="width: {{ min(100, $row['share_pct']) }}%"></div>
                                </div>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <button wire:click="showCategoryServices('{{ $row['category_id'] }}')"
                                    class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-orange-50 text-slate-700 hover:text-orange-600 font-semibold text-[11px] transition cursor-pointer whitespace-nowrap">
                                    Lihat Layanan
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-8 text-center text-xs text-slate-400">Belum ada kategori layanan yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

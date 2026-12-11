@php
    $calc = $this->getRevenueCalculatorData();
    $calcTotals = $calc['totals'];
    $calcRowsByIndex = collect($calc['rows'])->keyBy('index');
    $inputClass = 'w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-700 focus:ring-1 focus:ring-orange-500 focus:bg-white focus:outline-none transition';
@endphp

<div class="space-y-4">
    <!-- Ringkasan Kalkulator -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <div class="p-3.5 bg-white rounded-xl border border-slate-200/80 shadow-sm">
            <div class="text-[11px] text-slate-500 font-medium">Estimasi Pendapatan</div>
            <div class="text-base font-bold text-slate-900 mt-1">Rp {{ number_format($calcTotals['revenue'], 0, ',', '.') }}</div>
        </div>
        <div class="p-3.5 bg-white rounded-xl border border-slate-200/80 shadow-sm">
            <div class="text-[11px] text-slate-500 font-medium">HPP / Modal Bahan</div>
            <div class="text-base font-bold text-rose-600 mt-1">Rp {{ number_format($calcTotals['material_cost'], 0, ',', '.') }}</div>
        </div>
        <div class="p-3.5 bg-white rounded-xl border border-slate-200/80 shadow-sm">
            <div class="text-[11px] text-slate-500 font-medium">Komisi Pegawai</div>
            <div class="text-base font-bold text-amber-600 mt-1">Rp {{ number_format($calcTotals['commission'], 0, ',', '.') }}</div>
        </div>
        <div class="p-3.5 rounded-xl shadow-sm {{ $calcTotals['profit'] >= 0 ? 'bg-emerald-900' : 'bg-rose-900' }}">
            <div class="text-[11px] text-slate-200 font-medium">Estimasi Laba Kotor</div>
            <div class="text-base font-bold mt-1 {{ $calcTotals['profit'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                Rp {{ number_format($calcTotals['profit'], 0, ',', '.') }}
                <span class="text-[11px] font-medium text-slate-300">({{ $calcTotals['margin_pct'] }}%)</span>
            </div>
        </div>
    </div>

    <!-- Form Baris Kalkulator -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="font-bold text-slate-900 text-sm">Kalkulator Pendapatan</h3>
                <p class="text-xs text-slate-400 mt-0.5">Pilih kategori, lalu produk atau jasa, dan isi jumlahnya. Rincian dihitung otomatis dari harga, HPP/modal bahan, dan komisi master.</p>
            </div>
            <div class="flex items-center gap-2">
                <button wire:click="resetCalculator"
                    class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-medium flex items-center gap-1.5 transition cursor-pointer">
                    <i class="fa-solid fa-arrow-rotate-left text-[11px]"></i>
                    <span>Reset</span>
                </button>
                <button wire:click="addCalculatorLine"
                    class="px-3.5 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-xl text-xs font-semibold flex items-center gap-1.5 shadow-sm transition cursor-pointer">
                    <i class="fa-solid fa-plus text-[11px]"></i>
                    <span>Tambah Baris</span>
                </button>
            </div>
        </div>

        <div class="overflow-x-auto xl:overflow-visible">
            <table class="w-full text-left text-sm [&_td]:whitespace-nowrap [&_th]:whitespace-nowrap">
                <thead class="bg-slate-50 border-b border-slate-200/80 text-[11px] text-slate-500 uppercase font-semibold">
                    <tr>
                        <th class="py-3 px-4 min-w-44">Kategori</th>
                        <th class="py-3 px-3 min-w-64">Produk / Jasa</th>
                        <th class="py-3 px-3 w-24 text-center">Jumlah</th>
                        <th class="py-3 px-3 text-right">Harga Satuan</th>
                        <th class="py-3 px-3 text-right">Pendapatan</th>
                        <th class="py-3 px-3 text-right">HPP / Bahan</th>
                        <th class="py-3 px-3 text-right">Komisi</th>
                        <th class="py-3 px-3 text-right">Laba</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($this->calculatorLines as $index => $line)
                        @php
                            $lineOptions = $calc['productsByCategory'][(string) ($line['category_id'] ?? '')] ?? [];
                            $lineRow = $calcRowsByIndex->get($index);
                        @endphp
                        <tr wire:key="calc-line-{{ $index }}" class="align-middle">
                            <td class="py-3 px-4">
                                @php
                                    $calcCategoryOptions = [['value' => '', 'label' => 'Pilih kategori...', 'meta' => null]];
                                    foreach ($calc['categories'] as $category) {
                                        $calcCategoryOptions[] = ['value' => (string) $category->id, 'label' => $category->name, 'meta' => null];
                                    }
                                @endphp
                                <div wire:key="calc-category-{{ $index }}-{{ $line['category_id'] ?? '' }}">
                                    @include('livewire.tenant.partials.searchable-select', ['model' => "calculatorLines.{$index}.category_id", 'options' => $calcCategoryOptions, 'placeholder' => 'Pilih kategori...', 'width' => 'w-full', 'align' => 'left-0'])
                                </div>
                            </td>
                            <td class="py-3 px-3">
                                @php
                                    $calcProductOptions = [['value' => '', 'label' => empty($line['category_id']) ? 'Pilih kategori dulu' : 'Pilih produk / jasa...', 'meta' => null]];
                                    foreach ($lineOptions as $option) {
                                        $calcProductOptions[] = [
                                            'value' => (string) $option['id'],
                                            'label' => $option['name'],
                                            'meta' => ($option['type'] === 'service' ? 'Jasa' : 'Produk').' · Rp '.number_format($option['price'], 0, ',', '.'),
                                        ];
                                    }
                                @endphp
                                <div wire:key="calc-product-{{ $index }}-{{ $line['category_id'] ?? '' }}-{{ $line['product_id'] ?? '' }}">
                                    @include('livewire.tenant.partials.searchable-select', ['model' => "calculatorLines.{$index}.product_id", 'options' => $calcProductOptions, 'placeholder' => 'Pilih produk / jasa...', 'width' => 'w-full', 'align' => 'left-0'])
                                </div>
                            </td>
                            <td class="py-3 px-3">
                                <input type="number" min="0" step="1" wire:model.live.debounce.400ms="calculatorLines.{{ $index }}.qty" class="{{ $inputClass }} text-center" />
                            </td>
                            @if ($lineRow)
                                <td class="py-3 px-3 text-right text-slate-600">Rp {{ number_format($lineRow['unit_price'], 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-right font-semibold text-slate-900">Rp {{ number_format($lineRow['revenue'], 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-right text-rose-600">Rp {{ number_format($lineRow['material_cost'], 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-right text-amber-600">Rp {{ number_format($lineRow['commission'], 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-right font-bold {{ $lineRow['profit'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                    Rp {{ number_format($lineRow['profit'], 0, ',', '.') }}
                                    <div class="text-[10px] font-medium text-slate-400">{{ $lineRow['margin_pct'] }}%</div>
                                </td>
                            @else
                                <td colspan="5" class="py-3 px-3 text-center text-xs text-slate-400">Pilih produk / jasa untuk melihat rincian.</td>
                            @endif
                            <td class="py-3 px-4 text-center">
                                <button wire:click="removeCalculatorLine({{ $index }})" title="Hapus baris"
                                    class="p-1.5 text-xs text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition cursor-pointer">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                @if (! empty($calc['rows']))
                    <tfoot class="bg-orange-50/70 border-t border-orange-200 text-xs font-bold text-slate-800">
                        <tr>
                            <td colspan="2" class="py-3 px-4">Total ({{ count($calc['rows']) }} item)</td>
                            <td class="py-3 px-3 text-center">{{ number_format($calcTotals['qty'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3"></td>
                            <td class="py-3 px-3 text-right">Rp {{ number_format($calcTotals['revenue'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right text-rose-600">Rp {{ number_format($calcTotals['material_cost'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right text-amber-600">Rp {{ number_format($calcTotals['commission'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right {{ $calcTotals['profit'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">Rp {{ number_format($calcTotals['profit'], 0, ',', '.') }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>

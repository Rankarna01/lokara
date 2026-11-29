    <!-- Modal Ubah Tanggal Transaksi (Khusus Salon & Klinik Kecantikan) -->
    @if ($showEditTransactionDateModal)
        <div class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-md w-full border border-slate-200 shadow-xl overflow-hidden animate-in fade-in zoom-in duration-150">
                <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold text-sm">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-900 text-base">Ubah Tanggal Transaksi</h3>
                            <p class="text-[11px] font-mono text-slate-500">{{ $editingTransactionOrderNumber }}</p>
                        </div>
                    </div>
                    <button wire:click="closeEditTransactionDateModal" class="text-slate-400 hover:text-slate-600">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="p-5 space-y-4 text-sm">
                    <div class="p-3 rounded-xl bg-indigo-50/70 border border-indigo-200/80 text-xs text-indigo-900 flex gap-2.5">
                        <i class="fa-solid fa-circle-info text-indigo-600 mt-0.5"></i>
                        <span>Perubahan tanggal ini akan otomatis memperbarui posisi transaksi di <strong>Riwayat Transaksi</strong>, <strong>Laba Rugi (P&amp;L)</strong>, dan <strong>Rekap Fee Mingguan Pegawai</strong>.</span>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Transaksi *</label>
                            <input type="date" wire:model="editingTransactionDate"
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold text-slate-800 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                            @error('editingTransactionDate') <span class="text-[11px] text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Transaksi *</label>
                            <input type="time" wire:model="editingTransactionTime"
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold text-slate-800 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                            @error('editingTransactionTime') <span class="text-[11px] text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <div class="p-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" wire:click="closeEditTransactionDateModal"
                        class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-200 rounded-xl cursor-pointer">Batal</button>
                    <button type="button" wire:click="saveEditTransactionDate"
                        class="px-4 py-2 text-xs font-semibold bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl shadow-sm flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-check"></i>
                        <span>Simpan Tanggal</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

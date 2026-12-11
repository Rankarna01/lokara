@php
    $ai = $this->getAiAssistantData();
    $inputClass = 'w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-white focus:outline-none focus:ring-1 focus:ring-orange-500';
@endphp

<div class="space-y-5">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">AI Asisten</h1>
            <p class="text-sm text-slate-500 mt-0.5">Atur provider AI, API key, model, batas pemakaian, akses per tenant, serta pantau usage dan log error.</p>
        </div>
        <span class="self-start md:self-auto inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-bold {{ $ai['setting']->isReady() ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
            <span class="w-2 h-2 rounded-full {{ $ai['setting']->isReady() ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
            {{ $ai['setting']->isReady() ? 'Aktif · '.ucfirst($ai['setting']->provider).' · '.$ai['setting']->activeModel() : 'Nonaktif / belum lengkap' }}
        </span>
    </div>

    @if (! $ai['setting']->isReady() && $ai['enabledTenantCount'] > 0)
        <div class="flex items-start gap-3 p-4 rounded-xl border border-amber-200 bg-amber-50 text-amber-800 text-xs">
            <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>
            <div>
                <div class="font-bold">Widget AI belum tampil di {{ $ai['enabledTenantCount'] }} tenant yang sudah diaktifkan.</div>
                <div>{{ ! $ai['setting']->is_enabled ? 'Nyalakan saklar "AI Nonaktif" menjadi "AI Aktif" lalu klik Simpan Pengaturan.' : 'Lengkapi API key dan model untuk provider aktif, lalu simpan.' }}</div>
            </div>
        </div>
    @endif

    <!-- Usage 30 hari -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
        @foreach ([
            ['Pertanyaan Hari Ini', number_format($ai['usage']['today'], 0, ',', '.'), 'text-slate-900'],
            ['Pertanyaan 30 Hari', number_format($ai['usage']['total'], 0, ',', '.'), 'text-slate-900'],
            ['Error 30 Hari', number_format($ai['usage']['errors'], 0, ',', '.'), 'text-rose-600'],
            ['Token Input 30 Hari', number_format($ai['usage']['input_tokens'], 0, ',', '.'), 'text-sky-600'],
            ['Token Output 30 Hari', number_format($ai['usage']['output_tokens'], 0, ',', '.'), 'text-violet-600'],
        ] as [$label, $value, $color])
            <div class="bg-white border border-slate-200/80 rounded-xl shadow-sm p-4">
                <div class="text-[11px] font-semibold text-slate-500">{{ $label }}</div>
                <div class="text-xl font-bold mt-1 {{ $color }}">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-5 gap-5">
        <!-- Pengaturan API -->
        <form wire:submit="saveAiSettings" class="xl:col-span-3 bg-white border border-slate-200/80 rounded-xl shadow-sm p-6 space-y-5 text-xs">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <div class="font-bold text-slate-900 text-sm">Pengaturan Provider & API Token</div>
                    <div class="text-slate-500">API key disimpan terenkripsi. Kosongkan kolom key bila tidak ingin menggantinya.</div>
                </div>
<button type="button" wire:click="$toggle('aiEnabled')" role="switch" aria-checked="{{ $aiEnabled ? 'true' : 'false' }}"
                        class="inline-flex items-center gap-2 shrink-0 px-3 py-2 rounded-xl border font-bold transition {{ $aiEnabled ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    <span class="relative inline-flex h-5 w-9 rounded-full transition {{ $aiEnabled ? 'bg-emerald-500' : 'bg-slate-300' }}">
                        <span class="absolute top-0.5 h-4 w-4 rounded-full bg-white shadow transition-all {{ $aiEnabled ? 'left-[18px]' : 'left-0.5' }}"></span>
                    </span>
                    {{ $aiEnabled ? 'AI Aktif' : 'AI Nonaktif' }}
                </button>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1.5">Provider Aktif</label>
                <div class="grid grid-cols-2 gap-2">
                    @foreach (['gemini' => ['Google Gemini', 'fa-brands fa-google'], 'claude' => ['Anthropic Claude', 'fa-solid fa-asterisk']] as $value => [$label, $icon])
                        <label class="flex items-center gap-2 px-3 py-2.5 border rounded-xl cursor-pointer transition {{ $aiProvider === $value ? 'border-orange-400 bg-orange-50 text-orange-700' : 'border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                            <input type="radio" wire:model.live="aiProvider" value="{{ $value }}" class="sr-only">
                            <i class="{{ $icon }}"></i><span class="font-bold">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            @foreach (['gemini' => ['Gemini', 'aiGeminiKey', 'aiGeminiModel', $ai['geminiKeyMask'], 'AIza...'], 'claude' => ['Claude', 'aiClaudeKey', 'aiClaudeModel', $ai['claudeKeyMask'], 'sk-ant-...']] as $provider => [$label, $keyProp, $modelProp, $mask, $hint])
                <div class="p-4 rounded-xl border {{ $aiProvider === $provider ? 'border-orange-200 bg-orange-50/30' : 'border-slate-200' }} space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-slate-800">{{ $label }}</span>
                        <span class="flex items-center gap-2 text-[11px] text-slate-500">
                            Key tersimpan: <span class="font-mono">{{ $mask }}</span>
                            @if ($mask !== 'Belum diisi')
                                <button type="button" wire:click="clearAiKey('{{ $provider }}')" wire:confirm="Hapus API key {{ $label }}?" class="text-rose-600 font-semibold hover:underline">Hapus</button>
                            @endif
                        </span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">API Key baru</label>
                            <input type="password" wire:model="{{ $keyProp }}" autocomplete="new-password" placeholder="{{ $hint }}" class="{{ $inputClass }} font-mono">
                            @error($keyProp) <div class="text-rose-600 text-[11px] mt-1">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Model</label>
                            <input type="text" wire:model="{{ $modelProp }}" list="ai-models-{{ $provider }}" placeholder="nama model" class="{{ $inputClass }} font-mono">
                            <datalist id="ai-models-{{ $provider }}">
                                @foreach ($ai['modelSuggestions'][$provider] as $model)
                                    <option value="{{ $model }}"></option>
                                @endforeach
                            </datalist>
                            @error($modelProp) <div class="text-rose-600 text-[11px] mt-1">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            @endforeach

            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nama Asisten</label>
                    <input type="text" wire:model="aiAssistantName" class="{{ $inputClass }}">
                    @error('aiAssistantName') <div class="text-rose-600 text-[11px] mt-1">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Maks Token Jawaban</label>
                    <input type="number" wire:model="aiMaxOutputTokens" min="128" max="16000" class="{{ $inputClass }}">
                    @error('aiMaxOutputTokens') <div class="text-rose-600 text-[11px] mt-1">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Temperature (0-1)</label>
                    <input type="number" step="0.05" wire:model="aiTemperature" min="0" max="1" class="{{ $inputClass }}">
                    @error('aiTemperature') <div class="text-rose-600 text-[11px] mt-1">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Batas / Tenant / Hari</label>
                    <input type="number" wire:model="aiDailyLimit" min="1" class="{{ $inputClass }}">
                    @error('aiDailyLimit') <div class="text-rose-600 text-[11px] mt-1">{{ $message }}</div> @enderror
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Instruksi Tambahan (opsional)</label>
                <textarea wire:model="aiExtraInstructions" rows="3" placeholder="Contoh: Selalu akhiri dengan satu saran singkat untuk meningkatkan penjualan." class="{{ $inputClass }}"></textarea>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 pt-1">
                <button type="button" wire:click="testAiConnection" wire:loading.attr="disabled" wire:target="testAiConnection"
                        class="px-4 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold transition disabled:opacity-60">
                    <i class="fa-solid fa-plug mr-1"></i>
                    <span wire:loading.remove wire:target="testAiConnection">Uji Koneksi</span>
                    <span wire:loading wire:target="testAiConnection">Menguji...</span>
                </button>
                <button type="submit" wire:loading.attr="disabled" class="px-5 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold transition disabled:opacity-60">
                    Simpan Pengaturan
                </button>
            </div>
        </form>

        <!-- Akses per tenant -->
        <div class="xl:col-span-2 bg-white border border-slate-200/80 rounded-xl shadow-sm p-6 space-y-4 text-xs">
            <div>
                <div class="font-bold text-slate-900 text-sm">Akses Tenant</div>
                <div class="text-slate-500">{{ $ai['enabledTenantCount'] }} tenant aktif. Asisten hanya membaca data milik tenant itu sendiri.</div>
            </div>
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[11px]"></i>
                <input type="text" wire:model.live.debounce.300ms="aiTenantSearch" placeholder="Cari tenant..." class="{{ $inputClass }} pl-8">
            </div>
            <div class="divide-y divide-slate-100 max-h-[460px] overflow-y-auto -mx-2">
                @forelse ($ai['tenants'] as $tn)
                    @php $tu = $ai['tenantUsage'][$tn->id] ?? null; @endphp
                    <div class="flex items-center justify-between gap-3 px-2 py-2.5" wire:key="ai-tenant-{{ $tn->id }}">
                        <div class="min-w-0">
                            <div class="font-semibold text-slate-800 truncate">{{ $tn->name }}</div>
                            <div class="text-[11px] text-slate-500">
                                {{ $tu ? number_format($tu->total, 0, ',', '.').' pertanyaan · '.number_format($tu->tokens, 0, ',', '.').' token (30 hari)' : 'Belum ada pemakaian' }}
                            </div>
                        </div>
                        <button type="button" wire:click="toggleTenantAi({{ $tn->id }})" role="switch" aria-checked="{{ $tn->aiAssistantEnabled() ? 'true' : 'false' }}"
                                class="relative inline-flex h-6 w-11 shrink-0 rounded-full transition {{ $tn->aiAssistantEnabled() ? 'bg-emerald-500' : 'bg-slate-200' }}">
                            <span class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all {{ $tn->aiAssistantEnabled() ? 'left-[22px]' : 'left-0.5' }}"></span>
                        </button>
                    </div>
                @empty
                    <div class="text-center text-slate-400 py-6">Tenant tidak ditemukan.</div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Log pemakaian & error -->
    <div class="bg-white border border-slate-200/80 rounded-xl shadow-sm text-xs">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 p-5 border-b border-slate-100">
            <div>
                <div class="font-bold text-slate-900 text-sm">Log Pemakaian & Error</div>
                <div class="text-slate-500">30 entri terbaru.</div>
            </div>
            <div class="flex items-center gap-1 bg-slate-100 p-1 rounded-xl self-start">
                @foreach (['all' => 'Semua', 'success' => 'Berhasil', 'error' => 'Error'] as $value => $label)
                    <button type="button" wire:click="$set('aiLogStatus', '{{ $value }}')"
                            class="px-3 py-1.5 rounded-lg font-bold transition {{ $aiLogStatus === $value ? 'bg-white text-orange-600 shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">{{ $label }}</button>
                @endforeach
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-slate-50 text-[11px] uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 whitespace-nowrap">Waktu</th>
                        <th class="px-5 py-3">Tenant / User</th>
                        <th class="px-5 py-3">Pertanyaan</th>
                        <th class="px-5 py-3 whitespace-nowrap">Provider / Model</th>
                        <th class="px-5 py-3 whitespace-nowrap text-right">Token</th>
                        <th class="px-5 py-3 whitespace-nowrap text-right">Durasi</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($ai['logs'] as $log)
                        <tr class="align-top" wire:key="ai-log-{{ $log->id }}">
                            <td class="px-5 py-3 whitespace-nowrap text-slate-500">{{ $log->created_at->format('d M Y H:i') }}</td>
                            <td class="px-5 py-3">
                                <div class="font-semibold text-slate-800">{{ $log->tenant->name ?? 'Platform' }}</div>
                                <div class="text-slate-500">{{ $log->user->name ?? '-' }}</div>
                            </td>
                            <td class="px-5 py-3 max-w-md">
                                <div class="text-slate-800">{{ str($log->question)->limit(120) }}</div>
                                @if ($log->tools_used)
                                    <div class="flex flex-wrap gap-1 mt-1">
                                        @foreach ($log->tools_used as $tool)
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 font-mono text-[10px]">{{ $tool }}</span>
                                        @endforeach
                                    </div>
                                @endif
                                @if ($log->error_message)
                                    <div class="mt-1 text-rose-600 font-mono text-[11px] break-all">{{ str($log->error_message)->limit(300) }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap text-slate-600">{{ ucfirst($log->provider) }}<div class="font-mono text-[11px] text-slate-400">{{ $log->model }}</div></td>
                            <td class="px-5 py-3 whitespace-nowrap text-right text-slate-600">{{ number_format($log->input_tokens + $log->output_tokens, 0, ',', '.') }}</td>
                            <td class="px-5 py-3 whitespace-nowrap text-right text-slate-600">{{ number_format($log->duration_ms / 1000, 1, ',', '.') }} dtk</td>
                            <td class="px-5 py-3">
                                <span class="px-2 py-0.5 rounded-full font-bold text-[11px] {{ $log->status === 'success' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $log->status === 'success' ? 'Berhasil' : 'Error' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-10 text-center text-slate-400">Belum ada log.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

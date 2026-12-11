{{-- Dropdown filter dengan kolom pencarian. Parameter: $model (nama properti Livewire), $options ([['value' => string, 'label' => string, 'meta' => ?string]]), $placeholder --}}
@php
    $currentValue = (string) (data_get($this, $model) ?? 'all');
    $wrapperWidth = $width ?? 'w-full sm:w-64';
@endphp

<div x-data="{
        open: false,
        search: '',
        panelStyle: '',
        toggle() {
            if (! this.open) {
                const rect = this.$refs.trigger.getBoundingClientRect();
                const width = Math.max(rect.width, 320);
                const left = Math.min(rect.left, window.innerWidth - width - 12);
                const spaceBelow = window.innerHeight - rect.bottom;
                const top = spaceBelow < 360 && rect.top > spaceBelow ? null : rect.bottom + 6;
                this.panelStyle = top === null
                    ? `left:${left}px;bottom:${window.innerHeight - rect.top + 6}px;width:${width}px`
                    : `left:${left}px;top:${top}px;width:${width}px`;
            }
            this.open = ! this.open;
        },
        value: @js($currentValue),
        options: @js(array_values($options)),
        get filtered() {
            const query = this.search.trim().toLowerCase();
            return query === '' ? this.options : this.options.filter(option => option.label.toLowerCase().includes(query));
        },
        get selected() {
            return this.options.find(option => option.value === this.value) ?? this.options[0];
        },
        choose(value) {
            this.value = value;
            this.open = false;
            this.search = '';
            $wire.$set('{{ $model }}', value);
        },
    }"
    @click.outside="open = false; search = ''"
    @keydown.escape.window="open = false; search = ''"
    @scroll.window="open = false"
    @resize.window="open = false"
    x-effect="if (open) $nextTick(() => $refs.searchInput?.focus())"
    class="relative {{ $wrapperWidth }}">
    <button type="button" x-ref="trigger" @click="toggle()"
            class="w-full flex items-center justify-between gap-2 bg-slate-50 hover:bg-white border border-slate-200 text-xs font-semibold text-slate-700 py-2 px-3 rounded-xl focus:outline-none focus:ring-1 focus:ring-orange-500 transition cursor-pointer">
        <span class="truncate" x-text="selected?.label ?? '{{ $placeholder }}'"></span>
        <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition" :class="open ? 'rotate-180' : ''"></i>
    </button>

    <div x-show="open" x-transition.opacity.duration.150ms x-cloak
         :style="panelStyle"
         class="fixed z-50 bg-white border border-slate-200 rounded-xl shadow-lg overflow-hidden">
        <div class="p-2 border-b border-slate-100">
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                <input x-ref="searchInput" x-model="search" type="text" placeholder="Cari..."
                       class="w-full bg-slate-50 border border-slate-200 rounded-lg py-1.5 pl-8 pr-3 text-xs text-slate-700 focus:outline-none focus:ring-1 focus:ring-orange-500">
            </div>
        </div>

        <ul class="max-h-80 overflow-y-auto py-1">
            <template x-for="option in filtered" :key="option.value">
                <li>
                    <button type="button" @click="choose(option.value)"
                            class="w-full flex items-center justify-between gap-3 px-3 py-2 text-left text-xs transition cursor-pointer hover:bg-orange-50"
                            :class="option.value === value ? 'bg-orange-50 text-orange-700 font-bold' : 'text-slate-700'">
                        <span class="min-w-0">
                            <span class="block truncate" x-text="option.label"></span>
                            <span x-show="option.meta" class="block text-[10px] font-medium text-slate-400" x-text="option.meta"></span>
                        </span>
                        <i x-show="option.value === value" class="fa-solid fa-check text-orange-500 text-[11px]"></i>
                    </button>
                </li>
            </template>
            <li x-show="filtered.length === 0" class="px-3 py-5 text-center text-xs text-slate-400">
                Tidak ada hasil untuk "<span x-text="search"></span>"
            </li>
        </ul>
    </div>
</div>

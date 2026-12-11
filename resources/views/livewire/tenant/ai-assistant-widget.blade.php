<div>
    @if ($visible)
        <div x-data="{
                open: false,
                scrollDown() { this.$nextTick(() => { const el = this.$refs.thread; if (el) el.scrollTop = el.scrollHeight; }); },
            }"
            @ai-answered.window="scrollDown()"
            class="fixed bottom-5 right-5 z-[60] flex flex-col items-end gap-3">

            <!-- Panel chat -->
            <div x-show="open" x-transition.origin.bottom.right x-cloak
                 class="w-[calc(100vw-2.5rem)] sm:w-[400px] h-[min(620px,calc(100vh-7rem))] bg-white border border-slate-200 rounded-2xl shadow-2xl flex flex-col overflow-hidden">
                <div class="flex items-center justify-between gap-3 px-4 py-3 bg-gradient-to-r from-orange-500 to-amber-500 text-white">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center shrink-0"><i class="fa-solid fa-robot"></i></div>
                        <div class="min-w-0">
                            <div class="font-bold text-sm truncate">{{ $assistantName }}</div>
                            <div class="text-[11px] text-white/85">Membaca data usaha Anda saja · sisa {{ $remaining }} pertanyaan hari ini</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-1 shrink-0">
                        <button type="button" wire:click="clearChat" title="Bersihkan percakapan" class="w-8 h-8 rounded-lg hover:bg-white/20 transition"><i class="fa-solid fa-rotate-left"></i></button>
                        <button type="button" @click="open = false" title="Tutup" class="w-8 h-8 rounded-lg hover:bg-white/20 transition"><i class="fa-solid fa-xmark"></i></button>
                    </div>
                </div>

                <div x-ref="thread" class="flex-1 overflow-y-auto px-4 py-4 space-y-3 bg-slate-50/60 text-sm">
                    @if (empty($messages))
                        <div class="text-center pt-2 pb-1">
                            <div class="w-12 h-12 mx-auto rounded-2xl bg-orange-100 text-orange-500 flex items-center justify-center text-lg"><i class="fa-solid fa-wand-magic-sparkles"></i></div>
                            <div class="font-bold text-slate-800 mt-2">Halo! Mau cek apa hari ini?</div>
                            <div class="text-xs text-slate-500 mt-0.5">Pilih topik atau ketik pertanyaan Anda.</div>
                        </div>
                    @endif

                    @foreach ($messages as $i => $message)
                        <div class="flex {{ $message['role'] === 'user' ? 'justify-end' : 'justify-start' }}" wire:key="ai-msg-{{ $i }}">
                            @if ($message['role'] === 'user')
                                <div class="max-w-[85%] px-3.5 py-2 rounded-2xl rounded-br-md bg-orange-500 text-white whitespace-pre-line">{{ $message['content'] }}</div>
                            @else
                                <div class="max-w-[90%] group">
                                    <div class="px-3.5 py-2.5 rounded-2xl rounded-bl-md bg-white border border-slate-200 text-slate-700 leading-relaxed [&_p]:mb-1.5 [&_p:last-child]:mb-0 [&_ul]:list-disc [&_ul]:pl-4 [&_ol]:list-decimal [&_ol]:pl-4 [&_strong]:text-slate-900 [&_table]:text-xs">
                                        {!! str($message['content'])->markdown(['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
                                    </div>
                                    <div class="flex items-center gap-2 mt-1 pl-1 text-[10px] text-slate-400">
                                        <span>{{ $message['at'] }}</span>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endforeach

                    <div wire:loading.flex wire:target="ask" class="justify-start">
                        <div class="px-3.5 py-2.5 rounded-2xl rounded-bl-md bg-white border border-slate-200 text-slate-400 text-xs flex items-center gap-2">
                            <i class="fa-solid fa-circle-notch fa-spin text-orange-500"></i> Membaca data usaha Anda...
                        </div>
                    </div>
                </div>

                <!-- Knowledge badges -->
                <div class="px-3 pt-2.5 pb-1 border-t border-slate-100 bg-white">
                    <div class="flex gap-1.5 overflow-x-auto pb-1.5 [scrollbar-width:thin]">
                        @foreach ($badges as $badge)
                            <button type="button" wire:click="ask(@js($badge['prompt']))" wire:loading.attr="disabled" title="{{ $badge['prompt'] }}"
                                    class="shrink-0 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border border-orange-200 bg-orange-50 text-orange-700 text-[11px] font-semibold hover:bg-orange-100 transition disabled:opacity-50">
                                <i class="{{ $badge['icon'] }} text-[10px]"></i>{{ $badge['label'] }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <form wire:submit="ask" class="flex items-center gap-2 px-3 pb-3 pt-1 bg-white">
                    <input type="text" wire:model="question" maxlength="1000" placeholder="Tanya omzet, laba, pegawai..."
                           class="flex-1 min-w-0 px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-1 focus:ring-orange-500 focus:bg-white">
                    <button type="submit" wire:loading.attr="disabled" wire:target="ask"
                            class="w-10 h-10 shrink-0 rounded-xl bg-orange-500 hover:bg-orange-600 text-white transition disabled:opacity-60">
                        <i class="fa-solid fa-paper-plane"></i>
                    </button>
                </form>
            </div>

            <!-- Tombol melayang -->
            <button type="button" @click="open = ! open; if (open) scrollDown()" title="{{ $assistantName }}"
                    class="w-14 h-14 rounded-2xl bg-gradient-to-br from-orange-500 to-amber-500 text-white shadow-lg shadow-orange-500/30 hover:scale-105 transition flex items-center justify-center text-xl">
                <i class="fa-solid" :class="open ? 'fa-xmark' : 'fa-robot'"></i>
            </button>
        </div>
    @endif
</div>

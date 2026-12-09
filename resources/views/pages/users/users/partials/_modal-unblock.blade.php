<div x-data="{ open: false }"
    x-init="setTimeout(() => open = true, 10)"
    @close-modal.window="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)">
    {{-- Memanggil komponen modal bawaan agar animasinya sama dengan modal lainnya --}}
    <x-ui.modal show="open" maxWidth="md">

        {{-- Modal Header --}}
        <div class="flex items-start sm:items-center justify-between gap-3 px-4 sm:px-6 py-4 border-b border-border bg-slate-50/50 shrink-0">
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="size-10 sm:size-12 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 shadow-sm">
                    <i data-lucide="lock-open" class="size-5 sm:size-6"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="font-bold text-foreground text-base sm:text-lg leading-tight truncate">Buka Blokir Login</h3>
                    <p class="text-xs sm:text-sm text-secondary mt-0.5 truncate">
                        {{ $user->staff->name ?? $user->username }}
                    </p>
                </div>
            </div>

            {{-- Tombol Silang (X) --}}
            <button type="button" @click="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)"
                class="size-8 sm:size-9 flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-error/10 hover:text-error hover:border-error/30 transition-colors cursor-pointer shrink-0">
                <i data-lucide="x" class="size-4 pointer-events-none"></i>
            </button>
        </div>

        {{-- Form HTMX --}}
        <form id="unblock-form" novalidate
            hx-post="{{ route('users.users.unblock', $user->id) }}"
            hx-target="#users-container"
            hx-swap="outerHTML"
            x-data="{ saving: false }"
            @htmx:before-request="saving = true"
            @htmx:after-request="saving = false"
            class="flex flex-col flex-1 min-h-0">
            @csrf
            @method('PATCH')

            <div x-data="{ showUI: false }" x-init="setTimeout(() => showUI = true, 50)" class="block p-4 sm:p-7 overflow-y-auto max-h-[calc(100vh-10rem)] sm:max-h-[70vh]">
                <div class="space-y-5">

                    {{-- Intro --}}
                    <div class="transform motion-safe:transition-all motion-safe:duration-500 motion-safe:ease-out"
                        :class="showUI ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-2'">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-primary/70">
                                Buka Blokir
                            </p>
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-border bg-white px-2.5 py-1 text-[10px] font-mono text-secondary shadow-sm">
                                <i data-lucide="user-round" class="size-3 text-primary/60"></i>
                                {{ $user->username }}
                            </span>
                        </div>

                        @if ($isBlocked)
                        <p class="mt-2 text-[13px] leading-relaxed text-secondary">
                            Akun ini diblokir sementara karena terlalu banyak percobaan masuk yang gagal.
                            Setelah blokir dibuka, pengguna dapat langsung masuk kembali.
                        </p>
                        @else
                        <p class="mt-2 text-[13px] leading-relaxed text-secondary">
                            Akun ini sedang tidak diblokir. Melanjutkan hanya akan mengosongkan hitungan percobaan masuk yang gagal.
                        </p>
                        @endif
                    </div>

                    {{-- Catatan dampak --}}
                    <div class="flex gap-3 rounded-r-xl border-l-2 border-amber-400/70 bg-amber-50/60 px-4 py-3.5 transform motion-safe:transition-all motion-safe:duration-500 motion-safe:ease-out motion-safe:delay-100"
                        :class="showUI ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-2'">
                        <i data-lucide="info" class="size-4 text-amber-600 shrink-0 mt-0.5"></i>
                        <p class="text-xs leading-relaxed text-secondary">
                            <span class="font-semibold text-foreground">Blokir jaringan (IP) juga ikut dibuka</span>
                            bila akun ini terkunci dari IP yang sama, sehingga pengguna lain di jaringan tersebut ikut dapat masuk kembali.
                        </p>
                    </div>

                </div>
            </div>

            {{-- Footer Modal --}}
            <div class="px-4 sm:px-6 py-4 border-t border-border bg-slate-50/50 flex flex-col-reverse sm:flex-row items-center justify-end gap-2.5 sm:gap-2 shrink-0">

                {{-- Tombol Batal --}}
                <button type="button" @click="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)"
                    class="w-full sm:w-auto flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl border border-border bg-white text-secondary text-sm font-semibold hover:bg-muted hover:border-gray-300 transition-all cursor-pointer">
                    <i data-lucide="undo-2" class="size-4"></i>
                    <span>Batal</span>
                </button>

                {{-- Tombol Buka Blokir --}}
                <button type="submit" :disabled="saving"
                    class="w-full sm:w-auto flex items-center justify-center min-w-[140px] px-5 py-2.5 rounded-xl bg-primary text-white text-sm font-semibold hover:bg-primary/90 shadow-sm shadow-primary/30 transition-all cursor-pointer disabled:opacity-70 disabled:cursor-not-allowed">

                    <div x-show="!saving" class="flex items-center gap-1.5">
                        <i data-lucide="lock-open" class="size-4"></i>
                        <span>Buka Blokir</span>
                    </div>

                    <div x-show="saving" x-cloak class="flex items-center gap-1.5">
                        <i data-lucide="loader-2" stroke-width="3" class="size-4 animate-spin"></i>
                        <span>Memproses...</span>
                    </div>
                </button>
            </div>
        </form>
    </x-ui.modal>

    <script>
        if (typeof lucide !== 'undefined') lucide.createIcons();
    </script>
</div>

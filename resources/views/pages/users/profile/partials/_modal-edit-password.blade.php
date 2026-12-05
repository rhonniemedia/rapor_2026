<div x-data="{ open: false }"
    x-init="setTimeout(() => open = true, 10)"
    @close-modal.window="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)">

    <x-ui.modal show="open" maxWidth="md">
        {{-- Header --}}
        <div class="flex items-start sm:items-center justify-between gap-3 px-4 sm:px-6 py-4 border-b border-border bg-slate-50/50 shrink-0">
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="size-10 sm:size-12 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 shadow-sm">
                    <i data-lucide="key-round" class="size-5 sm:size-6"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="font-bold text-foreground text-base sm:text-lg leading-tight truncate">Ubah Kata Sandi</h3>
                    <p class="text-xs sm:text-sm text-secondary mt-0.5 truncate">Pastikan akun Anda memakai sandi yang kuat.</p>
                </div>
            </div>

            <button type="button" @click="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)"
                class="size-8 sm:size-9 flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-error/10 hover:text-error hover:border-error/30 transition-colors cursor-pointer shrink-0">
                <i data-lucide="x" class="size-4 pointer-events-none"></i>
            </button>
        </div>

        {{-- Form --}}
        <form id="edit-password-form"
            hx-post="{{ route('users.profile.update-password') }}"
            hx-target="#modal-container"
            hx-swap="innerHTML"
            novalidate
            x-data="{ saving: false, showOld: false, showNew: false, showConfirm: false }"
            @htmx:before-request="saving = true"
            @htmx:after-request="saving = false"
            class="flex flex-col flex-1 min-h-0">
            @csrf
            @method('PUT')

            <div class="block p-4 sm:p-7 overflow-y-auto max-h-[calc(100vh-10rem)] sm:max-h-[70vh]">
                <div class="grid grid-cols-1 gap-4 sm:gap-5">

                    <div class="rounded-xl border border-border bg-slate-50/60 px-3.5 py-3 flex gap-3">
                        <i data-lucide="shield-check" class="size-4 text-primary/70 shrink-0 mt-0.5"></i>
                        <p class="text-xs leading-relaxed text-secondary">
                            Gunakan minimal 8 karakter dengan kombinasi huruf dan angka. Kata sandi berlaku di semua aplikasi yang memakai akun ini.
                        </p>
                    </div>

                    {{-- Kata sandi saat ini --}}
                    <div>
                        <label class="block text-sm font-medium text-foreground mb-1.5">Kata Sandi Saat Ini <span class="text-error">*</span></label>
                        <div class="relative">
                            <input :type="showOld ? 'text' : 'password'" name="current_password" autocomplete="current-password"
                                placeholder="Masukkan sandi saat ini"
                                class="w-full rounded-xl border {{ $errors->has('current_password') ? 'border-error' : 'border-border' }} px-3.5 py-2.5 pr-10 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary">
                            <button type="button" @click="showOld = !showOld" tabindex="-1"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-secondary hover:text-foreground transition-colors cursor-pointer">
                                <i data-lucide="eye" x-show="!showOld" class="size-4"></i>
                                <i data-lucide="eye-off" x-show="showOld" x-cloak class="size-4"></i>
                            </button>
                        </div>
                        @error('current_password') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                    </div>

                    {{-- Kata sandi baru --}}
                    <div>
                        <label class="block text-sm font-medium text-foreground mb-1.5">Kata Sandi Baru <span class="text-error">*</span></label>
                        <div class="relative">
                            <input :type="showNew ? 'text' : 'password'" name="new_password" autocomplete="new-password"
                                placeholder="Minimal 8 karakter"
                                class="w-full rounded-xl border {{ $errors->has('new_password') ? 'border-error' : 'border-border' }} px-3.5 py-2.5 pr-10 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary">
                            <button type="button" @click="showNew = !showNew" tabindex="-1"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-secondary hover:text-foreground transition-colors cursor-pointer">
                                <i data-lucide="eye" x-show="!showNew" class="size-4"></i>
                                <i data-lucide="eye-off" x-show="showNew" x-cloak class="size-4"></i>
                            </button>
                        </div>
                        @error('new_password') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                    </div>

                    {{-- Konfirmasi --}}
                    <div>
                        <label class="block text-sm font-medium text-foreground mb-1.5">Konfirmasi Kata Sandi Baru <span class="text-error">*</span></label>
                        <div class="relative">
                            <input :type="showConfirm ? 'text' : 'password'" name="new_password_confirmation" autocomplete="new-password"
                                placeholder="Ketik ulang sandi baru"
                                class="w-full rounded-xl border border-border px-3.5 py-2.5 pr-10 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary">
                            <button type="button" @click="showConfirm = !showConfirm" tabindex="-1"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-secondary hover:text-foreground transition-colors cursor-pointer">
                                <i data-lucide="eye" x-show="!showConfirm" class="size-4"></i>
                                <i data-lucide="eye-off" x-show="showConfirm" x-cloak class="size-4"></i>
                            </button>
                        </div>
                    </div>

                </div>
            </div>

            {{-- Footer --}}
            <div class="px-4 sm:px-6 py-4 border-t border-border bg-slate-50/50 flex flex-col-reverse sm:flex-row items-center justify-end gap-2.5 sm:gap-2 shrink-0">
                <button type="button" @click="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)"
                    class="w-full sm:w-auto flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl border border-border bg-white text-secondary text-sm font-semibold hover:bg-muted hover:border-gray-300 transition-all cursor-pointer">
                    <i data-lucide="undo-2" class="size-4"></i>
                    <span>Batal</span>
                </button>
                <button type="submit" :disabled="saving"
                    class="w-full sm:w-auto flex items-center justify-center min-w-[140px] px-5 py-2.5 rounded-xl bg-primary text-white text-sm font-semibold hover:bg-primary/90 shadow-sm shadow-primary/30 transition-all cursor-pointer disabled:opacity-70 disabled:cursor-not-allowed">
                    <div x-show="!saving" class="flex items-center gap-1.5">
                        <i data-lucide="save" class="size-4"></i>
                        <span>Perbarui Sandi</span>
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

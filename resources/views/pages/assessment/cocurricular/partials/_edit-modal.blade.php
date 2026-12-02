@php
$predicateOptions = [
['value' => 'A', 'label' => 'A — Mahir'],
['value' => 'B', 'label' => 'B — Cakap'],
['value' => 'C', 'label' => 'C — Berkembang'],
];
@endphp

<div x-data="{ open: false, saving: false }"
    x-init="setTimeout(() => open = true, 10)"
    @close-modal.window="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)">

    <x-ui.modal show="open" maxWidth="lg">
        <div class="flex items-start sm:items-center justify-between gap-3 px-4 sm:px-6 py-4 border-b border-border bg-slate-50/50 shrink-0">
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="size-10 sm:size-12 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 shadow-sm">
                    <i data-lucide="square-pen" class="size-5 sm:size-6"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="font-bold text-foreground text-base sm:text-lg leading-tight truncate">
                        Edit Capaian Kokurikuler
                    </h3>
                    <p class="text-xs sm:text-sm text-secondary mt-0.5 truncate">
                        {{ $cocurricular->student?->name ?? 'Siswa' }}
                    </p>
                </div>
            </div>

            <button type="button" @click="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)"
                class="size-8 sm:size-9 flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-error/10 hover:text-error hover:border-error/30 transition-colors cursor-pointer shrink-0">
                <i data-lucide="x" class="size-4 pointer-events-none"></i>
            </button>
        </div>

        <form hx-put="{{ route('assessment.cocurricular.update', $cocurricular->id) }}"
            hx-target="#cocurricular-workspace"
            hx-select="#cocurricular-workspace"
            hx-swap="outerHTML"
            @htmx:before-request="saving = true"
            @htmx:after-request="saving = false"
            class="flex flex-col flex-1 min-h-0">
            @csrf
            @method('PUT')
            <input type="hidden" name="class_group_id" value="{{ $classGroup->id }}">

            <div class="block p-4 sm:p-6 overflow-y-auto max-h-[calc(100vh-10rem)] sm:max-h-[70vh] space-y-4 sm:space-y-5">
                <div>
                    <label class="block text-sm font-medium text-foreground mb-1.5">
                        Predikat <span class="text-error">*</span>
                    </label>
                    <x-ui.select
                        name="predicate"
                        :options="$predicateOptions"
                        :value="(string) $cocurricular->predicate"
                        placeholder="-- Pilih Predikat --" />
                </div>

                <div>
                    <label for="cocurricular_achievement" class="block text-sm font-medium text-foreground mb-1.5">
                        Deskripsi Capaian Kokurikuler
                    </label>
                    <textarea
                        id="cocurricular_achievement"
                        name="achievement"
                        rows="5"
                        placeholder="Tuliskan atau sesuaikan deskripsi capaian kokurikuler siswa..."
                        class="w-full rounded-xl border border-border bg-white px-3.5 py-2.5 text-sm text-foreground focus:ring-2 focus:ring-primary/20 focus:border-primary focus:outline-none transition-all">{{ old('achievement', $cocurricular->achievement) }}</textarea>
                </div>
            </div>

            <div class="px-4 sm:px-6 py-4 border-t border-border bg-slate-50/50 flex flex-col-reverse sm:flex-row items-center justify-end gap-2.5 sm:gap-2 shrink-0">
                <button type="button" @click="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)"
                    class="w-full sm:w-auto flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl border border-border bg-white text-secondary text-sm font-semibold hover:bg-muted hover:border-gray-300 transition-all cursor-pointer">
                    <i data-lucide="undo-2" class="size-4"></i>
                    <span>Batal</span>
                </button>

                <button type="submit"
                    :disabled="saving"
                    class="w-full sm:w-auto flex items-center justify-center min-w-[140px] px-5 py-2.5 rounded-xl bg-primary text-white text-sm font-semibold hover:bg-primary/90 shadow-sm shadow-primary/30 transition-all cursor-pointer disabled:opacity-70 disabled:cursor-not-allowed">
                    <div x-show="!saving" class="flex items-center gap-1.5">
                        <i data-lucide="save" class="size-4"></i>
                        <span>Simpan Perubahan</span>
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
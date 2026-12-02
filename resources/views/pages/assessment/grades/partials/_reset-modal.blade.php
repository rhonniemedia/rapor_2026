<div x-data="{ open: false, resetting: false }"
    x-init="setTimeout(() => open = true, 10)"
    @close-modal.window="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)">

    <x-ui.modal show="open" maxWidth="md">
        <div class="px-4 sm:px-6 py-6 text-center">
            <div class="mx-auto size-14 rounded-full bg-red-100 text-red-600 flex items-center justify-center">
                <i data-lucide="rotate-ccw" class="size-7"></i>
            </div>

            <h3 class="mt-4 font-bold text-foreground text-lg">
                Reset Seluruh Nilai Akhir?
            </h3>
            <p class="mt-1 text-sm font-semibold text-foreground">
                {{ $assignment->subject?->name ?? '-' }}
            </p>
            <p class="mt-1 text-xs font-medium text-secondary">
                {{ $assignment->classGroup?->name ?: ('Kelas ' . $assignment->classGroup?->grade_level) }} &bull; {{ $scoredCount }} nilai tersimpan
            </p>

            <p class="mt-3 text-sm text-secondary leading-relaxed">
                Seluruh nilai akhir dan deskripsi capaian kompetensi yang sudah tersimpan pada mata pelajaran ini akan dihapus.
            </p>
        </div>

        <div class="px-4 sm:px-6 py-4 border-t border-border bg-slate-50/50 flex flex-col-reverse sm:flex-row items-center justify-end gap-2.5 sm:gap-2 shrink-0">
            <button type="button"
                @click="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)"
                class="w-full sm:w-auto flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl border border-border bg-white text-secondary text-sm font-semibold hover:bg-muted transition-all cursor-pointer">
                <i data-lucide="undo-2" class="size-4"></i>
                <span>Batal</span>
            </button>

            <button type="button"
                hx-post="{{ route('assessment.grades.reset') }}"
                hx-vals='@json(["class_group_id" => $classGroupId, "teaching_assignment_id" => $teachingAssignmentId])'
                hx-target="#grades-workspace"
                hx-select="#grades-workspace"
                hx-swap="outerHTML"
                hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}'
                :disabled="resetting"
                @htmx:before-request="resetting = true"
                @htmx:after-request="resetting = false"
                class="w-full sm:w-auto flex items-center justify-center gap-1.5 min-w-[140px] px-5 py-2.5 rounded-xl bg-red-600 text-white text-sm font-semibold hover:bg-red-700 shadow-sm transition-all cursor-pointer disabled:opacity-70 disabled:cursor-not-allowed">
                <i data-lucide="rotate-ccw" class="size-4" x-show="!resetting"></i>
                <i data-lucide="loader-2" stroke-width="3" class="size-4 animate-spin" x-show="resetting" x-cloak></i>
                <span>Ya, Reset</span>
            </button>
        </div>
    </x-ui.modal>

    <script>
        if (typeof lucide !== 'undefined') lucide.createIcons();
    </script>
</div>
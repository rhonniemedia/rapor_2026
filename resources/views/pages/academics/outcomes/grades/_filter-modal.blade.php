@php
$subjectSelectOptions = collect($subjectOptions ?? [])
->prepend(['value' => '', 'label' => 'Semua mata pelajaran'])
->values()
->all();

$gradeLevelSelectOptions = collect($gradeLevelOptions ?? [])
->prepend(['value' => '', 'label' => 'Semua tingkat'])
->values()
->all();
@endphp

<x-ui.modal show="gradeFilterModalOpen" maxWidth="md">
    <div class="flex items-center justify-between px-4 sm:px-6 py-4 border-b border-border shrink-0 bg-gray-50/50">
        <div class="flex items-center gap-3 min-w-0">
            <div class="size-9 rounded-xl bg-primary/10 flex items-center justify-center shrink-0">
                <i data-lucide="filter" class="size-4 text-primary"></i>
            </div>
            <div>
                <h3 class="font-bold text-foreground text-base sm:text-lg">Filter Capaian Nilai</h3>
                <p class="text-[11px] sm:text-xs text-secondary mt-0.5">Persempit daftar template capaian nilai</p>
            </div>
        </div>
        <button type="button" @click="gradeFilterModalOpen = false"
            class="size-8 rounded-lg border border-border flex items-center justify-center hover:bg-muted transition-colors cursor-pointer shrink-0">
            <i data-lucide="x" class="size-4 text-secondary"></i>
        </button>
    </div>

    <form id="grade-filter-form"
        hx-get="{{ route('academics.outcomes.index') }}"
        hx-target="#grade-outcomes-container" hx-select="#grade-outcomes-container" hx-swap="outerHTML"
        hx-include="[name=grade_search], [name=cocurricular_search], [name=extracurricular_search]"
        hx-push-url="true"
        @htmx:after-request="gradeFilterModalOpen = false"
        class="flex flex-col flex-1 overflow-hidden">

        <div class="flex-1 overflow-y-auto p-4 sm:p-6 space-y-4">
            <div>
                <label class="block text-sm text-foreground mb-2 font-medium">Mata Pelajaran</label>
                <x-ui.select
                    name="filter_subject"
                    :options="$subjectSelectOptions"
                    :value="$filterSubject ?? ''"
                    placeholder="Semua mata pelajaran" />
            </div>

            <div>
                <label class="block text-sm text-foreground mb-2 font-medium">Tingkat</label>
                <x-ui.select
                    name="filter_grade_level"
                    :options="$gradeLevelSelectOptions"
                    :value="$filterGradeLevel ?? ''"
                    placeholder="Semua tingkat" />
            </div>
        </div>

        <div class="px-4 sm:px-6 py-4 border-t border-border bg-gray-50/50 flex flex-col-reverse sm:flex-row items-center sm:justify-end shrink-0 gap-3">
            <button type="button"
                @click="
                    const form = $el.closest('form');
                    $dispatch('reset-filters');
                    form.querySelectorAll('[name=filter_subject], [name=filter_grade_level]').forEach(input => input.value = '');
                    $nextTick(() => form.requestSubmit());
                "
                class="flex items-center justify-center gap-1.5 w-full sm:w-auto px-4 py-2.5 rounded-xl border border-border bg-white text-secondary text-sm font-semibold hover:bg-muted hover:text-foreground transition-all cursor-pointer">
                <i data-lucide="rotate-ccw" class="size-3.5"></i>
                Reset Filter
            </button>
            <button type="submit"
                class="flex items-center justify-center gap-1.5 w-full sm:w-auto px-5 py-2.5 bg-primary text-white text-sm font-bold rounded-xl hover:bg-primary/90 transition-all shadow-sm shadow-primary/30 cursor-pointer">
                <i data-lucide="check" class="size-4"></i>
                Terapkan Filter
            </button>
        </div>
    </form>
</x-ui.modal>
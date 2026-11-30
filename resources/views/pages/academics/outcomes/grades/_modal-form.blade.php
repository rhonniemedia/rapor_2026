@php
$item = $gradeOutcome ?? new \App\Models\Rapor\GradeOutcome();
$isEdit = $item->exists;
$modalTitle = $isEdit ? 'Edit Template Nilai' : 'Tambah Template Nilai';
$actionUrl = $isEdit
? route('academics.outcomes.grades.update', $item->id)
: route('academics.outcomes.grades.store');

$subjectIdValue = old('subject_id', $item->subject_id ?? '');
$gradeLevelValue = old('grade_level', $item->grade_level ?? '');
$templates = old('templates', $templatesPayload ?? \App\Models\Rapor\GradeOutcome::defaultTemplatesPayload());

$predicateStyles = [
'A' => ['badge' => 'bg-emerald-100 text-emerald-700 border-emerald-200', 'label' => 'Sangat Baik'],
'B' => ['badge' => 'bg-blue-100 text-blue-700 border-blue-200', 'label' => 'Baik'],
'C' => ['badge' => 'bg-amber-100 text-amber-700 border-amber-200', 'label' => 'Cukup'],
'D' => ['badge' => 'bg-red-100 text-red-700 border-red-200', 'label' => 'Perlu Bimbingan'],
];
@endphp

<div x-data="{ open: false }"
    x-init="setTimeout(() => open = true, 10)"
    @close-modal.window="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)">

    <x-ui.modal show="open" maxWidth="3xl">
        {{-- Header --}}
        <div class="flex items-start sm:items-center justify-between gap-3 px-4 sm:px-6 py-4 border-b border-border bg-slate-50/50 shrink-0">
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="size-10 sm:size-11 rounded-full {{ $isEdit ? 'bg-blue-100 text-blue-700' : 'bg-emerald-100 text-emerald-700' }} flex items-center justify-center shrink-0 shadow-sm">
                    <i data-lucide="{{ $isEdit ? 'file-pen-line' : 'award' }}" class="size-5"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="font-bold text-foreground text-base sm:text-lg leading-tight truncate">{{ $modalTitle }}</h3>
                    <p class="text-xs sm:text-sm text-secondary mt-0.5 truncate">
                        Semester: <span class="font-semibold text-foreground">{{ ($isEdit ? $item->semester?->label : null) ?? $currentAcademicPeriod?->label ?? '-' }}</span>
                    </p>
                </div>
            </div>

            <button type="button" @click="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)"
                class="size-8 sm:size-9 flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-error/10 hover:text-error hover:border-error/30 transition-colors cursor-pointer shrink-0">
                <i data-lucide="x" class="size-4 pointer-events-none"></i>
            </button>
        </div>

        {{-- Form --}}
        <form id="grade-outcome-form"
            hx-post="{{ $actionUrl }}"
            hx-target="#grade-outcomes-container"
            hx-swap="outerHTML"
            novalidate
            x-data="{ saving: false }"
            @htmx:before-request="saving = true"
            @htmx:after-request="saving = false"
            class="flex flex-col flex-1 min-h-0">
            @csrf
            @if ($isEdit)
            @method('PUT')
            @endif

            <div class="block p-4 sm:p-6 overflow-y-auto max-h-[calc(100vh-10rem)] sm:max-h-[75vh] space-y-5">

                {{-- Mata Pelajaran & Tingkat Kelas --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-foreground mb-1.5">Mata Pelajaran <span class="text-error">*</span></label>
                        @if ($isEdit)
                        <input type="hidden" name="subject_id" value="{{ $subjectIdValue }}">
                        <div class="w-full rounded-xl border border-border bg-slate-100/80 px-3.5 py-2.5 text-sm font-medium text-secondary">
                            {{ $item->subject?->name ?? '-' }} ({{ $item->subject?->code ?? '-' }})
                        </div>
                        @else
                        <x-ui.select
                            name="subject_id"
                            :options="$subjectOptions ?? []"
                            :value="(string) $subjectIdValue"
                            placeholder="-- Pilih Mata Pelajaran --" />
                        @endif
                        @error('subject_id')
                        <p class="text-xs text-error mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-foreground mb-1.5">Tingkat Kelas <span class="text-error">*</span></label>
                        @if ($isEdit)
                        <input type="hidden" name="grade_level" value="{{ $gradeLevelValue }}">
                        <div class="w-full rounded-xl border border-border bg-slate-100/80 px-3.5 py-2.5 text-sm font-medium text-secondary">
                            {{ collect($gradeLevels ?? [])->firstWhere('value', (string) $gradeLevelValue)['label'] ?? ('Kelas ' . $gradeLevelValue) }}
                        </div>
                        @else
                        <x-ui.select
                            name="grade_level"
                            :options="$gradeLevels ?? \App\Models\Rapor\GradeOutcome::GRADE_LEVELS"
                            :value="(string) $gradeLevelValue"
                            placeholder="-- Pilih Tingkat --" />
                        @endif
                        @error('grade_level')
                        <p class="text-xs text-error mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Kartu Predikat A, B, C, D --}}
                <div class="pt-3 border-t border-border space-y-3.5">
                    @foreach (\App\Models\Rapor\GradeOutcome::PREDICATES as $predikat)
                    @php
                    $row = $templates[$predikat] ?? [];
                    $style = $predicateStyles[$predikat];
                    @endphp
                    <div class="rounded-2xl border border-border bg-slate-50/40 overflow-hidden">
                        <div class="flex items-center justify-between px-4 py-2.5 bg-slate-100/70 border-b border-border">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center justify-center size-6 rounded-md border text-xs font-bold {{ $style['badge'] }}">
                                    {{ $predikat }}
                                </span>
                                <span class="text-sm font-bold text-foreground">Predikat {{ $predikat }}</span>
                            </div>
                            <span class="text-xs font-medium text-secondary">{{ $style['label'] }}</span>
                        </div>

                        <div class="p-4 space-y-3.5 bg-white">
                            <div class="grid grid-cols-2 gap-3 sm:gap-4">
                                <div>
                                    <label class="block text-xs sm:text-sm font-medium text-foreground mb-1">Rentang Min <span class="text-error">*</span></label>
                                    <input type="number"
                                        name="templates[{{ $predikat }}][min_range]"
                                        value="{{ $row['min_range'] ?? '' }}"
                                        min="0" max="100"
                                        class="w-full rounded-xl border {{ $errors->has("templates.{$predikat}.min_range") ? 'border-error' : 'border-border' }} px-3.5 py-2 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary">
                                    @error("templates.{$predikat}.min_range")
                                    <p class="text-xs text-error mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block text-xs sm:text-sm font-medium text-foreground mb-1">Rentang Max <span class="text-error">*</span></label>
                                    <input type="number"
                                        name="templates[{{ $predikat }}][max_range]"
                                        value="{{ $row['max_range'] ?? '' }}"
                                        min="0" max="100"
                                        class="w-full rounded-xl border {{ $errors->has("templates.{$predikat}.max_range") ? 'border-error' : 'border-border' }} px-3.5 py-2 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary">
                                    @error("templates.{$predikat}.max_range")
                                    <p class="text-xs text-error mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs sm:text-sm font-medium text-foreground mb-1">Deskripsi Capaian <span class="text-error">*</span></label>
                                <textarea name="templates[{{ $predikat }}][description]"
                                    rows="3"
                                    maxlength="2000"
                                    placeholder="Tuliskan deskripsi capaian untuk predikat {{ $predikat }}..."
                                    class="w-full rounded-xl border {{ $errors->has("templates.{$predikat}.description") ? 'border-error' : 'border-border' }} px-3.5 py-2 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary">{{ $row['description'] ?? '' }}</textarea>
                                @error("templates.{$predikat}.description")
                                <p class="text-xs text-error mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- Footer --}}
            <div class="px-4 sm:px-6 py-3.5 border-t border-border bg-slate-50/50 flex flex-col-reverse sm:flex-row items-center justify-end gap-2.5 sm:gap-2 shrink-0">
                <button type="button" @click="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)"
                    class="w-full sm:w-auto flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl border border-border bg-white text-secondary text-sm font-semibold hover:bg-muted hover:border-gray-300 transition-all cursor-pointer">
                    <i data-lucide="undo-2" class="size-4"></i>
                    <span>Batal</span>
                </button>
                <button type="submit" :disabled="saving"
                    class="w-full sm:w-auto flex items-center justify-center min-w-[140px] px-5 py-2.5 rounded-xl bg-primary text-white text-sm font-semibold hover:bg-primary/90 shadow-sm shadow-primary/30 transition-all cursor-pointer disabled:opacity-70 disabled:cursor-not-allowed">
                    <div x-show="!saving" class="flex items-center gap-1.5">
                        <i data-lucide="save" class="size-4"></i>
                        <span>Simpan Data</span>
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
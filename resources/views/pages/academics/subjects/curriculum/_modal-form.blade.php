@php
$item = $curriculumSubject ?? new \App\Models\Rapor\CurriculumSubject([
'grade_level' => \App\Models\Rapor\CurriculumSubject::GRADE_10,
'type' => \App\Models\Rapor\CurriculumSubject::TYPE_REQUIRED,
'sort_order' => 1,
]);
$isEdit = $item->exists;
$modalTitle = $isEdit ? 'Edit Struktur Kurikulum' : 'Tambah Struktur Kurikulum';
$actionUrl = $isEdit
? route('academics.subjects.curriculum-subjects.update', $item->id)
: route('academics.subjects.curriculum-subjects.store');

$curriculumIdValue = old('curriculum_id', $item->curriculum_id ?? '');
$subjectIdValue = old('subject_id', $item->subject_id ?? '');
$concentrationIdValue = old('concentration_id', $item->concentration_id ?? '');
$concentrationIdsValue = collect((array) old('concentration_ids', $selectedConcentrationIds ?? []))->map(fn($v) => (string) $v)->values()->all();
$groupIdValue = old('subject_group_id', $item->subject_group_id ?? '');
$gradeLevelValue = old('grade_level', $selectedGradeLevel ?? $item->grade_level ?? \App\Models\Rapor\CurriculumSubject::GRADE_10);
$typeValue = old('type', $item->type ?? \App\Models\Rapor\CurriculumSubject::TYPE_REQUIRED);
$sortOrderValue = old('sort_order', $item->sort_order ?? 1);

$concentrationSelectOptions = collect($concentrationOptions ?? [])
->prepend(['value' => '', 'label' => '-- Semua Jurusan (Umum) --'])
->values()
->all();

$groupSelectOptions = collect($groupOptions ?? [])
->prepend(['value' => '', 'label' => '-- Tanpa Kelompok --'])
->values()
->all();

$allConcentrationIds = collect($concentrationOptions ?? [])->pluck('value')->values()->all();

// Tambah data boleh memilih "Semua Tingkat" (dibuat satu baris per tingkat 10/11/12).
// Saat edit, satu record = satu tingkat, jadi opsi ini tidak ditampilkan.
$gradeSelectOptions = collect($gradeOptions ?? []);
if (! $isEdit) {
$gradeSelectOptions = $gradeSelectOptions->prepend(['value' => 'all', 'label' => 'Semua Tingkat (10, 11, 12)']);
}
$gradeSelectOptions = $gradeSelectOptions->values()->all();
@endphp

<div x-data="{ open: false }"
    x-init="setTimeout(() => open = true, 10)"
    @close-modal.window="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)">

    <x-ui.modal show="open" maxWidth="2xl">
        {{-- Header --}}
        <div class="flex items-start sm:items-center justify-between gap-3 px-4 sm:px-6 py-4 border-b border-border bg-slate-50/50 shrink-0">
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="size-10 sm:size-12 rounded-full {{ $isEdit ? 'bg-blue-100 text-blue-700' : 'bg-emerald-100 text-emerald-700' }} flex items-center justify-center shrink-0 shadow-sm">
                    <i data-lucide="{{ $isEdit ? 'file-pen-line' : 'swatch-book' }}" class="size-5 sm:size-6"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="font-bold text-foreground text-base sm:text-lg leading-tight truncate">{{ $modalTitle }}</h3>
                    <p class="text-xs sm:text-sm text-secondary mt-0.5 truncate">
                        Pemetaan mata pelajaran berdasarkan kurikulum, tingkat, dan jurusan
                    </p>
                </div>
            </div>

            <button type="button" @click="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)"
                class="size-8 sm:size-9 flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-error/10 hover:text-error hover:border-error/30 transition-colors cursor-pointer shrink-0">
                <i data-lucide="x" class="size-4 pointer-events-none"></i>
            </button>
        </div>

        {{-- Form --}}
        <form id="curriculum-subject-form"
            hx-post="{{ $actionUrl }}"
            hx-target="#curriculum-subjects-container"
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

            <div class="block p-4 sm:p-7 overflow-y-auto max-h-[calc(100vh-10rem)] sm:max-h-[72vh]">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">

                    {{-- Kurikulum Aktif --}}
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-foreground mb-1.5">Kurikulum <span class="text-error">*</span></label>
                        <x-ui.select
                            name="curriculum_id"
                            :options="$curriculumOptions ?? []"
                            :value="(string) $curriculumIdValue"
                            placeholder="-- Pilih Kurikulum Aktif --" />
                        @error('curriculum_id')
                        <p class="text-xs text-error mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Mata Pelajaran Aktif --}}
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-foreground mb-1.5">Mata Pelajaran <span class="text-error">*</span></label>
                        <x-ui.select
                            name="subject_id"
                            :options="$subjectOptions ?? []"
                            :value="(string) $subjectIdValue"
                            placeholder="-- Pilih Mata Pelajaran Aktif --" />
                        @error('subject_id')
                        <p class="text-xs text-error mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Tingkat Kelas (10, 11, 12) --}}
                    <div>
                        <label class="block text-sm font-medium text-foreground mb-1.5">Tingkat <span class="text-error">*</span></label>
                        <x-ui.select
                            name="grade_level"
                            :options="$gradeSelectOptions"
                            :value="(string) $gradeLevelValue"
                            placeholder="-- Pilih Tingkat --" />
                        @unless ($isEdit)
                        <p class="text-xs text-secondary mt-1">Pilih "Semua Tingkat" untuk mendaftarkan sekaligus ke tingkat 10, 11, dan 12.</p>
                        @endunless
                        @error('grade_level')
                        <p class="text-xs text-error mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Status Wajib / Pilihan --}}
                    <div>
                        <label class="block text-sm font-medium text-foreground mb-1.5">Status Mapel <span class="text-error">*</span></label>
                        <x-ui.select
                            name="type"
                            :options="$typeOptions ?? []"
                            :value="(string) $typeValue"
                            placeholder="-- Pilih Wajib / Pilihan --" />
                        @error('type')
                        <p class="text-xs text-error mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Jurusan / Konsentrasi Keahlian --}}
                    <div class="sm:col-span-2">
                        @if ($isEdit)
                        <label class="block text-sm font-medium text-foreground mb-1.5">Jurusan / Konsentrasi Keahlian <span class="text-secondary font-normal">(opsional)</span></label>
                        <x-ui.select
                            name="concentration_id"
                            :options="$concentrationSelectOptions"
                            :value="(string) $concentrationIdValue"
                            placeholder="-- Semua Jurusan (Umum) --" />
                        <p class="text-xs text-secondary mt-1">Kosongkan jika mata pelajaran ini berlaku umum untuk semua jurusan.</p>
                        @error('concentration_id')
                        <p class="text-xs text-error mt-1">{{ $message }}</p>
                        @enderror
                        @else
                        <div x-data="{
                                selected: @js($concentrationIdsValue),
                                allIds: @js($allConcentrationIds),
                                toggle(id) {
                                    if (this.selected.includes(id)) {
                                        this.selected = this.selected.filter(item => item !== id);
                                    } else {
                                        this.selected.push(id);
                                    }
                                },
                                selectAll() {
                                    this.selected = [...this.allIds];
                                },
                                clearAll() {
                                    this.selected = [];
                                }
                            }">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                <label class="block text-sm font-medium text-foreground">
                                    Jurusan / Konsentrasi Keahlian
                                    <span class="text-secondary font-normal">(opsional, bisa pilih lebih dari satu)</span>
                                </label>
                                @if (!empty($concentrationOptions))
                                <div class="flex items-center gap-2 text-xs">
                                    <button type="button" @click="selectAll()"
                                        class="font-semibold text-primary hover:underline cursor-pointer">
                                        Pilih Semua
                                    </button>
                                    <span class="text-border">|</span>
                                    <button type="button" @click="clearAll()"
                                        class="font-semibold text-secondary hover:text-foreground hover:underline cursor-pointer">
                                        Semua Jurusan (Umum)
                                    </button>
                                </div>
                                @endif
                            </div>

                            @if (empty($concentrationOptions))
                            <p class="text-xs text-secondary">Belum ada data jurusan aktif.</p>
                            @else
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                @foreach ($concentrationOptions as $opt)
                                @php $val = (string) $opt['value']; @endphp
                                <label @click.prevent="toggle('{{ $val }}')"
                                    :class="selected.includes('{{ $val }}')
                                                ? 'border-primary bg-primary/5 text-foreground'
                                                : 'border-border bg-white text-secondary hover:border-primary/40'"
                                    class="flex items-center gap-2.5 px-3 py-2 rounded-xl border text-xs font-medium transition-all cursor-pointer select-none">
                                    <input type="checkbox"
                                        name="concentration_ids[]"
                                        value="{{ $val }}"
                                        :checked="selected.includes('{{ $val }}')"
                                        class="sr-only">
                                    <span :class="selected.includes('{{ $val }}') ? 'bg-primary border-primary text-white' : 'border-slate-300 bg-white'"
                                        class="size-4 rounded flex items-center justify-center border shrink-0 transition-colors">
                                        <i data-lucide="check" class="size-3" x-show="selected.includes('{{ $val }}')"></i>
                                    </span>
                                    <span class="truncate" title="{{ $opt['label'] }}">{{ $opt['label'] }}</span>
                                </label>
                                @endforeach
                            </div>
                            @endif

                            <p class="text-xs text-secondary mt-1.5">
                                <span x-show="selected.length === 0">Kosongkan jika berlaku umum untuk semua jurusan.</span>
                                <span x-show="selected.length > 0" x-cloak class="text-primary font-medium">
                                    <span x-text="selected.length"></span> jurusan dipilih.
                                </span>
                            </p>

                            @error('concentration_ids')
                            <p class="text-xs text-error mt-1">{{ $message }}</p>
                            @enderror
                            @error('concentration_ids.*')
                            <p class="text-xs text-error mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        @endif
                    </div>

                    {{-- Kelompok Mapel (opsional) --}}
                    <div>
                        <label class="block text-sm font-medium text-foreground mb-1.5">Kelompok Mapel <span class="text-secondary font-normal">(opsional)</span></label>
                        <x-ui.select
                            name="subject_group_id"
                            :options="$groupSelectOptions"
                            :value="(string) $groupIdValue"
                            placeholder="-- Tanpa Kelompok --" />
                        @error('subject_group_id')
                        <p class="text-xs text-error mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Urutan --}}
                    <div>
                        <label class="block text-sm font-medium text-foreground mb-1.5">Urutan Rapor <span class="text-error">*</span></label>
                        <input type="number" name="sort_order" value="{{ $sortOrderValue }}" min="0" max="9999" step="1"
                            class="w-full rounded-xl border {{ $errors->has('sort_order') ? 'border-error' : 'border-border' }} px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary">
                        @error('sort_order')
                        <p class="text-xs text-error mt-1">{{ $message }}</p>
                        @enderror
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
@php
$item = $concentrationSubject ?? new \App\Models\Rapor\ConcentrationSubject([
'type' => \App\Models\Rapor\ConcentrationSubject::TYPE_REQUIRED,
]);
$isEdit = $item->exists;
$modalTitle = $isEdit ? 'Edit Relasi Jurusan' : 'Tambah Relasi Jurusan';
$actionUrl = $isEdit
? route('academics.subjects.concentration-subjects.update', $item->id)
: route('academics.subjects.concentration-subjects.store');

$concentrationIdValue = old('concentration_id', $item->concentration_id ?? '');
$subjectIdValue = old('subject_id', $item->subject_id ?? '');
$curriculumIdValue = old('curriculum_id', $item->curriculum_id ?? '');
$typeValue = old('type', $item->type ?? \App\Models\Rapor\ConcentrationSubject::TYPE_REQUIRED);

$curriculumSelectOptions = collect($curriculumOptions ?? [])
->prepend(['value' => '', 'label' => '-- Semua / Tanpa Kurikulum --'])
->values()
->all();
@endphp

<div x-data="{ open: false }"
    x-init="setTimeout(() => open = true, 10)"
    @close-modal.window="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)">

    <x-ui.modal show="open" maxWidth="md">
        {{-- Header --}}
        <div class="flex items-start sm:items-center justify-between gap-3 px-4 sm:px-6 py-4 border-b border-border bg-slate-50/50 shrink-0">
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="size-10 sm:size-12 rounded-full {{ $isEdit ? 'bg-blue-100 text-blue-700' : 'bg-emerald-100 text-emerald-700' }} flex items-center justify-center shrink-0 shadow-sm">
                    <i data-lucide="{{ $isEdit ? 'file-pen-line' : 'graduation-cap' }}" class="size-5 sm:size-6"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="font-bold text-foreground text-base sm:text-lg leading-tight truncate">{{ $modalTitle }}</h3>
                    <p class="text-xs sm:text-sm text-secondary mt-0.5 truncate">
                        Mata pelajaran per konsentrasi keahlian / jurusan
                    </p>
                </div>
            </div>

            <button type="button" @click="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)"
                class="size-8 sm:size-9 flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-error/10 hover:text-error hover:border-error/30 transition-colors cursor-pointer shrink-0">
                <i data-lucide="x" class="size-4 pointer-events-none"></i>
            </button>
        </div>

        {{-- Form --}}
        <form id="concentration-subject-form"
            hx-post="{{ $actionUrl }}"
            hx-target="#major-subjects-container"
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

            <div class="block p-4 sm:p-7 overflow-y-auto max-h-[calc(100vh-10rem)] sm:max-h-[70vh]">
                <div class="grid grid-cols-1 gap-4 sm:gap-5">

                    {{-- Mata Pelajaran Aktif --}}
                    <div>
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

                    {{-- Jurusan / Konsentrasi Keahlian --}}
                    <div>
                        <label class="block text-sm font-medium text-foreground mb-1.5">Jurusan <span class="text-error">*</span></label>
                        <x-ui.select
                            name="concentration_id"
                            :options="$concentrationOptions ?? []"
                            :value="(string) $concentrationIdValue"
                            placeholder="-- Pilih Jurusan --" />
                        @error('concentration_id')
                        <p class="text-xs text-error mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Kurikulum Aktif (opsional) --}}
                    <div>
                        <label class="block text-sm font-medium text-foreground mb-1.5">Kurikulum <span class="text-secondary font-normal">(opsional)</span></label>
                        <x-ui.select
                            name="curriculum_id"
                            :options="$curriculumSelectOptions"
                            :value="(string) $curriculumIdValue"
                            placeholder="-- Semua / Tanpa Kurikulum --" />
                        @error('curriculum_id')
                        <p class="text-xs text-error mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Wajib | Pilihan --}}
                    <div>
                        <label class="block text-sm font-medium text-foreground mb-1.5">Kurikulum & Status <span class="text-error">*</span></label>
                        <x-ui.select
                            name="type"
                            :options="$typeOptions ?? []"
                            :value="(string) $typeValue"
                            placeholder="-- Pilih Wajib / Pilihan --" />
                        @error('type')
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
@php
$item = $setting ?? new \App\Models\Rapor\ReportSetting();
$isEdit = $item->exists;
$modalTitle = $isEdit ? 'Edit Pengaturan Rapor' : 'Tambah Pengaturan Rapor';
$actionUrl = $isEdit
? route('reports.settings.update', $item->id)
: route('reports.settings.store');

$semesterValue = old('semester_id', $item->semester_id ?? '');
$headmasterValue = old('headmaster_staff_id', $item->headmaster_staff_id ?? '');
$reportDateValue = old('report_date', $item->report_date instanceof \Carbon\CarbonInterface ? $item->report_date->format('Y-m-d') : ($item->report_date ?? ''));

$semester = $isEdit ? $item->semester : null;
$semesterRange = $semester && $semester->start_date && $semester->end_date
? $semester->start_date->format('d-m-Y') . ' s.d. ' . $semester->end_date->format('d-m-Y')
: null;
@endphp

<div x-data="{ open: false }"
    x-init="setTimeout(() => open = true, 10)"
    @close-modal.window="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)">

    <x-ui.modal show="open" maxWidth="md">
        {{-- Header --}}
        <div class="flex items-start sm:items-center justify-between gap-3 px-4 sm:px-6 py-4 border-b border-border bg-slate-50/50 shrink-0">
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="size-10 sm:size-12 rounded-full {{ $isEdit ? 'bg-blue-100 text-blue-700' : 'bg-emerald-100 text-emerald-700' }} flex items-center justify-center shrink-0 shadow-sm">
                    <i data-lucide="{{ $isEdit ? 'file-pen-line' : 'settings-2' }}" class="size-5 sm:size-6"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="font-bold text-foreground text-base sm:text-lg leading-tight truncate">{{ $modalTitle }}</h3>
                    <p class="text-xs sm:text-sm text-secondary mt-0.5 truncate">
                        {{ $isEdit ? ($semester?->academicYear?->name ?? '-') . ' - Semester ' . $item->semester_type_label : 'Kepala sekolah dan tanggal rapor per semester' }}
                    </p>
                </div>
            </div>

            <button type="button" @click="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)"
                class="size-8 sm:size-9 flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-error/10 hover:text-error hover:border-error/30 transition-colors cursor-pointer shrink-0">
                <i data-lucide="x" class="size-4 pointer-events-none"></i>
            </button>
        </div>

        {{-- Form --}}
        <form id="report-setting-form"
            hx-post="{{ $actionUrl }}"
            hx-target="#report-settings-container"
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

                    {{-- Tahun Ajaran & Semester --}}
                    <div>
                        <label class="block text-sm font-medium text-foreground mb-1.5">Tahun Ajaran &amp; Semester <span class="text-error">*</span></label>
                        @if ($isEdit)
                        <div class="w-full rounded-xl border border-border bg-slate-50 px-3.5 py-2.5 text-sm text-foreground">
                            {{ $semester?->academicYear?->name ?? '-' }} - Semester {{ $item->semester_type_label }}
                        </div>
                        <p class="text-xs text-secondary mt-1">Semester tidak dapat diubah. Hapus lalu buat ulang bila salah memilih.</p>
                        @else
                        <x-ui.select
                            name="semester_id"
                            :options="$semesterOptions ?? []"
                            :value="(string) $semesterValue"
                            placeholder="-- Pilih Semester --" />
                        @error('semester_id')
                        <p class="text-xs text-error mt-1">{{ $message }}</p>
                        @enderror
                        @if (empty($semesterOptions))
                        <p class="text-xs text-amber-600 mt-1">Semua semester sudah memiliki pengaturan rapor.</p>
                        @endif
                        @endif
                    </div>

                    {{-- Kepala Sekolah --}}
                    <div>
                        <label class="block text-sm font-medium text-foreground mb-1.5">Kepala Sekolah <span class="text-error">*</span></label>
                        <x-ui.select
                            name="headmaster_staff_id"
                            :options="$headmasterOptions ?? []"
                            :value="(string) $headmasterValue"
                            placeholder="-- Pilih Kepala Sekolah --" />
                        @error('headmaster_staff_id')
                        <p class="text-xs text-error mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Tanggal Rapor --}}
                    <div>
                        <label class="block text-sm font-medium text-foreground mb-1.5">Tanggal Rapor <span class="text-error">*</span></label>
                        <input type="date" name="report_date" value="{{ $reportDateValue }}"
                            @if ($semester?->start_date) min="{{ $semester->start_date->format('Y-m-d') }}" @endif
                        @if ($semester?->end_date) max="{{ $semester->end_date->format('Y-m-d') }}" @endif
                        class="w-full rounded-xl border {{ $errors->has('report_date') ? 'border-error' : 'border-border' }} px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary">
                        @if ($semesterRange)
                        <p class="text-xs text-secondary mt-1">Harus berada dalam rentang semester: {{ $semesterRange }}.</p>
                        @endif
                        @error('report_date')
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
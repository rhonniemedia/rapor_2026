@php
$item = $teachingAssignment ?? new \App\Models\Rapor\TeachingAssignment();
$isEdit = $item->exists;
$modalTitle = $isEdit ? 'Edit Guru Pengampu' : 'Tambah Penugasan Guru';
$actionUrl = $isEdit
? route('classes.classes.teachers.update', [$classGroup->id, $item->id])
: route('classes.classes.teachers.store', $classGroup->id);

$subjectIdValue = old('subject_id', $item->subject_id ?? '');
$staffIdValue = old('staff_id', $item->staff_id ?? '');
// Tambah penugasan hanya dari mapel di struktur kurikulum rombel; bila kosong, form tidak bisa disimpan.
$noSubjects = ! $isEdit && empty($subjectOptions ?? []);
$initialIsReligion = (bool) ($item->subject?->is_religion_subject
?? collect($subjectOptions ?? [])->firstWhere('value', (string) $subjectIdValue)['is_religion_subject']
?? false);
@endphp

<div x-data="{ open: false }"
    x-init="setTimeout(() => open = true, 10)"
    @close-modal.window="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)">

    <x-ui.modal show="open" maxWidth="lg">
        {{-- Header --}}
        <div class="flex items-start sm:items-center justify-between gap-3 px-4 sm:px-6 py-4 border-b border-border bg-slate-50/50 shrink-0">
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="size-10 sm:size-11 rounded-full {{ $isEdit ? 'bg-blue-100 text-blue-700' : 'bg-emerald-100 text-emerald-700' }} flex items-center justify-center shrink-0 shadow-sm">
                    <i data-lucide="{{ $isEdit ? 'file-pen-line' : 'graduation-cap' }}" class="size-5"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="font-bold text-foreground text-base sm:text-lg leading-tight truncate">{{ $modalTitle }}</h3>
                    <p class="text-xs sm:text-sm text-secondary mt-0.5 truncate">
                        Rombel: <span class="font-semibold text-foreground">{{ $classGroup->display_name }}</span>
                    </p>
                </div>
            </div>

            <button type="button" @click="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)"
                class="size-8 sm:size-9 flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-error/10 hover:text-error hover:border-error/30 transition-colors cursor-pointer shrink-0">
                <i data-lucide="x" class="size-4 pointer-events-none"></i>
            </button>
        </div>

        {{-- Form --}}
        <form id="class-teacher-form"
            hx-post="{{ $actionUrl }}"
            hx-target="#class-teachers-container"
            hx-swap="outerHTML"
            novalidate
            x-data="{
                saving: false,
                isReligionSubject: @js($initialIsReligion),
                allStaffOptions: @js($allStaffOptions ?? $staffOptions ?? []),
                religionStaffBySubject: @js($religionStaffBySubject ?? []),
                onSubjectChanged(subjectId) {
                    const id = String(subjectId || '');
                    if (Object.prototype.hasOwnProperty.call(this.religionStaffBySubject, id)) {
                        this.isReligionSubject = true;
                        window.dispatchEvent(new CustomEvent('update-options', {
                            detail: {
                                name: 'staff_id',
                                options: this.religionStaffBySubject[id]
                            }
                        }));
                    } else {
                        this.isReligionSubject = false;
                        window.dispatchEvent(new CustomEvent('update-options', {
                            detail: {
                                name: 'staff_id',
                                options: this.allStaffOptions
                            }
                        }));
                    }
                }
            }"
            @change="if ($event.target && $event.target.name === 'subject_id') onSubjectChanged($event.target.value)"
            @htmx:before-request="saving = true"
            @htmx:after-request="saving = false"
            class="flex flex-col flex-1 min-h-0">
            @csrf
            @if ($isEdit)
            @method('PUT')
            @endif

            <div class="block p-4 sm:p-6 overflow-y-auto max-h-[calc(100vh-10rem)] sm:max-h-[70vh] space-y-4">
                @if ($noSubjects)
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs sm:text-sm text-amber-800 leading-relaxed">
                    Belum ada mata pelajaran yang bisa ditugaskan. Mapel yang tampil hanya yang sudah diatur pada
                    struktur kurikulum rombel ini (tingkat {{ $classGroup->grade_level }}, semester ini) dan belum ditugaskan.
                </div>
                @endif

                {{-- Mata Pelajaran --}}
                <div>
                    <label class="block text-sm font-medium text-foreground mb-1.5">Mata Pelajaran <span class="text-error">*</span></label>
                    @if ($isEdit)
                    <input type="hidden" name="subject_id" value="{{ $subjectIdValue }}">
                    <div class="w-full rounded-xl border border-border bg-slate-100/80 px-3.5 py-2.5 text-sm font-medium text-secondary">
                        {{ $item->subject?->name ?? '-' }}
                    </div>
                    @else
                    <x-ui.searchable-select
                        name="subject_id"
                        :options="$subjectOptions ?? []"
                        :value="(string) $subjectIdValue"
                        :required="true"
                        placeholder="-- Cari & Pilih Mata Pelajaran --" />
                    @endif
                    @error('subject_id')
                    <p class="text-xs text-error mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Guru Pengampu (Opsional) --}}
                <div>
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <label class="block text-sm font-medium text-foreground">Guru Pengampu</label>
                        <span x-show="isReligionSubject" x-cloak
                            class="inline-flex items-center gap-1 rounded-md bg-amber-50 text-amber-700 border border-amber-200 px-2 py-0.5 text-[11px] font-medium">
                            Khusus Guru Agama
                        </span>
                    </div>
                    <x-ui.searchable-select
                        name="staff_id"
                        :options="$staffOptions ?? []"
                        :value="(string) $staffIdValue"
                        placeholder="-- Cari Nama Guru (Opsional) --" />
                    @error('staff_id')
                    <p class="text-xs text-error mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Footer --}}
            <div class="px-4 sm:px-6 py-3.5 border-t border-border bg-slate-50/50 flex flex-col-reverse sm:flex-row items-center justify-end gap-2.5 sm:gap-2 shrink-0">
                <button type="button" @click="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)"
                    class="w-full sm:w-auto flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl border border-border bg-white text-secondary text-sm font-semibold hover:bg-muted hover:border-gray-300 transition-all cursor-pointer">
                    <i data-lucide="undo-2" class="size-4"></i>
                    <span>Batal</span>
                </button>
                <button type="submit" :disabled="saving || {{ $noSubjects ? 'true' : 'false' }}"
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
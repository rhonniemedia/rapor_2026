<div id="grades-workspace" class="space-y-6">
    @if (! $semester)
    <div class="bg-white rounded-2xl border border-border p-8 sm:p-12 text-center shadow-2xs">
        <div class="mx-auto size-12 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center">
            <i data-lucide="calendar-off" class="size-6"></i>
        </div>
        <h3 class="mt-4 text-base sm:text-lg font-bold text-foreground">Periode Semester Belum Dipilih</h3>
        <p class="mt-1 text-xs sm:text-sm text-secondary max-w-md mx-auto leading-relaxed">
            Silakan pilih Tahun Ajaran dan Semester pada bilah atas terlebih dahulu untuk memulai pengisian nilai akhir siswa.
        </p>
    </div>
    @else
    @unless ($workspaceLocked ?? false)
    {{-- ============ 1. KARTU FILTER ROMBEL & MATA PELAJARAN ============ --}}
    <div class="bg-white rounded-2xl border border-border p-4 sm:p-5 md:p-6 shadow-2xs">
        <div class="flex items-start sm:items-center gap-3 sm:gap-3.5 min-w-0 mb-5">
            <div class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0 mt-0.5 sm:mt-0">
                <i data-lucide="sliders-horizontal" class="size-5"></i>
            </div>
            <div class="min-w-0">
                <h2 class="text-base sm:text-lg font-bold text-foreground leading-snug">Filter Penilaian</h2>
                <p class="text-xs sm:text-sm text-secondary mt-0.5 leading-relaxed">
                    Pilih rombongan belajar dan mata pelajaran pada semester aktif
                    <strong class="font-semibold text-foreground">{{ $semester->academicYear?->name ?? '-' }} — {{ $semester->type === 'odd' ? 'Ganjil' : 'Genap' }}</strong>.
                </p>
            </div>
        </div>

        @php
        $classGroupSelectOptions = $classGroups->map(function ($cg) {
        $label = $cg->name ?: trim('Kelas ' . $cg->grade_level . ' ' . ($cg->concentration?->alias ?? '') . ' ' . $cg->group_number);
        return [
        'value' => (string) $cg->id,
        'label' => $label,
        ];
        })->values()->all();

        $assignmentSelectOptions = $assignments->map(function ($ta) {
        $label = $ta->subject?->name ?? '-';
        if ($ta->subject?->is_religion_subject && $ta->subject?->religion) {
        $label .= ' (' . ucfirst(strtolower($ta->subject->religion)) . ')';
        }
        return [
        'value' => (string) $ta->id,
        'label' => $label,
        ];
        })->values()->all();
        @endphp

        <form id="grades-filter-form"
            hx-get="{{ route('assessment.grades.index') }}"
            hx-trigger="change"
            hx-target="#grades-workspace"
            hx-select="#grades-workspace"
            hx-swap="outerHTML"
            hx-push-url="true"
            class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">

            {{-- Pilih Rombongan Belajar --}}
            <div>
                <label class="block text-sm font-medium text-foreground mb-1.5">
                    Rombongan Belajar <span class="text-error">*</span>
                </label>
                <x-ui.select
                    name="class_group_id"
                    :options="$classGroupSelectOptions"
                    :value="(string) $selectedClassGroupId"
                    placeholder="-- Pilih Rombongan Belajar --" />
            </div>

            {{-- Pilih Mata Pelajaran --}}
            <div>
                <label class="block text-sm font-medium text-foreground mb-1.5">
                    Mata Pelajaran <span class="text-error">*</span>
                </label>
                @if ($selectedClassGroup)
                <x-ui.select
                    name="teaching_assignment_id"
                    :options="$assignmentSelectOptions"
                    :value="(string) $selectedAssignmentId"
                    placeholder="-- Pilih Mata Pelajaran --" />
                @else
                <div class="w-full bg-slate-50 border border-border rounded-xl px-3.5 py-2.5 text-sm text-secondary/70 flex items-center justify-between cursor-not-allowed">
                    <span class="truncate">-- Pilih Rombongan Belajar Terlebih Dahulu --</span>
                    <i data-lucide="chevron-down" class="size-4 text-secondary/50 shrink-0"></i>
                </div>
                @endif
            </div>
        </form>

        {{-- Ringkasan Informasi Konteks Aktif --}}
        @if ($selectedClassGroup)
        @php
        $cgName = $selectedClassGroup->name
        ?: trim('Kelas ' . $selectedClassGroup->grade_level . ' ' . ($selectedClassGroup->concentration?->alias ?? '') . ' ' . $selectedClassGroup->group_number);

        $resolvedCurriculum = $effectiveCurriculum ?? $selectedClassGroup->effectiveAcademicYearCurriculum()?->curriculum;
        $curriculumName = $resolvedCurriculum?->name ?? '-';
        $curriculumCode = $resolvedCurriculum?->code ?? null;

        $homeroomName = $selectedClassGroup->homeroomTeacher?->name_with_title
        ?: ($selectedClassGroup->homeroomTeacher?->name ?? 'Belum Ditentukan');

        $teacherName = $selectedAssignment
        ? ($selectedAssignment->staff?->name_with_title
        ?: ($selectedAssignment->staff?->name ?? ($selectedAssignment->subject?->is_religion_subject ? $homeroomName . ' (Wali Kelas)' : 'Belum Ditentukan')))
        : '-';
        @endphp

        <div class="mt-5 pt-5 border-t border-border grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            {{-- Kartu 1: Kurikulum --}}
            <div class="flex items-center gap-3 rounded-xl border border-border bg-slate-50/60 p-3 min-w-0">
                <div class="size-9 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                    <i data-lucide="book-marked" class="size-4"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-medium text-secondary">Kurikulum</p>
                    <p class="truncate text-xs sm:text-sm font-semibold text-foreground" title="{{ $curriculumName }}">
                        {{ $curriculumName }}
                    </p>
                    @if (filled($curriculumCode))
                    <p class="truncate text-[11px] text-secondary">Kode: {{ $curriculumCode }}</p>
                    @endif
                </div>
            </div>

            {{-- Kartu 2: Rombel & Wali Kelas --}}
            <div class="flex items-center gap-3 rounded-xl border border-border bg-slate-50/60 p-3 min-w-0">
                <div class="size-9 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                    <i data-lucide="users" class="size-4"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-medium text-secondary">Rombel &amp; Wali Kelas</p>
                    <p class="truncate text-xs sm:text-sm font-semibold text-foreground" title="{{ $cgName }}">{{ $cgName }}</p>
                    <p class="truncate text-[11px] text-secondary" title="{{ $homeroomName }}">{{ $homeroomName }}</p>
                </div>
            </div>

            {{-- Kartu 3: Mata Pelajaran --}}
            <div class="flex items-center gap-3 rounded-xl border border-border bg-slate-50/60 p-3 min-w-0">
                <div class="size-9 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                    <i data-lucide="book-open" class="size-4"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-medium text-secondary">Mata Pelajaran</p>
                    <p class="truncate text-xs sm:text-sm font-semibold text-foreground" title="{{ $selectedAssignment?->subject?->name ?? 'Belum dipilih' }}">
                        {{ $selectedAssignment?->subject?->name ?? 'Belum dipilih' }}
                    </p>
                    @if ($selectedAssignment?->subject?->is_religion_subject)
                    <p class="truncate text-[11px] text-primary">
                        Agama: {{ ucfirst(strtolower((string) $selectedAssignment->subject->religion)) }}
                    </p>
                    @endif
                </div>
            </div>

            {{-- Kartu 4: Guru Pengampu --}}
            <div class="flex items-center gap-3 rounded-xl border border-border bg-slate-50/60 p-3 min-w-0">
                <div class="size-9 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                    <i data-lucide="user-check" class="size-4"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-medium text-secondary">Guru Pengampu</p>
                    <p class="truncate text-xs sm:text-sm font-semibold text-foreground" title="{{ $teacherName }}">{{ $teacherName }}</p>
                    @if ($selectedAssignment)
                    <p class="truncate text-[11px] text-secondary">
                        Terisi: {{ $stats['scored_count'] }}/{{ $stats['total_students'] }} siswa
                    </p>
                    @endif
                </div>
            </div>
        </div>
        @endif
    </div>
    @endunless

    {{-- ============ 2. KARTU TABEL DAFTAR NILAI SISWA ============ --}}
    @if ($selectedClassGroup && $selectedAssignment)
    @php
    $initialScoresPayload = $students->mapWithKeys(
    fn ($s) => [$s->id => $s->currentScore ? number_format((float) $s->currentScore->score, 2, '.', '') : '']
    )->all();
    @endphp

    <div x-data="{
                    generateMode: 'empty',
                    saving: false,
                    generating: false,
                    searchQuery: @js($search ?? ''),
                    initialScores: @js($initialScoresPayload),
                    scoresMap: @js($initialScoresPayload),
                    hasChanges() {
                        return Object.keys(this.initialScores).some(
                            (id) => String(this.scoresMap[id] ?? '') !== String(this.initialScores[id] ?? '')
                        );
                    },
                    resetFormInputs() {
                        this.scoresMap = { ...this.initialScores };
                    }
                }"
        class="bg-white rounded-2xl border border-border p-4 sm:p-5 md:p-6 shadow-2xs">

        {{-- Header Kartu Tabel --}}
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-5">
            <div class="flex items-start sm:items-center gap-3 sm:gap-3.5 min-w-0">
                <div class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0 mt-0.5 sm:mt-0">
                    <i data-lucide="clipboard-check" class="size-5"></i>
                </div>
                <div class="min-w-0">
                    <h2 class="text-base sm:text-lg font-bold text-foreground leading-snug">Daftar Nilai Akhir Siswa</h2>
                    <p class="text-xs sm:text-sm text-secondary mt-0.5 leading-relaxed">
                        Masukkan nilai skala 0–100 lalu simpan. Gunakan tombol <strong>Generate Capaian</strong> untuk mengisi deskripsi rapor.
                    </p>
                </div>
            </div>

            {{-- Pencarian Siswa & Tombol Generate --}}
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full lg:w-auto shrink-0">
                <form hx-get="{{ route('assessment.grades.index') }}"
                    hx-target="#grades-workspace"
                    hx-select="#grades-workspace"
                    hx-swap="outerHTML"
                    hx-push-url="{{ ($workspaceLocked ?? false) ? 'false' : 'true' }}"
                    class="relative flex-1 sm:w-64 xl:w-72 flex items-center">
                    <input type="hidden" name="class_group_id" value="{{ $selectedClassGroupId }}">
                    <input type="hidden" name="teaching_assignment_id" value="{{ $selectedAssignmentId }}">

                    <i data-lucide="search"
                        class="absolute left-3.5 size-4 transition-colors pointer-events-none"
                        :class="searchQuery.length > 0 ? 'text-primary' : 'text-secondary'"></i>

                    <input
                        x-ref="searchInput"
                        type="text"
                        name="search"
                        x-model="searchQuery"
                        placeholder="Cari nama, NIS, atau NISN..."
                        autocomplete="off"
                        hx-get="{{ route('assessment.grades.index') }}"
                        hx-trigger="keyup changed delay:400ms, search"
                        hx-target="#grades-workspace"
                        hx-select="#grades-workspace"
                        hx-include="closest form"
                        hx-push-url="{{ ($workspaceLocked ?? false) ? 'false' : 'true' }}"
                        class="h-10 sm:h-11 w-full bg-white border rounded-xl pl-10 pr-9 text-xs sm:text-sm focus:outline-none focus:border-primary transition-all"
                        :class="searchQuery.length > 0 ? 'border-primary/60 text-foreground font-medium' : 'border-border text-foreground'">

                    <button
                        type="button"
                        x-show="searchQuery.length > 0"
                        x-cloak
                        title="Hapus pencarian"
                        aria-label="Hapus pencarian"
                        @click="searchQuery = ''; $nextTick(() => $refs.searchInput.dispatchEvent(new Event('search')))"
                        class="absolute right-2.5 flex items-center justify-center size-5 rounded-full bg-slate-100 hover:bg-error/10 text-secondary hover:text-error transition-colors cursor-pointer focus:outline-none">
                        <i data-lucide="x" class="size-3"></i>
                    </button>
                </form>

                <button type="button"
                    @click="generateModalOpen = true"
                    title="Generate Capaian Kompetensi"
                    class="inline-flex items-center justify-center gap-2 h-10 sm:h-11 px-4 rounded-xl border border-primary/30 bg-primary/5 text-primary font-semibold text-xs sm:text-sm hover:bg-primary/10 transition-all cursor-pointer whitespace-nowrap">
                    <i data-lucide="sparkles" class="size-4 shrink-0"></i>
                    <span>Generate Capaian</span>
                </button>
            </div>
        </div>

        {{-- Form Simpan Nilai Massal --}}
        <form id="bulk-grades-form"
            hx-post="{{ route('assessment.grades.save') }}"
            hx-target="#grades-workspace"
            hx-select="#grades-workspace"
            hx-swap="outerHTML"
            @htmx:before-request="saving = true"
            @htmx:after-request="saving = false">
            @csrf
            <input type="hidden" name="class_group_id" value="{{ $selectedClassGroupId }}">
            <input type="hidden" name="teaching_assignment_id" value="{{ $selectedAssignmentId }}">

            {{-- Hidden inputs tunggal agar tidak bentrok antara Desktop & Mobile --}}
            @foreach ($students as $student)
            <input type="hidden" name="scores[{{ $student->id }}]" :value="scoresMap['{{ $student->id }}'] ?? ''">
            @endforeach

            {{-- ============ 1. DESKTOP TABLE ============ --}}
            <x-ui.table>
                <thead>
                    <tr class="border-b border-border text-left">
                        <x-ui.table.th width="w-[30%]" sub="NIS & NISN" class="text-left">Nama Siswa</x-ui.table.th>
                        <x-ui.table.th width="w-[15%]" sub="Skala 0–100" class="text-left">Entri Nilai</x-ui.table.th>
                        <x-ui.table.th width="w-[15%]" sub="Tersimpan" class="text-left">Nilai & Predikat</x-ui.table.th>
                        <x-ui.table.th width="w-[30%]" sub="Deskripsi Rapor" class="text-left">Capaian Kompetensi</x-ui.table.th>
                        <x-ui.table.th width="w-[10%]" sub="Kelola" class="text-left">Aksi</x-ui.table.th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border border-b border-border text-left">
                    @forelse ($students as $index => $student)
                    @php
                    $scoreRecord = $student->currentScore;
                    $nisn = $student->vault?->nisn_encrypted ?: '-';
                    $predicateBadge = match ($scoreRecord?->predicate) {
                    'A' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'B' => 'bg-sky-50 text-sky-700 border-sky-200',
                    'C' => 'bg-amber-50 text-amber-700 border-amber-200',
                    'D' => 'bg-rose-50 text-rose-700 border-rose-200',
                    default => 'bg-slate-100 text-slate-600 border-slate-200',
                    };
                    @endphp

                    <tr id="row-grade-{{ $student->id }}" class="group transition-colors hover:bg-muted/40">
                        {{-- Kolom 1: Nama Siswa --}}
                        <x-ui.table.td class="text-left">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-ui.avatar
                                    :name="$student->name ?? 'Siswa'"
                                    :gender="$student->gender"
                                    :index="$index" />
                                <div class="min-w-0 flex-1">
                                    <x-ui.table.text :text="$student->name" class="font-semibold text-foreground text-sm" />
                                    <div class="mt-0.5 text-xs text-secondary">
                                        NIS {{ $student->nis ?: '-' }} &bull; NISN {{ $nisn }}
                                    </div>
                                </div>
                            </div>
                        </x-ui.table.td>

                        {{-- Kolom 2: Input Nilai --}}
                        <x-ui.table.td class="text-left">
                            <input type="number"
                                x-model="scoresMap['{{ $student->id }}']"
                                min="0"
                                max="100"
                                step="0.01"
                                placeholder="0 - 100"
                                :class="String(scoresMap['{{ $student->id }}'] ?? '') !== String(initialScores['{{ $student->id }}'] ?? '') ? 'border-primary ring-2 ring-primary/20' : 'border-border'"
                                class="w-24 rounded-xl border bg-white px-3 py-2 text-center text-sm font-semibold text-foreground tabular-nums focus:ring-2 focus:ring-primary/20 focus:border-primary focus:outline-none transition-all">
                        </x-ui.table.td>

                        {{-- Kolom 3: Nilai Tersimpan & Predikat --}}
                        <x-ui.table.td class="text-left">
                            @if ($scoreRecord)
                            <div class="inline-flex items-center gap-1.5">
                                <span class="rounded-full bg-slate-100 text-slate-700 border border-slate-200 px-2.5 py-1 text-xs font-semibold tabular-nums">
                                    {{ number_format((float) $scoreRecord->score, 2) }}
                                </span>
                                @if ($scoreRecord->predicate)
                                <span class="rounded-full border px-2.5 py-1 text-xs font-semibold {{ $predicateBadge }}">
                                    {{ $scoreRecord->predicate }}
                                </span>
                                @endif
                            </div>
                            @else
                            <span class="text-xs text-secondary">-</span>
                            @endif
                        </x-ui.table.td>

                        {{-- Kolom 4: Capaian Kompetensi --}}
                        <x-ui.table.td class="text-left">
                            @if (filled($scoreRecord?->competency_description))
                            <p class="line-clamp-2 text-xs sm:text-sm text-foreground leading-relaxed" title="{{ $scoreRecord->competency_description }}">
                                {{ $scoreRecord->competency_description }}
                            </p>
                            @else
                            <span class="text-xs italic text-secondary">Belum digenerate</span>
                            @endif
                        </x-ui.table.td>

                        {{-- Kolom 5: Aksi --}}
                        <x-ui.table.td class="text-left">
                            @if ($scoreRecord)
                            <div class="inline-flex items-center justify-start gap-1.5">
                                <button type="button"
                                    title="Hapus Nilai Siswa"
                                    hx-get="{{ route('assessment.grades.confirm-delete', ['score' => $scoreRecord->id, 'class_group_id' => $selectedClassGroupId, 'teaching_assignment_id' => $selectedAssignmentId]) }}"
                                    hx-target="#modal-container"
                                    hx-select="unset"
                                    hx-swap="innerHTML"
                                    class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-error/10 hover:text-error hover:border-error/30 transition-colors cursor-pointer">
                                    <i data-lucide="trash-2" class="size-4 pointer-events-none"></i>
                                </button>
                            </div>
                            @else
                            <span class="text-xs text-secondary">-</span>
                            @endif
                        </x-ui.table.td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-4 py-16 text-center text-secondary">
                            <div class="flex flex-col items-center gap-3">
                                <i data-lucide="inbox" class="size-10 text-border"></i>
                                <p class="font-medium text-sm">Tidak ada siswa yang sesuai kriteria rombel/mata pelajaran ini.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </x-ui.table>

            {{-- ============ 2. MOBILE CARDS ============ --}}
            <div class="lg:hidden divide-y divide-border border-y border-border -mx-4 sm:-mx-5 mt-2 mb-4 text-left">
                @forelse ($students as $index => $student)
                @php
                $scoreRecord = $student->currentScore;
                $nisn = $student->vault?->nisn_encrypted ?: '-';
                @endphp
                <div id="card-grade-{{ $student->id }}" class="px-4 sm:px-5 py-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <x-ui.avatar
                                :name="$student->name ?? 'Siswa'"
                                :gender="$student->gender"
                                :index="$index" />
                            <div class="min-w-0">
                                <div class="font-semibold text-foreground text-sm truncate">{{ $student->name }}</div>
                                <div class="mt-0.5 text-xs text-secondary">NIS {{ $student->nis ?: '-' }} &bull; NISN {{ $nisn }}</div>
                            </div>
                        </div>

                        @if ($scoreRecord)
                        <span class="shrink-0 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-1 text-xs font-semibold tabular-nums">
                            {{ number_format((float) $scoreRecord->score, 2) }} ({{ $scoreRecord->predicate ?? '-' }})
                        </span>
                        @else
                        <span class="shrink-0 rounded-full bg-slate-100 text-slate-600 border border-slate-200 px-2.5 py-1 text-xs font-semibold">
                            Belum diisi
                        </span>
                        @endif
                    </div>

                    <div class="mt-3 border-y border-border divide-y divide-border text-xs">
                        <div class="flex items-center justify-between gap-3 py-2.5">
                            <p class="text-secondary flex items-center gap-1.5">
                                <i data-lucide="hash" class="size-3.5 text-secondary/50"></i>Entri Nilai (0–100)
                            </p>
                            <input type="number"
                                x-model="scoresMap['{{ $student->id }}']"
                                min="0"
                                max="100"
                                step="0.01"
                                placeholder="0 - 100"
                                :class="String(scoresMap['{{ $student->id }}'] ?? '') !== String(initialScores['{{ $student->id }}'] ?? '') ? 'border-primary ring-2 ring-primary/20' : 'border-border'"
                                class="w-28 rounded-xl border bg-white px-3 py-1.5 text-center text-sm font-semibold text-foreground tabular-nums focus:ring-2 focus:ring-primary/20 focus:border-primary focus:outline-none">
                        </div>

                        <div class="py-2.5 space-y-1">
                            <p class="text-secondary flex items-center gap-1.5">
                                <i data-lucide="file-text" class="size-3.5 text-secondary/50"></i>Capaian Kompetensi
                            </p>
                            <p class="font-medium text-foreground leading-relaxed">
                                {{ filled($scoreRecord?->competency_description) ? $scoreRecord->competency_description : 'Belum digenerate' }}
                            </p>
                        </div>
                    </div>

                    @if ($scoreRecord)
                    <div class="mt-3 flex items-center justify-start gap-1.5">
                        <button type="button"
                            title="Hapus Nilai Siswa"
                            hx-get="{{ route('assessment.grades.confirm-delete', ['score' => $scoreRecord->id, 'class_group_id' => $selectedClassGroupId, 'teaching_assignment_id' => $selectedAssignmentId]) }}"
                            hx-target="#modal-container"
                            hx-select="unset"
                            hx-swap="innerHTML"
                            class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-error/10 hover:text-error hover:border-error/30 transition-colors cursor-pointer">
                            <i data-lucide="trash-2" class="size-4 pointer-events-none"></i>
                        </button>
                    </div>
                    @endif
                </div>
                @empty
                <div class="px-4 py-16 text-center text-secondary">
                    <div class="flex flex-col items-center gap-3">
                        <i data-lucide="inbox" class="size-10 text-border"></i>
                        <p class="font-medium text-sm">Tidak ada data siswa ditemukan.</p>
                    </div>
                </div>
                @endforelse
            </div>

            {{-- Footer Aksi Simpan & Reset Input --}}
            @if ($students->isNotEmpty())
            <div class="mt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <p class="text-xs sm:text-sm text-secondary">
                    Menampilkan <strong class="font-semibold text-foreground">{{ $students->count() }}</strong> siswa
                    <span x-show="hasChanges()" x-cloak class="ml-1.5 text-xs font-semibold text-amber-600">
                        &bull; Ada perubahan belum disimpan
                    </span>
                </p>

                <div class="flex flex-col-reverse sm:flex-row items-center justify-end gap-2.5 sm:gap-2">
                    <button type="button"
                        x-show="hasChanges()"
                        x-cloak
                        @click="resetFormInputs()"
                        title="Batalkan ketikan nilai yang belum disimpan"
                        class="w-full sm:w-auto flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl border border-border bg-white text-secondary text-sm font-semibold hover:bg-muted hover:border-gray-300 transition-all cursor-pointer">
                        <i data-lucide="rotate-ccw" class="size-4"></i>
                        <span>Reset Input</span>
                    </button>

                    <button type="submit"
                        :disabled="saving"
                        class="w-full sm:w-auto flex items-center justify-center min-w-[140px] px-5 py-2.5 rounded-xl bg-primary text-white text-sm font-semibold hover:bg-primary/90 shadow-sm shadow-primary/30 transition-all cursor-pointer disabled:opacity-70 disabled:cursor-not-allowed">
                        <div x-show="!saving" class="flex items-center gap-1.5">
                            <i data-lucide="save" class="size-4"></i>
                            <span>Simpan Nilai</span>
                        </div>
                        <div x-show="saving" x-cloak class="flex items-center gap-1.5">
                            <i data-lucide="loader-2" stroke-width="3" class="size-4 animate-spin"></i>
                            <span>Memproses...</span>
                        </div>
                    </button>
                </div>
            </div>
            @endif
        </form>

        {{-- ============ 3. MODAL GENERATE CAPAIAN KOMPETENSI ============ --}}
        <x-ui.modal show="generateModalOpen" maxWidth="md">
            {{-- Header Modal --}}
            <div class="flex items-start sm:items-center justify-between gap-3 px-4 sm:px-6 py-4 border-b border-border bg-slate-50/50 shrink-0">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="size-10 sm:size-12 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0 shadow-sm">
                        <i data-lucide="sparkles" class="size-5 sm:size-6"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-bold text-foreground text-base sm:text-lg leading-tight truncate">Generate Capaian Kompetensi</h3>
                        <p class="text-xs sm:text-sm text-secondary mt-0.5 truncate">
                            {{ $selectedAssignment->subject?->name ?? 'Isi deskripsi capaian otomatis dari template' }}
                        </p>
                    </div>
                </div>

                <button type="button" @click="generateModalOpen = false"
                    class="size-8 sm:size-9 flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-error/10 hover:text-error hover:border-error/30 transition-colors cursor-pointer shrink-0">
                    <i data-lucide="x" class="size-4 pointer-events-none"></i>
                </button>
            </div>

            {{-- Form Modal --}}
            <form hx-post="{{ route('assessment.grades.generate-outcomes') }}"
                hx-target="#grades-workspace"
                hx-select="#grades-workspace"
                hx-swap="outerHTML"
                @htmx:before-request="generating = true"
                @htmx:after-request="generating = false; generateModalOpen = false"
                class="flex flex-col flex-1 min-h-0">
                @csrf
                <input type="hidden" name="class_group_id" value="{{ $selectedClassGroupId }}">
                <input type="hidden" name="teaching_assignment_id" value="{{ $selectedAssignmentId }}">

                <div class="block p-4 sm:p-6 overflow-y-auto max-h-[calc(100vh-10rem)] sm:max-h-[70vh] space-y-4 sm:space-y-5">
                    <div class="rounded-xl border border-sky-200 bg-sky-50/70 p-3.5 text-xs text-sky-900">
                        <p class="font-semibold">Ringkasan Data Saat Ini:</p>
                        <ul class="mt-1.5 list-disc space-y-1 pl-4 text-sky-800">
                            <li>Siswa dengan nilai tersimpan: <strong>{{ $stats['scored_count'] }} orang</strong></li>
                            <li>Capaian belum terisi: <strong>{{ $stats['empty_desc_count'] }} orang</strong></li>
                            <li>Template capaian aktif: <strong>{{ $stats['template_count'] }} predikat</strong></li>
                        </ul>
                    </div>

                    <div class="space-y-2.5">
                        <label class="block text-sm font-medium text-foreground">Pilih Mode Generate <span class="text-error">*</span></label>

                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-border p-3.5 transition-all hover:bg-slate-50"
                            :class="generateMode === 'empty' ? 'border-primary bg-primary/5 ring-2 ring-primary/15' : ''">
                            <input type="radio" name="mode" value="empty" x-model="generateMode" class="mt-0.5 text-primary focus:ring-primary">
                            <div class="text-xs sm:text-sm">
                                <p class="font-semibold text-foreground">Isi Capaian yang Kosong Saja</p>
                                <p class="mt-0.5 text-xs text-secondary">Hanya mengisi deskripsi siswa yang belum memiliki capaian ({{ $stats['empty_desc_count'] }} siswa).</p>
                            </div>
                        </label>

                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-border p-3.5 transition-all hover:bg-slate-50"
                            :class="generateMode === 'all' ? 'border-primary bg-primary/5 ring-2 ring-primary/15' : ''">
                            <input type="radio" name="mode" value="all" x-model="generateMode" class="mt-0.5 text-primary focus:ring-primary">
                            <div class="text-xs sm:text-sm">
                                <p class="font-semibold text-foreground">Regenerate Semua Capaian</p>
                                <p class="mt-0.5 text-xs text-secondary">Menimpa seluruh deskripsi capaian yang sudah ada ({{ $stats['scored_count'] }} siswa).</p>
                            </div>
                        </label>
                    </div>

                    <div x-show="generateMode === 'all'" x-cloak class="rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-800 leading-relaxed">
                        <strong>Perhatian:</strong> Seluruh deskripsi capaian yang telah tersimpan sebelumnya akan diganti ulang sesuai rentang nilai terbaru.
                    </div>
                </div>

                {{-- Footer Modal --}}
                <div class="px-4 sm:px-6 py-4 border-t border-border bg-slate-50/50 flex flex-col-reverse sm:flex-row items-center justify-end gap-2.5 sm:gap-2 shrink-0">
                    <button type="button"
                        @click="generateModalOpen = false"
                        class="w-full sm:w-auto flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl border border-border bg-white text-secondary text-sm font-semibold hover:bg-muted hover:border-gray-300 transition-all cursor-pointer">
                        <i data-lucide="undo-2" class="size-4"></i>
                        <span>Batal</span>
                    </button>
                    <button type="submit"
                        :disabled="generating"
                        class="w-full sm:w-auto flex items-center justify-center min-w-[140px] px-5 py-2.5 rounded-xl bg-primary text-white text-sm font-semibold hover:bg-primary/90 shadow-sm shadow-primary/30 transition-all cursor-pointer disabled:opacity-70 disabled:cursor-not-allowed">
                        <div x-show="!generating" class="flex items-center gap-1.5">
                            <i data-lucide="sparkles" class="size-4"></i>
                            <span>Proses Generate</span>
                        </div>
                        <div x-show="generating" x-cloak class="flex items-center gap-1.5">
                            <i data-lucide="loader-2" stroke-width="3" class="size-4 animate-spin"></i>
                            <span>Memproses...</span>
                        </div>
                    </button>
                </div>
            </form>
        </x-ui.modal>
    </div>
    @else
    <div class="bg-white rounded-2xl border border-border p-10 sm:p-16 text-center shadow-2xs">
        <div class="flex flex-col items-center gap-3">
            <i data-lucide="inbox" class="size-10 text-border"></i>
            <p class="font-semibold text-foreground text-sm sm:text-base">Pilih Rombongan Belajar &amp; Mata Pelajaran</p>
            <p class="text-xs sm:text-sm text-secondary max-w-md">
                Gunakan filter di atas untuk menampilkan daftar siswa dan mulai mengentri nilai akhir.
            </p>
        </div>
    </div>
    @endif
    @endif

    <script>
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    </script>
</div>
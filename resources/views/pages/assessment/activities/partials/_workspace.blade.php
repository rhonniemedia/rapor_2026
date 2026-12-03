<div id="activities-workspace" class="space-y-6">
    @if (! $semester)
    <div class="bg-white rounded-2xl border border-border p-8 sm:p-12 text-center shadow-2xs">
        <div class="mx-auto size-12 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center">
            <i data-lucide="calendar-off" class="size-6"></i>
        </div>
        <h3 class="mt-4 text-base sm:text-lg font-bold text-foreground">Periode Semester Belum Dipilih</h3>
        <p class="mt-1 text-xs sm:text-sm text-secondary max-w-md mx-auto leading-relaxed">
            Silakan pilih Tahun Ajaran dan Semester pada bilah atas terlebih dahulu untuk memulai pengisian ekstrakurikuler.
        </p>
    </div>
    @else
    {{-- ============ 1. KARTU FILTER ROMBEL & EKSTRAKURIKULER ============ --}}
    <div class="bg-white rounded-2xl border border-border p-4 sm:p-5 md:p-6 shadow-2xs">
        <div class="flex items-start sm:items-center gap-3 sm:gap-3.5 min-w-0 mb-5">
            <div class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0 mt-0.5 sm:mt-0">
                <i data-lucide="sliders-horizontal" class="size-5"></i>
            </div>
            <div class="min-w-0">
                <h2 class="text-base sm:text-lg font-bold text-foreground leading-snug">Filter Data Ekstrakurikuler</h2>
                <p class="text-xs sm:text-sm text-secondary mt-0.5 leading-relaxed">
                    Pilih rombongan belajar dan kegiatan ekstrakurikuler pada semester aktif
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

        $extracurricularSelectOptions = $extracurriculars->map(function ($ex) {
        $sup = $ex->supervisors->first()?->staff;
        $supName = $sup?->name_with_title ?: ($sup?->name ?? null);
        return [
        'value' => (string) $ex->id,
        'label' => $supName ? "{$ex->name} - {$supName}" : $ex->name,
        ];
        })->values()->all();
        @endphp

        <form id="activities-filter-form"
            hx-get="{{ route('assessment.activities.index') }}"
            hx-trigger="change"
            hx-target="#activities-workspace"
            hx-select="#activities-workspace"
            hx-swap="outerHTML"
            hx-push-url="true"
            class="grid grid-cols-1 md:grid-cols-2 gap-4">

            <div>
                <label class="block text-sm font-medium text-foreground mb-1.5">
                    Rombongan Belajar <span class="text-error">*</span>
                </label>
                <x-ui.select
                    name="class_group_id"
                    :options="$classGroupSelectOptions"
                    :value="(string) $selectedClassGroupId"
                    placeholder="-- Pilih Rombel --" />
            </div>

            <div>
                <label class="block text-sm font-medium text-foreground mb-1.5">
                    Ekstrakurikuler <span class="text-error">*</span>
                </label>
                <x-ui.select
                    name="extracurricular_id"
                    :options="$extracurricularSelectOptions"
                    :value="(string) $selectedExtracurricularId"
                    :disabled="! $selectedClassGroup"
                    placeholder="-- Pilih Ekstrakurikuler --" />
            </div>
        </form>

        {{-- Ringkasan Informasi Konteks Aktif --}}
        @if ($selectedClassGroup && $selectedExtracurricular)
        @php
        $cgName = $selectedClassGroup->name
        ?: trim('Kelas ' . $selectedClassGroup->grade_level . ' ' . ($selectedClassGroup->concentration?->alias ?? '') . ' ' . $selectedClassGroup->group_number);

        $resolvedCurriculum = $effectiveCurriculum ?? $selectedClassGroup->effectiveAcademicYearCurriculum()?->curriculum;
        $curriculumName = $resolvedCurriculum?->name ?? '-';
        $curriculumCode = $resolvedCurriculum?->code ?? null;

        $concentrationName = $selectedClassGroup->concentration?->name ?? 'Belum Ada';
        $homeroomName = $selectedClassGroup->homeroomTeacher?->name_with_title
        ?: ($selectedClassGroup->homeroomTeacher?->name ?? 'Belum Ada');
        @endphp

        <div class="mt-5 pt-5 border-t border-border grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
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

            {{-- Kartu 2: Rombel --}}
            <div class="flex items-center gap-3 rounded-xl border border-border bg-slate-50/60 p-3 min-w-0">
                <div class="size-9 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                    <i data-lucide="users" class="size-4"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-medium text-secondary">Rombel</p>
                    <p class="truncate text-xs sm:text-sm font-semibold text-foreground" title="{{ $cgName }}">{{ $cgName }}</p>
                </div>
            </div>

            {{-- Kartu 3: Jurusan --}}
            <div class="flex items-center gap-3 rounded-xl border border-border bg-slate-50/60 p-3 min-w-0">
                <div class="size-9 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                    <i data-lucide="award" class="size-4"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-medium text-secondary">Jurusan</p>
                    <p class="truncate text-xs sm:text-sm font-semibold text-foreground" title="{{ $concentrationName }}">{{ $concentrationName }}</p>
                </div>
            </div>

            {{-- Kartu 4: Wali Kelas --}}
            <div class="flex items-center gap-3 rounded-xl border border-border bg-slate-50/60 p-3 min-w-0">
                <div class="size-9 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                    <i data-lucide="user-check" class="size-4"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-medium text-secondary">Wali Kelas</p>
                    <p class="truncate text-xs sm:text-sm font-semibold text-foreground" title="{{ $homeroomName }}">{{ $homeroomName }}</p>
                </div>
            </div>

            {{-- Kartu 5: Ekstrakurikuler --}}
            <div class="flex items-center gap-3 rounded-xl border border-border bg-slate-50/60 p-3 min-w-0">
                <div class="size-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                    <i data-lucide="medal" class="size-4"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-medium text-secondary">Ekstrakurikuler</p>
                    <p class="truncate text-xs sm:text-sm font-semibold text-foreground" title="{{ $selectedExtracurricular->name }}">{{ $selectedExtracurricular->name }}</p>
                </div>
            </div>

            {{-- Kartu 6: Pembina --}}
            <div class="flex items-center gap-3 rounded-xl border border-border bg-slate-50/60 p-3 min-w-0">
                <div class="size-9 rounded-xl bg-sky-100 text-sky-700 flex items-center justify-center shrink-0">
                    <i data-lucide="user-star" class="size-4"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-medium text-secondary">Pembina</p>
                    <p class="truncate text-xs sm:text-sm font-semibold text-foreground" title="{{ $supervisorName }}">{{ $supervisorName }}</p>
                </div>
            </div>
        </div>
        @endif
    </div>

    {{-- ============ 2. KARTU TABEL ENTRI DATA EKSTRAKURIKULER ============ --}}
    @if ($selectedClassGroup && $selectedExtracurricular)
    @php
    $initialScoresPayload = $students->mapWithKeys(
    fn ($s) => [$s->id => (string) ($s->currentMember?->score ?? '')]
    )->all();

    $scoreLabels = [
    'A' => 'Sangat Aktif',
    'B' => 'Aktif',
    'C' => 'Cukup Aktif',
    'D' => 'Kurang Aktif',
    ];

    $scoreButtonConfigs = [
    'A' => [
    'label' => $scoreLabels['A'],
    'active' => 'bg-emerald-600 text-white border-emerald-600 shadow-2xs ring-2 ring-emerald-500/20',
    'inactive' => 'bg-white text-secondary border-border hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700',
    ],
    'B' => [
    'label' => $scoreLabels['B'],
    'active' => 'bg-sky-600 text-white border-sky-600 shadow-2xs ring-2 ring-sky-500/20',
    'inactive' => 'bg-white text-secondary border-border hover:border-sky-300 hover:bg-sky-50 hover:text-sky-700',
    ],
    'C' => [
    'label' => $scoreLabels['C'],
    'active' => 'bg-amber-500 text-white border-amber-500 shadow-2xs ring-2 ring-amber-500/20',
    'inactive' => 'bg-white text-secondary border-border hover:border-amber-300 hover:bg-amber-50 hover:text-amber-700',
    ],
    'D' => [
    'label' => $scoreLabels['D'],
    'active' => 'bg-rose-600 text-white border-rose-600 shadow-2xs ring-2 ring-rose-500/20',
    'inactive' => 'bg-white text-secondary border-border hover:border-rose-300 hover:bg-rose-50 hover:text-rose-700',
    ],
    ];
    @endphp

    <div x-data="{
                    generateModalOpen: false,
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
                    <i data-lucide="medal" class="size-5"></i>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 class="text-base sm:text-lg font-bold text-foreground leading-snug">Entri Data Ekstrakurikuler</h2>
                        <span class="rounded-full bg-primary/10 text-primary px-2.5 py-0.5 text-xs font-semibold tabular-nums">
                            {{ $stats['total_students'] }} Siswa
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-secondary mt-0.5 leading-relaxed">
                        Pilih nilai/predikat (A, B, C, D) untuk setiap peserta didik lalu simpan. Gunakan <strong>Generate Capaian</strong> untuk mengisi deskripsi otomatis.
                    </p>
                </div>
            </div>

            {{-- Pencarian Siswa & Tombol Generate Capaian --}}
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full lg:w-auto shrink-0">
                <form hx-get="{{ route('assessment.activities.index') }}"
                    hx-target="#activities-workspace"
                    hx-select="#activities-workspace"
                    hx-swap="outerHTML"
                    hx-push-url="true"
                    class="relative flex-1 sm:w-64 xl:w-72 flex items-center">
                    <input type="hidden" name="class_group_id" value="{{ $selectedClassGroupId }}">
                    <input type="hidden" name="extracurricular_id" value="{{ $selectedExtracurricularId }}">

                    <i data-lucide="search"
                        class="absolute left-3.5 size-4 transition-colors pointer-events-none"
                        :class="searchQuery.length > 0 ? 'text-primary' : 'text-secondary'"></i>

                    <input
                        x-ref="searchInput"
                        type="text"
                        name="search"
                        x-model="searchQuery"
                        placeholder="Cari nama, atau nomor induk..."
                        autocomplete="off"
                        hx-get="{{ route('assessment.activities.index') }}"
                        hx-trigger="keyup changed delay:400ms, search"
                        hx-target="#activities-workspace"
                        hx-select="#activities-workspace"
                        hx-include="closest form"
                        hx-push-url="true"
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
                    title="Buat Deskripsi Otomatis"
                    class="inline-flex items-center justify-center gap-2 h-10 sm:h-11 px-4 rounded-xl border border-primary/30 bg-primary/5 text-primary font-semibold text-xs sm:text-sm hover:bg-primary/10 transition-all cursor-pointer whitespace-nowrap">
                    <i data-lucide="sparkles" class="size-4 shrink-0"></i>
                    <span>Generate Capaian</span>
                </button>
            </div>
        </div>

        {{-- Form Simpan Nilai Massal --}}
        <form id="bulk-activities-form"
            hx-post="{{ route('assessment.activities.save') }}"
            hx-target="#activities-workspace"
            hx-select="#activities-workspace"
            hx-swap="outerHTML"
            @htmx:before-request="saving = true"
            @htmx:after-request="saving = false">
            @csrf
            <input type="hidden" name="class_group_id" value="{{ $selectedClassGroupId }}">
            <input type="hidden" name="extracurricular_id" value="{{ $selectedExtracurricularId }}">

            @foreach ($students as $student)
            <input type="hidden" name="scores[{{ $student->id }}]" :value="scoresMap['{{ $student->id }}'] ?? ''">
            @endforeach

            {{-- ============ 1. DESKTOP TABLE ============ --}}
            <x-ui.table>
                <thead>
                    <tr class="border-b border-border text-left">
                        <x-ui.table.th width="w-[27%]" sub="Nomor Induk Sekolah & Nasional" class="text-left">Nama Lengkap</x-ui.table.th>
                        <x-ui.table.th width="w-[18%]" sub="Entri Nilai" class="text-left">Form</x-ui.table.th>
                        <x-ui.table.th width="w-[15%]" sub="Tersimpan" class="text-left">Nilai</x-ui.table.th>
                        <x-ui.table.th width="w-[32%]" sub="Deskripsi Capaian Tersimpan" class="text-left">Capaian</x-ui.table.th>
                        <x-ui.table.th width="w-[8%]" sub="Hapus" class="text-center">Aksi</x-ui.table.th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border border-b border-border text-left">
                    @forelse ($students as $index => $student)
                    @php
                    $record = $student->currentMember;
                    $nisn = $student->vault?->nisn_encrypted ?: '-';
                    $scoreValue = $record?->score;
                    $scoreLabel = $scoreLabels[$scoreValue ?? ''] ?? null;
                    $scoreBadge = match ($scoreValue) {
                    'A' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'B' => 'bg-sky-50 text-sky-700 border-sky-200',
                    'C' => 'bg-amber-50 text-amber-700 border-amber-200',
                    'D' => 'bg-rose-50 text-rose-700 border-rose-200',
                    default => 'bg-slate-100 text-slate-600 border-slate-200',
                    };
                    @endphp

                    <tr id="row-activity-{{ $student->id }}" class="group transition-colors hover:bg-muted/40">
                        {{-- Kolom 1: Nama Lengkap --}}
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

                        {{-- Kolom 2: Tombol Pilihan Nilai A / B / C / D --}}
                        <x-ui.table.td class="text-left">
                            <div class="inline-flex items-center gap-1" role="group" aria-label="Pilih nilai {{ $student->name }}">
                                @foreach ($scoreButtonConfigs as $code => $cfg)
                                <button type="button"
                                    title="{{ $code }} - {{ $cfg['label'] }}"
                                    @click="scoresMap['{{ $student->id }}'] = (scoresMap['{{ $student->id }}'] === '{{ $code }}' ? '' : '{{ $code }}')"
                                    :class="scoresMap['{{ $student->id }}'] === '{{ $code }}'
                                                        ? '{{ $cfg['active'] }}'
                                                        : '{{ $cfg['inactive'] }}'"
                                    class="size-7 xl:size-8 rounded-lg border text-xs font-bold transition-all cursor-pointer inline-flex items-center justify-center">
                                    {{ $code }}
                                </button>
                                @endforeach
                            </div>
                        </x-ui.table.td>

                        {{-- Kolom 3: Nilai Tersimpan --}}
                        <x-ui.table.td class="text-left">
                            @if ($scoreValue)
                            <span class="inline-flex items-center gap-1 rounded-full border px-2.5 py-1 text-xs font-semibold {{ $scoreBadge }}">
                                {{ $scoreValue }}{{ $scoreLabel ? " - {$scoreLabel}" : '' }}
                            </span>
                            @else
                            <span class="text-xs text-secondary">-</span>
                            @endif
                        </x-ui.table.td>

                        {{-- Kolom 4: Capaian / Deskripsi --}}
                        <x-ui.table.td class="text-left">
                            @if (filled($record?->description))
                            <p class="line-clamp-2 text-xs sm:text-sm text-foreground leading-relaxed" title="{{ $record->description }}">
                                {{ $record->description }}
                            </p>
                            @else
                            <span class="text-xs italic text-secondary">Belum digenerate</span>
                            @endif
                        </x-ui.table.td>

                        {{-- Kolom 5: Aksi (Hanya Tombol Delete) --}}
                        <x-ui.table.td class="text-center">
                            @if ($record)
                            <button type="button"
                                title="Hapus Data Ekstrakurikuler"
                                hx-get="{{ route('assessment.activities.confirm-delete', ['member' => $record->id, 'class_group_id' => $selectedClassGroupId]) }}"
                                hx-target="#modal-container"
                                hx-select="unset"
                                hx-swap="innerHTML"
                                class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-error/10 hover:text-error hover:border-error/30 transition-colors cursor-pointer">
                                <i data-lucide="trash-2" class="size-4 pointer-events-none"></i>
                            </button>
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
                                <p class="font-medium text-sm">
                                    @if ($search)
                                    Tidak ada pelajar yang ditemukan dengan kata kunci "{{ $search }}"
                                    @else
                                    Data pelajar tidak ditemukan atau rombel belum memiliki pelajar.
                                    @endif
                                </p>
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
                $record = $student->currentMember;
                $nisn = $student->vault?->nisn_encrypted ?: '-';
                $scoreValue = $record?->score;
                $scoreLabel = $scoreLabels[$scoreValue ?? ''] ?? null;
                $mobileBadge = match ($scoreValue) {
                'A' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'B' => 'bg-sky-50 text-sky-700 border-sky-200',
                'C' => 'bg-amber-50 text-amber-700 border-amber-200',
                'D' => 'bg-rose-50 text-rose-700 border-rose-200',
                default => 'bg-slate-100 text-slate-600 border-slate-200',
                };
                @endphp
                <div id="card-activity-{{ $student->id }}" class="px-4 sm:px-5 py-4">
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

                        @if ($scoreValue)
                        <span class="shrink-0 rounded-full border px-2.5 py-1 text-xs font-semibold {{ $mobileBadge }}">
                            {{ $scoreValue }}{{ $scoreLabel ? " - {$scoreLabel}" : '' }}
                        </span>
                        @else
                        <span class="shrink-0 rounded-full bg-slate-100 text-slate-600 border border-slate-200 px-2.5 py-1 text-xs font-semibold">
                            Belum diisi
                        </span>
                        @endif
                    </div>

                    <div class="mt-3 border-y border-border divide-y divide-border text-xs">
                        <div class="flex items-center justify-between gap-3 py-2.5">
                            <p class="text-secondary flex items-center gap-1.5 shrink-0">
                                <i data-lucide="award" class="size-3.5 text-secondary/50"></i>Entri Nilai
                            </p>
                            <div class="inline-flex items-center gap-1.5">
                                @foreach ($scoreButtonConfigs as $code => $cfg)
                                <button type="button"
                                    title="{{ $code }} - {{ $cfg['label'] }}"
                                    @click="scoresMap['{{ $student->id }}'] = (scoresMap['{{ $student->id }}'] === '{{ $code }}' ? '' : '{{ $code }}')"
                                    :class="scoresMap['{{ $student->id }}'] === '{{ $code }}'
                                                        ? '{{ $cfg['active'] }}'
                                                        : '{{ $cfg['inactive'] }}'"
                                    class="size-8 rounded-lg border text-xs font-bold transition-all cursor-pointer inline-flex items-center justify-center">
                                    {{ $code }}
                                </button>
                                @endforeach
                            </div>
                        </div>

                        <div class="py-2.5 space-y-1">
                            <p class="text-secondary flex items-center gap-1.5">
                                <i data-lucide="file-text" class="size-3.5 text-secondary/50"></i>Capaian
                            </p>
                            <p class="font-medium text-foreground leading-relaxed">
                                {{ filled($record?->description) ? $record->description : 'Belum digenerate' }}
                            </p>
                        </div>
                    </div>

                    @if ($record)
                    <div class="mt-3 flex items-center justify-start gap-1.5">
                        <button type="button"
                            title="Hapus Data Ekstrakurikuler"
                            hx-get="{{ route('assessment.activities.confirm-delete', ['member' => $record->id, 'class_group_id' => $selectedClassGroupId]) }}"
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
                        <p class="font-medium text-sm">Tidak ada data pelajar ditemukan.</p>
                    </div>
                </div>
                @endforelse
            </div>

            {{-- Footer Aksi Simpan & Reset Input --}}
            @if ($students->isNotEmpty())
            <div class="mt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <p class="text-xs sm:text-sm text-secondary">
                    Pilih nilai ekstrakurikuler untuk setiap peserta didik (<strong class="font-semibold text-foreground">{{ $students->count() }}</strong> siswa)
                    <span x-show="hasChanges()" x-cloak class="ml-1.5 text-xs font-semibold text-amber-600">
                        &bull; Ada perubahan belum disimpan
                    </span>
                </p>

                <div class="flex flex-col-reverse sm:flex-row items-center justify-end gap-2.5 sm:gap-2">
                    <button type="button"
                        x-show="hasChanges()"
                        x-cloak
                        @click="resetFormInputs()"
                        title="Batalkan pilihan nilai yang belum disimpan"
                        class="w-full sm:w-auto flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl border border-border bg-white text-secondary text-sm font-semibold hover:bg-muted hover:border-gray-300 transition-all cursor-pointer">
                        <i data-lucide="rotate-ccw" class="size-4"></i>
                        <span>Reset Input</span>
                    </button>

                    <button type="submit"
                        :disabled="saving"
                        class="w-full sm:w-auto flex items-center justify-center min-w-[140px] px-5 py-2.5 rounded-xl bg-primary text-white text-sm font-semibold hover:bg-primary/90 shadow-sm shadow-primary/30 transition-all cursor-pointer disabled:opacity-70 disabled:cursor-not-allowed">
                        <div x-show="!saving" class="flex items-center gap-1.5">
                            <i data-lucide="save" class="size-4"></i>
                            <span>Simpan</span>
                        </div>
                        <div x-show="saving" x-cloak class="flex items-center gap-1.5">
                            <i data-lucide="loader-2" stroke-width="3" class="size-4 animate-spin"></i>
                            <span>Menyimpan...</span>
                        </div>
                    </button>
                </div>
            </div>
            @endif
        </form>

        {{-- ============ 3. MODAL GENERATE DESKRIPSI EKSTRAKURIKULER ============ --}}
        <x-ui.modal show="generateModalOpen" maxWidth="md">
            <div class="flex items-start sm:items-center justify-between gap-3 px-4 sm:px-6 py-4 border-b border-border bg-slate-50/50 shrink-0">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="size-10 sm:size-12 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0 shadow-sm">
                        <i data-lucide="sparkles" class="size-5 sm:size-6"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-bold text-foreground text-base sm:text-lg leading-tight truncate">Generate Deskripsi Ekstrakurikuler</h3>
                        <p class="text-xs sm:text-sm text-secondary mt-0.5 truncate">
                            {{ $selectedExtracurricular->name }} — berdasarkan nilai tersimpan
                        </p>
                    </div>
                </div>

                <button type="button" @click="generateModalOpen = false"
                    class="size-8 sm:size-9 flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-error/10 hover:text-error hover:border-error/30 transition-colors cursor-pointer shrink-0">
                    <i data-lucide="x" class="size-4 pointer-events-none"></i>
                </button>
            </div>

            <form hx-post="{{ route('assessment.activities.generate-descriptions') }}"
                hx-target="#activities-workspace"
                hx-select="#activities-workspace"
                hx-swap="outerHTML"
                @htmx:before-request="generating = true"
                @htmx:after-request="generating = false; generateModalOpen = false"
                class="flex flex-col flex-1 min-h-0">
                @csrf
                <input type="hidden" name="class_group_id" value="{{ $selectedClassGroupId }}">
                <input type="hidden" name="extracurricular_id" value="{{ $selectedExtracurricularId }}">

                <div class="block p-4 sm:p-6 overflow-y-auto max-h-[calc(100vh-10rem)] sm:max-h-[70vh] space-y-4 sm:space-y-5">
                    <div class="rounded-xl border border-sky-200 bg-sky-50/70 p-3.5 text-xs text-sky-900">
                        <p class="font-semibold">Informasi Data:</p>
                        <ul class="mt-1.5 list-disc space-y-1 pl-4 text-sky-800">
                            <li>Pelajar dengan <strong>Nilai</strong> tersimpan: <strong>{{ $stats['assessed_count'] }} orang</strong></li>
                            <li>Deskripsi yang belum terisi: <strong>{{ $stats['empty_desc_count'] }} orang</strong></li>
                            <li>Template tersedia: <strong>{{ $stats['template_count'] }} template</strong></li>
                        </ul>
                    </div>

                    <div class="space-y-2.5">
                        <label class="block text-sm font-medium text-foreground">Pilih Mode Generate <span class="text-error">*</span></label>

                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-border p-3.5 transition-all hover:bg-slate-50"
                            :class="generateMode === 'empty' ? 'border-primary bg-primary/5 ring-2 ring-primary/15' : ''">
                            <input type="radio" name="mode" value="empty" x-model="generateMode" class="mt-0.5 text-primary focus:ring-primary">
                            <div class="text-xs sm:text-sm">
                                <p class="font-semibold text-foreground">Generate Deskripsi Kosong</p>
                                <p class="mt-0.5 text-xs text-secondary">Hanya mengisi deskripsi yang masih kosong ({{ $stats['empty_desc_count'] }} pelajar).</p>
                            </div>
                        </label>

                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-border p-3.5 transition-all hover:bg-slate-50"
                            :class="generateMode === 'all' ? 'border-primary bg-primary/5 ring-2 ring-primary/15' : ''">
                            <input type="radio" name="mode" value="all" x-model="generateMode" class="mt-0.5 text-primary focus:ring-primary">
                            <div class="text-xs sm:text-sm">
                                <p class="font-semibold text-foreground">Regenerate Semua Deskripsi</p>
                                <p class="mt-0.5 text-xs text-secondary">Menimpa semua deskripsi yang ada ({{ $stats['assessed_count'] }} pelajar).</p>
                            </div>
                        </label>
                    </div>

                    <div x-show="generateMode === 'all'" x-cloak class="rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-800 leading-relaxed">
                        <strong>Perhatian!</strong> Mode ini akan menimpa semua deskripsi yang sudah ada sebelumnya.
                    </div>
                </div>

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
                            <span>Generate</span>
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
            <p class="font-semibold text-foreground text-sm sm:text-base">Pilih Rombongan Belajar dan Ekstrakurikuler</p>
            <p class="text-xs sm:text-sm text-secondary max-w-md">
                Silakan pilih rombongan belajar dan kegiatan ekstrakurikuler terlebih dahulu untuk mulai mengentri data.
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
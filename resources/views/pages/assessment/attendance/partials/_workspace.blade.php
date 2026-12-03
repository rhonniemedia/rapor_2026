<div id="attendance-workspace" class="space-y-6">
    @if (! $semester)
    <div class="bg-white rounded-2xl border border-border p-8 sm:p-12 text-center shadow-2xs">
        <div class="mx-auto size-12 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center">
            <i data-lucide="calendar-off" class="size-6"></i>
        </div>
        <h3 class="mt-4 text-base sm:text-lg font-bold text-foreground">Periode Semester Belum Dipilih</h3>
        <p class="mt-1 text-xs sm:text-sm text-secondary max-w-md mx-auto leading-relaxed">
            Silakan pilih Tahun Ajaran dan Semester pada bilah atas terlebih dahulu untuk memulai pengisian data kehadiran.
        </p>
    </div>
    @else
    {{-- ============ 1. KARTU FILTER ROMBEL & INFORMASI KONTEKS ============ --}}
    <div class="bg-white rounded-2xl border border-border p-4 sm:p-5 md:p-6 shadow-2xs">
        @php
        $classGroupSelectOptions = $classGroups->map(function ($cg) {
        $label = $cg->name ?: trim('Kelas ' . $cg->grade_level . ' ' . ($cg->concentration?->alias ?? '') . ' ' . $cg->group_number);
        return [
        'value' => (string) $cg->id,
        'label' => $label,
        ];
        })->values()->all();
        @endphp

        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-start sm:items-center gap-3 sm:gap-3.5 min-w-0">
                <div class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0 mt-0.5 sm:mt-0">
                    <i data-lucide="sliders-horizontal" class="size-5"></i>
                </div>
                <div class="min-w-0">
                    <h2 class="text-base sm:text-lg font-bold text-foreground leading-snug">Filter Data Kehadiran</h2>
                    <p class="text-xs sm:text-sm text-secondary mt-0.5 leading-relaxed">
                        Pilih rombongan belajar binaan pada semester aktif
                        <strong class="font-semibold text-foreground">{{ $semester->academicYear?->name ?? '-' }} — {{ $semester->type === 'odd' ? 'Ganjil' : 'Genap' }}</strong>.
                    </p>
                </div>
            </div>

            <form id="attendance-filter-form"
                hx-get="{{ route('assessment.attendance.index') }}"
                hx-trigger="change"
                hx-target="#attendance-workspace"
                hx-select="#attendance-workspace"
                hx-swap="outerHTML"
                hx-push-url="true"
                class="w-full lg:w-80 xl:w-96 shrink-0">

                <label class="block text-xs font-medium text-secondary mb-1.5 lg:sr-only">
                    Rombongan Belajar <span class="text-error">*</span>
                </label>
                <x-ui.select
                    name="class_group_id"
                    :options="$classGroupSelectOptions"
                    :value="(string) $selectedClassGroupId"
                    placeholder="-- Pilih Rombongan Belajar --" />
            </form>
        </div>

        {{-- Ringkasan Informasi Konteks Aktif --}}
        @if ($selectedClassGroup)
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
        </div>
        @endif
    </div>

    {{-- ============ 2. KARTU TABEL ENTRI DATA KEHADIRAN ============ --}}
    @if ($selectedClassGroup)
    @php
    $initialAttendancePayload = $students->mapWithKeys(function ($s) {
    $att = $s->currentAttendance;

    return [
    $s->id => [
    'sick_count' => $att !== null ? (string) $att->sick_count : '',
    'permission_count' => $att !== null ? (string) $att->permission_count : '',
    'unexcused_count' => $att !== null ? (string) $att->unexcused_count : '',
    ],
    ];
    })->all();
    @endphp

    <div x-data="{
                    saving: false,
                    searchQuery: @js($search ?? ''),
                    initialRows: @js($initialAttendancePayload),
                    rowsMap: JSON.parse(JSON.stringify(@js($initialAttendancePayload))),
                    sanitizeCount(val) {
                        const raw = String(val ?? '').replace(/[^0-9]/g, '');
                        if (raw === '') return '';
                        const num = Math.min(366, Math.max(0, parseInt(raw, 10)));
                        return String(num);
                    },
                    rowTotal(id) {
                        const row = this.rowsMap[id] ?? {};
                        const s = parseInt(row.sick_count || '0', 10) || 0;
                        const i = parseInt(row.permission_count || '0', 10) || 0;
                        const a = parseInt(row.unexcused_count || '0', 10) || 0;
                        return s + i + a;
                    },
                    hasChanges() {
                        return Object.keys(this.initialRows).some((id) => {
                            const init = this.initialRows[id] ?? {};
                            const curr = this.rowsMap[id] ?? {};
                            return String(curr.sick_count ?? '') !== String(init.sick_count ?? '')
                                || String(curr.permission_count ?? '') !== String(init.permission_count ?? '')
                                || String(curr.unexcused_count ?? '') !== String(init.unexcused_count ?? '');
                        });
                    },
                    resetFormInputs() {
                        this.rowsMap = JSON.parse(JSON.stringify(this.initialRows));
                    }
                }"
        class="bg-white rounded-2xl border border-border p-4 sm:p-5 md:p-6 shadow-2xs">

        {{-- Header Kartu Tabel --}}
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-5">
            <div class="flex items-start sm:items-center gap-3 sm:gap-3.5 min-w-0">
                <div class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0 mt-0.5 sm:mt-0">
                    <i data-lucide="calendar-check" class="size-5"></i>
                </div>
                <div class="min-w-0">
                    <h2 class="text-base sm:text-lg font-bold text-foreground leading-snug">Entri Data Kehadiran Pelajar</h2>
                    <p class="text-xs sm:text-sm text-secondary mt-0.5 leading-relaxed">
                        Masukkan jumlah hari Sakit (S), Izin (I), dan Tanpa Keterangan (A) untuk tiap peserta didik lalu klik <strong>Simpan</strong>.
                    </p>
                </div>
            </div>

            {{-- Pencarian Siswa --}}
            <form hx-get="{{ route('assessment.attendance.index') }}"
                hx-target="#attendance-workspace"
                hx-select="#attendance-workspace"
                hx-swap="outerHTML"
                hx-push-url="true"
                class="relative w-full lg:w-72 xl:w-80 flex items-center shrink-0">
                <input type="hidden" name="class_group_id" value="{{ $selectedClassGroupId }}">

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
                    hx-get="{{ route('assessment.attendance.index') }}"
                    hx-trigger="keyup changed delay:400ms, search"
                    hx-target="#attendance-workspace"
                    hx-select="#attendance-workspace"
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
        </div>

        {{-- Form Simpan Kehadiran Massal --}}
        <form id="bulk-attendance-form"
            hx-post="{{ route('assessment.attendance.save') }}"
            hx-target="#attendance-workspace"
            hx-select="#attendance-workspace"
            hx-swap="outerHTML"
            @htmx:before-request="saving = true"
            @htmx:after-request="saving = false">
            @csrf
            <input type="hidden" name="class_group_id" value="{{ $selectedClassGroupId }}">

            @foreach ($students as $student)
            <input type="hidden" name="attendances[{{ $student->id }}][sick_count]" :value="rowsMap['{{ $student->id }}']?.sick_count ?? ''">
            <input type="hidden" name="attendances[{{ $student->id }}][permission_count]" :value="rowsMap['{{ $student->id }}']?.permission_count ?? ''">
            <input type="hidden" name="attendances[{{ $student->id }}][unexcused_count]" :value="rowsMap['{{ $student->id }}']?.unexcused_count ?? ''">
            @endforeach

            {{-- ============ 1. DESKTOP TABLE ============ --}}
            <x-ui.table>
                <thead>
                    <tr class="border-b border-border text-left">
                        <x-ui.table.th width="w-[34%]" sub="Nomor Induk Sekolah & Nasional" class="text-left">Nama Lengkap</x-ui.table.th>
                        <x-ui.table.th width="w-[14%]" sub="Hari" class="text-center">Sakit (S)</x-ui.table.th>
                        <x-ui.table.th width="w-[14%]" sub="Hari" class="text-center">Izin (I)</x-ui.table.th>
                        <x-ui.table.th width="w-[14%]" sub="Hari" class="text-center">Tanpa Ket. (A)</x-ui.table.th>
                        <x-ui.table.th width="w-[14%]" sub="Akumulasi" class="text-center">Total</x-ui.table.th>
                        <x-ui.table.th width="w-[10%]" sub="Hapus" class="text-center">Aksi</x-ui.table.th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border border-b border-border text-left">
                    @forelse ($students as $index => $student)
                    @php
                    $record = $student->currentAttendance;
                    $nisn = $student->vault?->nisn_encrypted ?: '-';
                    @endphp

                    <tr id="row-attendance-{{ $student->id }}" class="group transition-colors hover:bg-muted/40">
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

                        {{-- Kolom 2: Sakit (S) --}}
                        <x-ui.table.td class="text-center">
                            <input type="text"
                                inputmode="numeric"
                                maxlength="3"
                                placeholder="0"
                                aria-label="Sakit {{ $student->name }}"
                                x-model="rowsMap['{{ $student->id }}'].sick_count"
                                @input="rowsMap['{{ $student->id }}'].sick_count = sanitizeCount($event.target.value)"
                                class="h-9 w-20 mx-auto block rounded-xl border border-border bg-white px-2.5 text-center text-sm font-semibold text-foreground tabular-nums focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none transition-all">
                        </x-ui.table.td>

                        {{-- Kolom 3: Izin (I) --}}
                        <x-ui.table.td class="text-center">
                            <input type="text"
                                inputmode="numeric"
                                maxlength="3"
                                placeholder="0"
                                aria-label="Izin {{ $student->name }}"
                                x-model="rowsMap['{{ $student->id }}'].permission_count"
                                @input="rowsMap['{{ $student->id }}'].permission_count = sanitizeCount($event.target.value)"
                                class="h-9 w-20 mx-auto block rounded-xl border border-border bg-white px-2.5 text-center text-sm font-semibold text-foreground tabular-nums focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none transition-all">
                        </x-ui.table.td>

                        {{-- Kolom 4: Tanpa Keterangan (A) --}}
                        <x-ui.table.td class="text-center">
                            <input type="text"
                                inputmode="numeric"
                                maxlength="3"
                                placeholder="0"
                                aria-label="Tanpa keterangan {{ $student->name }}"
                                x-model="rowsMap['{{ $student->id }}'].unexcused_count"
                                @input="rowsMap['{{ $student->id }}'].unexcused_count = sanitizeCount($event.target.value)"
                                class="h-9 w-20 mx-auto block rounded-xl border border-border bg-white px-2.5 text-center text-sm font-semibold text-foreground tabular-nums focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none transition-all">
                        </x-ui.table.td>

                        {{-- Kolom 5: Total Ketidakhadiran --}}
                        <x-ui.table.td class="text-center">
                            <span class="inline-flex items-center justify-center rounded-full border px-2.5 py-1 text-xs font-semibold tabular-nums"
                                :class="rowTotal('{{ $student->id }}') > 0
                                                ? 'bg-rose-50 text-rose-700 border-rose-200'
                                                : 'bg-emerald-50 text-emerald-700 border-emerald-200'">
                                <span x-text="rowTotal('{{ $student->id }}')">{{ $record?->total_absence ?? 0 }}</span>&nbsp;hari
                            </span>
                        </x-ui.table.td>

                        {{-- Kolom 6: Aksi (Hanya Tombol Delete) --}}
                        <x-ui.table.td class="text-center">
                            @if ($record)
                            <button type="button"
                                title="Hapus Data Kehadiran"
                                hx-get="{{ route('assessment.attendance.confirm-delete', $record->id) }}"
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
                        <td colspan="6" class="px-4 py-16 text-center text-secondary">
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
                $record = $student->currentAttendance;
                $nisn = $student->vault?->nisn_encrypted ?: '-';
                @endphp
                <div id="card-attendance-{{ $student->id }}" class="px-4 sm:px-5 py-4">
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

                        <span class="shrink-0 rounded-full border px-2.5 py-1 text-xs font-semibold tabular-nums"
                            :class="rowTotal('{{ $student->id }}') > 0
                                            ? 'bg-rose-50 text-rose-700 border-rose-200'
                                            : 'bg-emerald-50 text-emerald-700 border-emerald-200'">
                            <span x-text="rowTotal('{{ $student->id }}')">{{ $record?->total_absence ?? 0 }}</span> hari
                        </span>
                    </div>

                    <div class="mt-3 grid grid-cols-3 gap-2.5 pt-3 border-t border-border">
                        <div>
                            <label class="block text-[11px] font-medium text-secondary mb-1 text-center">Sakit (S)</label>
                            <input type="text"
                                inputmode="numeric"
                                maxlength="3"
                                placeholder="0"
                                x-model="rowsMap['{{ $student->id }}'].sick_count"
                                @input="rowsMap['{{ $student->id }}'].sick_count = sanitizeCount($event.target.value)"
                                class="h-9 w-full rounded-xl border border-border bg-white px-2 text-center text-sm font-semibold text-foreground tabular-nums focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-[11px] font-medium text-secondary mb-1 text-center">Izin (I)</label>
                            <input type="text"
                                inputmode="numeric"
                                maxlength="3"
                                placeholder="0"
                                x-model="rowsMap['{{ $student->id }}'].permission_count"
                                @input="rowsMap['{{ $student->id }}'].permission_count = sanitizeCount($event.target.value)"
                                class="h-9 w-full rounded-xl border border-border bg-white px-2 text-center text-sm font-semibold text-foreground tabular-nums focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-[11px] font-medium text-secondary mb-1 text-center">Tanpa Ket. (A)</label>
                            <input type="text"
                                inputmode="numeric"
                                maxlength="3"
                                placeholder="0"
                                x-model="rowsMap['{{ $student->id }}'].unexcused_count"
                                @input="rowsMap['{{ $student->id }}'].unexcused_count = sanitizeCount($event.target.value)"
                                class="h-9 w-full rounded-xl border border-border bg-white px-2 text-center text-sm font-semibold text-foreground tabular-nums focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                        </div>
                    </div>

                    @if ($record)
                    <div class="mt-3 flex items-center justify-start gap-1.5">
                        <button type="button"
                            title="Hapus Data Kehadiran"
                            hx-get="{{ route('assessment.attendance.confirm-delete', $record->id) }}"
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
                    Menampilkan <strong class="font-semibold text-foreground">{{ $students->count() }}</strong> peserta didik
                    <span x-show="hasChanges()" x-cloak class="ml-1.5 text-xs font-semibold text-amber-600">
                        &bull; Ada perubahan belum disimpan
                    </span>
                </p>

                <div class="flex flex-col-reverse sm:flex-row items-center justify-end gap-2.5 sm:gap-2">
                    <button type="button"
                        x-show="hasChanges()"
                        x-cloak
                        @click="resetFormInputs()"
                        title="Batalkan perubahan kehadiran yang belum disimpan"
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
    </div>
    @else
    <div class="bg-white rounded-2xl border border-border p-10 sm:p-16 text-center shadow-2xs">
        <div class="flex flex-col items-center gap-3">
            <i data-lucide="inbox" class="size-10 text-border"></i>
            <p class="font-semibold text-foreground text-sm sm:text-base">Pilih Rombongan Belajar</p>
            <p class="text-xs sm:text-sm text-secondary max-w-md">
                Silakan pilih rombel/kelas untuk mulai menginput data kehadiran peserta didik.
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
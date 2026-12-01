<div id="teachers-container"
    hx-get="{{ $listUrl ?? request()->fullUrl() }}"
    hx-trigger="refreshTeachersList from:body"
    hx-select="#teachers-container"
    hx-swap="outerHTML"
    hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}'>

    @php
    $resolveReligionLabel = static function ($raw): string {
    if ($raw instanceof \BackedEnum) {
    if (method_exists($raw, 'label')) return $raw->label();
    if (method_exists($raw, 'getLabel')) return $raw->getLabel();
    $raw = $raw->value;
    }

    $val = trim((string) $raw);
    if ($val === '') {
    return '-';
    }

    foreach ([\App\Enums\Religion::class, \App\Enums\ReligionEnum::class, \App\Enums\Staff\Religion::class] as $enumClass) {
    if (enum_exists($enumClass)) {
    $case = $enumClass::tryFrom($val) ?? $enumClass::tryFrom(strtolower($val));
    if ($case) {
    if (method_exists($case, 'label')) return $case->label();
    if (method_exists($case, 'getLabel')) return $case->getLabel();
    return ucfirst(strtolower((string) $case->value));
    }
    }
    }

    return match (strtolower($val)) {
    'islam' => 'Islam',
    'kristen', 'protestan' => 'Kristen',
    'katolik' => 'Katolik',
    'hindu' => 'Hindu',
    'buddha', 'budha' => 'Buddha',
    'konghucu', 'khonghucu' => 'Konghucu',
    default => \Illuminate\Support\Str::title($val),
    };
    };
    @endphp

    {{-- ============ 1. DESKTOP TABLE ============ --}}
    <x-ui.table>
        <thead>
            <tr class="border-b border-border text-left">
                <x-ui.table.th width="w-[30%]" sub="Nama &amp; NIP Pegawai" class="text-left">Pendidik</x-ui.table.th>
                <x-ui.table.th width="w-[30%]" sub="Data Kepegawaian" class="text-left">Agama</x-ui.table.th>
                <x-ui.table.th width="w-[30%]" sub="Penetapan Mapel Agama" class="text-left">Status Guru Agama</x-ui.table.th>
                <x-ui.table.th width="w-[10%]" sub="Kelola" class="text-left">Aksi</x-ui.table.th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border border-b border-border text-left">
            @forelse ($teachers as $index => $staff)
            @php
            $displayName = $staff->name_with_title ?: $staff->name;
            $nip = $staff->vault?->nip_encrypted ?: '-';
            $religion = $resolveReligionLabel($staff->vault?->religion_encrypted);
            $isReligionTeacher = (bool) ($staff->religionTeacher?->is_religion_teacher ?? false);
            $rowIndex = (($teachers->firstItem() ?? 1) - 1) + $index;
            @endphp

            <tr class="group transition-colors hover:bg-muted/40">
                {{-- Kolom 1: Pendidik --}}
                <x-ui.table.td class="text-left">
                    <div class="flex items-center gap-3 min-w-0">
                        <x-ui.avatar
                            :name="$staff->name ?? 'User'"
                            :gender="$staff->gender"
                            :index="$rowIndex" />
                        <div class="min-w-0 flex-1">
                            <div class="font-semibold text-foreground text-sm truncate">{{ $displayName }}</div>
                            <div class="text-xs text-secondary mt-0.5">NIP {{ $nip }}</div>
                        </div>
                    </div>
                </x-ui.table.td>

                {{-- Kolom 2: Agama --}}
                <x-ui.table.td class="text-left">
                    <span class="inline-flex items-center rounded-lg bg-slate-100 text-slate-700 border border-slate-200 px-2.5 py-1 text-xs font-medium">
                        {{ $religion }}
                    </span>
                </x-ui.table.td>

                {{-- Kolom 3: Status Guru Agama --}}
                <x-ui.table.td class="text-left">
                    @if ($isReligionTeacher)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-1 text-xs font-semibold">
                        <span class="size-1.5 rounded-full bg-emerald-500"></span>Guru Agama ({{ $religion }})
                    </span>
                    @else
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200 px-2.5 py-1 text-xs font-medium">
                        <span class="size-1.5 rounded-full bg-slate-400"></span>Pendidik Umum
                    </span>
                    @endif
                </x-ui.table.td>

                {{-- Kolom 4: Aksi (Toggle Switch) --}}
                <x-ui.table.td class="text-left">
                    <div class="inline-flex items-center justify-start">
                        @if ($isReligionTeacher)
                        <button type="button"
                            role="switch"
                            aria-checked="true"
                            title="Cabut Status Guru Agama"
                            aria-label="Cabut Status Guru Agama"
                            hx-get="{{ route('classes.teachers.confirm-delete', $staff->religionTeacher->id) }}"
                            hx-target="#modal-container"
                            hx-select="unset"
                            hx-swap="innerHTML"
                            class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full bg-emerald-500 p-0.5 transition-colors duration-200 hover:bg-emerald-600 focus:outline-none">
                            <span class="inline-block size-5 translate-x-5 rounded-full bg-white shadow-xs transition-transform duration-200"></span>
                        </button>
                        @else
                        <button type="button"
                            role="switch"
                            aria-checked="false"
                            title="Tetapkan sebagai Guru Agama"
                            aria-label="Tetapkan sebagai Guru Agama"
                            hx-patch="{{ route('classes.teachers.toggle-religion', $staff->id) }}"
                            hx-target="#teachers-container"
                            hx-select="#teachers-container"
                            hx-swap="outerHTML"
                            hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}'
                            class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full bg-slate-200 p-0.5 transition-colors duration-200 hover:bg-slate-300 focus:outline-none">
                            <span class="inline-block size-5 translate-x-0 rounded-full bg-white shadow-xs transition-transform duration-200"></span>
                        </button>
                        @endif
                    </div>
                </x-ui.table.td>
            </tr>
            @empty
            <tr>
                <td colspan="4" class="px-4 py-16 text-center text-secondary">
                    <div class="flex flex-col items-center gap-3">
                        <i data-lucide="inbox" class="size-10 text-border"></i>
                        <p class="font-medium text-sm">Tidak ada data pendidik yang ditemukan.</p>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </x-ui.table>

    {{-- ============ 2. MOBILE CARDS ============ --}}
    <div class="lg:hidden divide-y divide-border border-y border-border -mx-5 mt-2 mb-4 text-left">
        @forelse ($teachers as $index => $staff)
        @php
        $displayName = $staff->name_with_title ?: $staff->name;
        $nip = $staff->vault?->nip_encrypted ?: '-';
        $religion = $resolveReligionLabel($staff->vault?->religion_encrypted);
        $isReligionTeacher = (bool) ($staff->religionTeacher?->is_religion_teacher ?? false);
        $rowIndex = (($teachers->firstItem() ?? 1) - 1) + $index;
        @endphp

        <div class="px-5 py-4">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0 flex-1">
                    <x-ui.avatar
                        :name="$staff->name ?? 'User'"
                        :gender="$staff->gender"
                        :index="$rowIndex" />
                    <div class="min-w-0 flex-1">
                        <div class="font-semibold text-foreground text-sm truncate">{{ $displayName }}</div>
                        <div class="text-xs text-secondary mt-0.5">NIP {{ $nip }}</div>
                    </div>
                </div>

                @if ($isReligionTeacher)
                <span class="shrink-0 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-1 text-xs font-semibold">Guru Agama</span>
                @else
                <span class="shrink-0 rounded-full bg-slate-100 text-slate-600 border border-slate-200 px-2.5 py-1 text-xs font-medium">Umum</span>
                @endif
            </div>

            <div class="mt-3 border-y border-border divide-y divide-border text-xs">
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <span class="text-secondary">Agama (Kepegawaian)</span>
                    <span class="font-medium text-foreground">{{ $religion }}</span>
                </div>
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <span class="text-secondary">Tetapkan Guru Agama</span>
                    @if ($isReligionTeacher)
                    <button type="button"
                        role="switch"
                        aria-checked="true"
                        title="Cabut Status Guru Agama"
                        aria-label="Cabut Status Guru Agama"
                        hx-get="{{ route('classes.teachers.confirm-delete', $staff->religionTeacher->id) }}"
                        hx-target="#modal-container"
                        hx-select="unset"
                        hx-swap="innerHTML"
                        class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full bg-emerald-500 p-0.5 transition-colors duration-200">
                        <span class="inline-block size-5 translate-x-5 rounded-full bg-white shadow-xs transition-transform duration-200"></span>
                    </button>
                    @else
                    <button type="button"
                        role="switch"
                        aria-checked="false"
                        title="Tetapkan sebagai Guru Agama"
                        aria-label="Tetapkan sebagai Guru Agama"
                        hx-patch="{{ route('classes.teachers.toggle-religion', $staff->id) }}"
                        hx-target="#teachers-container"
                        hx-select="#teachers-container"
                        hx-swap="outerHTML"
                        hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}'
                        class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full bg-slate-200 p-0.5 transition-colors duration-200">
                        <span class="inline-block size-5 translate-x-0 rounded-full bg-white shadow-xs transition-transform duration-200"></span>
                    </button>
                    @endif
                </div>
            </div>
        </div>
        @empty
        <div class="px-4 py-16 text-center text-secondary">
            <div class="flex flex-col items-center gap-3">
                <i data-lucide="inbox" class="size-10 text-border"></i>
                <p class="font-medium text-sm">Tidak ada data pendidik yang ditemukan.</p>
            </div>
        </div>
        @endforelse
    </div>

    <x-ui.pagination :paginator="$teachers" hxTarget="#teachers-container" />

    <script>
        if (typeof lucide !== 'undefined') lucide.createIcons();
    </script>
</div>
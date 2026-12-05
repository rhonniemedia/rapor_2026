<div id="class-students-container">

    {{-- ============ 1. DESKTOP TABLE ============ --}}
    <x-ui.table>
        <thead>
            <tr class="border-b border-border text-left">
                <x-ui.table.th width="w-[30%]" sub="Nama | Jenis Kelamin" class="text-left">Peserta Didik</x-ui.table.th>
                <x-ui.table.th width="w-[30%]" sub="Tempat | Tanggal" class="text-left">Kelahiran</x-ui.table.th>
                <x-ui.table.th width="w-[30%]" sub="Sekolah | Nasional" class="text-left">Nomor Induk Siswa</x-ui.table.th>
                <x-ui.table.th width="w-[10%]" sub="View | Edit" class="text-left">Aksi</x-ui.table.th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border border-b border-border text-left">
            @forelse ($students as $index => $member)
            @php
            $student = $member->student;
            $vault = $student?->vault;
            $genderValue = $student?->gender instanceof \BackedEnum ? $student->gender->value : ($student?->gender ?? null);
            $genderLabel = match ($genderValue) {
            'L' => 'Laki-laki',
            'P' => 'Perempuan',
            default => 'Tidak diketahui',
            };
            $pob = $vault?->pob_encrypted ?: 'N/A';
            $rawDob = $vault?->dob_encrypted;
            $birthDateFormatted = filled($rawDob)
            ? \Carbon\Carbon::parse($rawDob)->translatedFormat('d M Y')
            : 'N/A';
            $nisn = $vault?->nisn_encrypted ?: 'N/A';
            $rowIndex = (($students->firstItem() ?? 1) - 1) + $index;
            @endphp

            <tr class="group transition-colors hover:bg-muted/40">
                {{-- Kolom 1: Peserta Didik (Avatar + Nama | Jenis Kelamin) --}}
                <x-ui.table.td class="text-left">
                    <div class="flex items-center gap-3 min-w-0">
                        <x-ui.avatar
                            :name="$student?->name ?? 'User'"
                            :gender="$student?->gender"
                            :index="$rowIndex" />
                        <div class="min-w-0 flex-1">
                            <div class="font-semibold text-foreground text-sm truncate">{{ $student?->name ?? '-' }}</div>
                            <div class="text-xs text-secondary mt-0.5">{{ $genderLabel }}</div>
                        </div>
                    </div>
                </x-ui.table.td>

                {{-- Kolom 2: Kelahiran (Tempat | Tanggal) --}}
                <x-ui.table.td class="text-left">
                    <div class="font-medium text-foreground text-sm truncate">{{ $pob }}</div>
                    <div class="text-xs text-secondary mt-0.5">
                        <span class="font-medium">Tanggal</span> {{ $birthDateFormatted }}
                    </div>
                </x-ui.table.td>

                {{-- Kolom 3: Nomor Induk Siswa (Sekolah | Nasional) --}}
                <x-ui.table.td class="text-left">
                    <div class="inline-flex flex-wrap items-center gap-1.5">
                        <span title="Nomor Induk Siswa (Sekolah)"
                            class="inline-flex items-center rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-1 text-xs font-semibold">
                            {{ $student?->nis ?? 'N/A' }}
                        </span>
                        <span title="Nomor Induk Siswa Nasional (NISN)"
                            class="inline-flex items-center rounded-lg bg-amber-50 text-amber-700 border border-amber-200 px-2.5 py-1 text-xs font-semibold">
                            {{ $nisn }}
                        </span>
                    </div>
                </x-ui.table.td>

                {{-- Kolom 4: Aksi (1. View, 2. Edit Dropdown) --}}
                <x-ui.table.td class="text-left">
                    <div class="inline-flex items-center justify-start gap-1.5">
                        {{-- Tombol 1: View / Detail Peserta Didik --}}
                        <button type="button"
                            title="Detail Peserta Didik"
                            @if ($student) hx-get="{{ route('students.show', $student->id) }}" hx-target="#modal-container" hx-select="unset" hx-swap="innerHTML" @endif
                            class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-primary/5 hover:text-primary hover:border-primary/30 transition-colors cursor-pointer">
                            <i data-lucide="eye" class="size-4 pointer-events-none"></i>
                        </button>

                        {{-- Tombol 2: Edit Dropdown (Data Pribadi & Data Orang Tua) --}}
                        @can('manageHomeroom', $classGroup)
<div x-data="{
                                    openMenu: false,
                                    menuStyle: '',
                                    toggle() {
                                        if (this.openMenu) {
                                            this.openMenu = false;
                                            return;
                                        }
                                        const rect = this.$refs.triggerBtn.getBoundingClientRect();
                                        const menuWidth = 192;
                                        const menuHeight = 96;
                                        const spaceBelow = window.innerHeight - rect.bottom - 8;
                                        const openUp = spaceBelow < menuHeight && rect.top > spaceBelow;
                                        const left = Math.max(8, Math.min(rect.right - menuWidth, window.innerWidth - menuWidth - 8));
                                        this.menuStyle = openUp
                                            ? `bottom: ${window.innerHeight - rect.top + 4}px; left: ${left}px; width: ${menuWidth}px;`
                                            : `top: ${rect.bottom + 4}px; left: ${left}px; width: ${menuWidth}px;`;
                                        this.openMenu = true;
                                    }
                                }"
                            @scroll.window="openMenu = false"
                            @resize.window="openMenu = false"
                            class="relative inline-block">
                            <button type="button"
                                x-ref="triggerBtn"
                                @click.stop="toggle()"
                                title="Edit Data Peserta Didik"
                                class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-primary/5 hover:text-primary hover:border-primary/30 transition-colors cursor-pointer">
                                <i data-lucide="ellipsis-vertical" class="size-4 pointer-events-none"></i>
                            </button>

                            <template x-teleport="body">
                                <div x-show="openMenu"
                                    x-init="htmx.process($el)"
                                    x-transition.opacity.duration.150ms
                                    @click.outside="openMenu = false"
                                    @keydown.escape.window="openMenu = false"
                                    style="display: none;"
                                    :style="menuStyle"
                                    class="fixed z-[9999] rounded-xl border border-border bg-white p-1.5 shadow-lg">

                                    <button type="button"
                                        @click="openMenu = false"
                                        @if ($student) hx-get="{{ route('students.personal.edit', $student->id) }}" hx-target="#modal-container" hx-select="unset" hx-swap="innerHTML" @endif
                                        class="w-full flex items-center gap-2.5 rounded-lg px-3 py-2 text-xs font-medium text-foreground hover:bg-primary/5 hover:text-primary transition-colors cursor-pointer text-left">
                                        <i data-lucide="user-round-pen" class="size-4 text-primary shrink-0"></i>
                                        <span>Data Pribadi</span>
                                    </button>

                                    <button type="button"
                                        @click="openMenu = false"
                                        @if ($student) hx-get="{{ route('students.guardians.index', $student->id) }}" hx-target="#modal-container" hx-select="unset" hx-swap="innerHTML" @endif
                                        class="w-full flex items-center gap-2.5 rounded-lg px-3 py-2 text-xs font-medium text-foreground hover:bg-primary/5 hover:text-primary transition-colors cursor-pointer text-left">
                                        <i data-lucide="users-round" class="size-4 text-primary shrink-0"></i>
                                        <span>Data Orang Tua</span>
                                    </button>
                                </div>
                            </template>
                        </div>
@endcan
                    </div>
                </x-ui.table.td>
            </tr>
            @empty
            <tr>
                <td colspan="4" class="px-4 py-16 text-center text-secondary">
                    <div class="flex flex-col items-center gap-3">
                        <i data-lucide="inbox" class="size-10 text-border"></i>
                        <p class="font-medium text-sm">Belum ada pelajar yang terdaftar dalam rombel ini.</p>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </x-ui.table>

    {{-- ============ 2. MOBILE CARDS ============ --}}
    <div class="lg:hidden divide-y divide-border border-y border-border -mx-5 mt-2 mb-4 text-left">
        @forelse ($students as $index => $member)
        @php
        $student = $member->student;
        $vault = $student?->vault;
        $genderValue = $student?->gender instanceof \BackedEnum ? $student->gender->value : ($student?->gender ?? null);
        $genderLabel = match ($genderValue) {
        'L' => 'Laki-laki',
        'P' => 'Perempuan',
        default => 'Tidak diketahui',
        };
        $pob = $vault?->pob_encrypted ?: 'N/A';
        $rawDob = $vault?->dob_encrypted;
        $birthDateFormatted = filled($rawDob)
        ? \Carbon\Carbon::parse($rawDob)->translatedFormat('d M Y')
        : 'N/A';
        $nisn = $vault?->nisn_encrypted ?: 'N/A';
        $rowIndex = (($students->firstItem() ?? 1) - 1) + $index;
        @endphp

        <div class="px-5 py-4">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0 flex-1">
                    <x-ui.avatar
                        :name="$student?->name ?? 'User'"
                        :gender="$student?->gender"
                        :index="$rowIndex" />
                    <div class="min-w-0 flex-1">
                        <div class="font-semibold text-foreground text-sm truncate">{{ $student?->name ?? '-' }}</div>
                        <div class="text-xs text-secondary mt-0.5">{{ $genderLabel }}</div>
                    </div>
                </div>

                {{-- Aksi Mobile: 1. View, 2. Edit Dropdown --}}
                <div class="inline-flex items-center gap-1.5 shrink-0">
                    <button type="button"
                        title="Detail Peserta Didik"
                        @if ($student) hx-get="{{ route('students.show', $student->id) }}" hx-target="#modal-container" hx-select="unset" hx-swap="innerHTML" @endif
                        class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-primary/5 hover:text-primary hover:border-primary/30 transition-colors cursor-pointer">
                        <i data-lucide="eye" class="size-4 pointer-events-none"></i>
                    </button>

                    @can('manageHomeroom', $classGroup)
<div x-data="{
                                openMenu: false,
                                menuStyle: '',
                                toggle() {
                                    if (this.openMenu) {
                                        this.openMenu = false;
                                        return;
                                    }
                                    const rect = this.$refs.triggerBtn.getBoundingClientRect();
                                    const menuWidth = 192;
                                    const menuHeight = 96;
                                    const spaceBelow = window.innerHeight - rect.bottom - 8;
                                    const openUp = spaceBelow < menuHeight && rect.top > spaceBelow;
                                    const left = Math.max(8, Math.min(rect.right - menuWidth, window.innerWidth - menuWidth - 8));
                                    this.menuStyle = openUp
                                        ? `bottom: ${window.innerHeight - rect.top + 4}px; left: ${left}px; width: ${menuWidth}px;`
                                        : `top: ${rect.bottom + 4}px; left: ${left}px; width: ${menuWidth}px;`;
                                    this.openMenu = true;
                                }
                            }"
                        @scroll.window="openMenu = false"
                        @resize.window="openMenu = false"
                        class="relative inline-block">
                        <button type="button"
                            x-ref="triggerBtn"
                            @click.stop="toggle()"
                            title="Edit Data Peserta Didik"
                            class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-primary/5 hover:text-primary hover:border-primary/30 transition-colors cursor-pointer">
                            <i data-lucide="ellipsis-vertical" class="size-4 pointer-events-none"></i>
                        </button>

                        <template x-teleport="body">
                            <div x-show="openMenu"
                                    x-init="htmx.process($el)"
                                x-transition.opacity.duration.150ms
                                @click.outside="openMenu = false"
                                @keydown.escape.window="openMenu = false"
                                style="display: none;"
                                :style="menuStyle"
                                class="fixed z-[9999] rounded-xl border border-border bg-white p-1.5 shadow-lg">

                                <button type="button"
                                    @click="openMenu = false"
                                    @if ($student) hx-get="{{ route('students.personal.edit', $student->id) }}" hx-target="#modal-container" hx-select="unset" hx-swap="innerHTML" @endif
                                    class="w-full flex items-center gap-2.5 rounded-lg px-3 py-2 text-xs font-medium text-foreground hover:bg-primary/5 hover:text-primary transition-colors cursor-pointer text-left">
                                    <i data-lucide="user-round-pen" class="size-4 text-primary shrink-0"></i>
                                    <span>Data Pribadi</span>
                                </button>

                                <button type="button"
                                    @click="openMenu = false"
                                    @if ($student) hx-get="{{ route('students.guardians.index', $student->id) }}" hx-target="#modal-container" hx-select="unset" hx-swap="innerHTML" @endif
                                    class="w-full flex items-center gap-2.5 rounded-lg px-3 py-2 text-xs font-medium text-foreground hover:bg-primary/5 hover:text-primary transition-colors cursor-pointer text-left">
                                    <i data-lucide="users-round" class="size-4 text-primary shrink-0"></i>
                                    <span>Data Orang Tua</span>
                                </button>
                            </div>
                        </template>
                    </div>
@endcan
                </div>
            </div>

            <div class="mt-3 border-t border-border divide-y divide-border text-xs">
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <span class="text-secondary">Kelahiran</span>
                    <span class="font-medium text-foreground text-right">
                        {{ $pob }}, {{ $birthDateFormatted }}
                    </span>
                </div>

                <div class="flex items-center justify-between gap-3 pt-2.5">
                    <span class="text-secondary">NIS / NISN</span>
                    <div class="inline-flex items-center gap-1.5">
                        <span class="rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.5 font-semibold">
                            {{ $student?->nis ?? 'N/A' }}
                        </span>
                        <span class="rounded-md bg-amber-50 text-amber-700 border border-amber-200 px-2 py-0.5 font-semibold">
                            {{ $nisn }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="px-4 py-16 text-center text-secondary">
            <div class="flex flex-col items-center gap-3">
                <i data-lucide="inbox" class="size-10 text-border"></i>
                <p class="font-medium text-sm">Belum ada pelajar yang terdaftar dalam rombel ini.</p>
            </div>
        </div>
        @endforelse
    </div>

    <x-ui.pagination :paginator="$students" hxTarget="#class-students-container" hxPageName="student_page" />

    <script>
        if (typeof lucide !== 'undefined') lucide.createIcons();
    </script>
</div>
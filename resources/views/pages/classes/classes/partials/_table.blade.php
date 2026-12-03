<div id="class-groups-container">

    {{-- ============ 1. DESKTOP TABLE ============ --}}
    <x-ui.table>
        <thead>
            <tr class="border-b border-border text-left">
                <x-ui.table.th width="w-[30%]" sub="Kelas | Konsentrasi" class="text-left">Rombongan Belajar</x-ui.table.th>
                <x-ui.table.th width="w-[30%]" sub="Nama &amp; NIP Wali Kelas" class="text-left">Wali Kelas</x-ui.table.th>
                <x-ui.table.th width="w-[30%]" sub="Total | Laki-laki | Perempuan" class="text-left">Peserta Didik</x-ui.table.th>
                <x-ui.table.th width="w-[10%]" sub="Detail" class="text-left">Aksi</x-ui.table.th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border border-b border-border text-left">
            @forelse ($classGroups as $rombel)
            @php
            $curriculumCode = $rombel->effectiveAcademicYearCurriculum()?->curriculum?->code ?? '-';
            $concentrationName = $rombel->concentration?->name ?? '-';
            $teacher = $rombel->homeroomTeacher;
            $teacherName = $teacher?->name_with_title ?: ($teacher?->name ?? null);
            @endphp

            <tr id="row-class-group-{{ $rombel->id }}" class="group transition-colors hover:bg-muted/40">
                {{-- Kolom 1: Rombongan Belajar --}}
                <x-ui.table.td class="text-left">
                    <a href="{{ route('classes.classes.show', $rombel->id) }}" class="flex items-center gap-3 min-w-0 group/link">
                        <div class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                            <i data-lucide="school" class="size-5"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="font-semibold text-foreground text-sm group-hover/link:text-primary transition-colors truncate">{{ $rombel->display_name }}</span>
                                @if ($curriculumCode !== '-')
                                <span class="shrink-0 inline-flex items-center rounded-md bg-indigo-50 text-indigo-700 border border-indigo-200 px-1.5 py-0.5 text-[11px] font-mono font-semibold"
                                    title="{{ $rombel->effectiveAcademicYearCurriculum()?->curriculum?->name }}">{{ $curriculumCode }}</span>
                                @endif
                            </div>
                            <div class="text-xs text-secondary mt-0.5 truncate">
                                {{ $concentrationName }}
                            </div>
                        </div>
                    </a>
                </x-ui.table.td>

                {{-- Kolom 2: Wali Kelas --}}
                <x-ui.table.td class="text-left">
                    @if ($teacherName)
                    <div class="font-medium text-foreground text-sm truncate">{{ $teacherName }}</div>
                    <div class="text-xs text-secondary mt-0.5">NIP {{ $rombel->homeroom_teacher_nip }}</div>
                    @else
                    <div class="text-sm text-secondary italic">Belum Ditentukan</div>
                    <div class="text-xs text-secondary/70 mt-0.5">NIP -</div>
                    @endif
                </x-ui.table.td>

                {{-- Kolom 3: Jumlah Peserta Didik --}}
                <x-ui.table.td class="text-left">
                    <div class="inline-flex flex-wrap items-center gap-1.5">
                        <span title="Total Peserta Didik"
                            class="inline-flex items-center gap-1 rounded-lg bg-slate-100 text-slate-700 border border-slate-200 px-2 py-1 text-xs font-semibold">
                            <i data-lucide="users" class="size-3.5 text-slate-500"></i>
                            <span>{{ $rombel->total_students_count ?? 0 }}</span>
                        </span>

                        <span title="Laki-laki"
                            class="inline-flex items-center gap-1 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 px-2 py-1 text-xs font-semibold">
                            <span>L: {{ $rombel->male_students_count ?? 0 }}</span>
                        </span>

                        <span title="Perempuan"
                            class="inline-flex items-center gap-1 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 px-2 py-1 text-xs font-semibold">
                            <span>P: {{ $rombel->female_students_count ?? 0 }}</span>
                        </span>
                    </div>
                </x-ui.table.td>

                {{-- Kolom 4: Aksi (Show sementara ke #) --}}
                <x-ui.table.td class="text-left">
                    <a href="{{ route('classes.classes.show', $rombel->id) }}"
                        title="Kelola Rombongan Belajar"
                        class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-primary/5 hover:text-primary hover:border-primary/30 transition-colors">
                        <i data-lucide="eye" class="size-4 pointer-events-none"></i>
                    </a>
                </x-ui.table.td>
            </tr>
            @empty
            <tr>
                <td colspan="4" class="px-4 py-16 text-center text-secondary">
                    <div class="flex flex-col items-center gap-3">
                        <i data-lucide="inbox" class="size-10 text-border"></i>
                        <p class="font-medium text-sm">Belum ada data rombongan belajar pada semester ini.</p>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </x-ui.table>

    {{-- ============ 2. MOBILE CARDS ============ --}}
    <div class="lg:hidden divide-y divide-border border-y border-border -mx-5 mt-2 mb-4 text-left">
        @forelse ($classGroups as $rombel)
        @php
        $curriculumCode = $rombel->effectiveAcademicYearCurriculum()?->curriculum?->code ?? '-';
        $concentrationName = $rombel->concentration?->name ?? '-';
        $teacher = $rombel->homeroomTeacher;
        $teacherName = $teacher?->name_with_title ?: ($teacher?->name ?? 'Belum Ditentukan');
        @endphp

        <div id="card-class-group-{{ $rombel->id }}" class="px-5 py-4">
            <div class="flex items-start justify-between gap-3">
                <a href="{{ route('classes.classes.show', $rombel->id) }}" class="flex items-center gap-3 min-w-0">
                    <div class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                        <i data-lucide="school" class="size-5"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="font-semibold text-foreground text-sm truncate">{{ $rombel->display_name }}</div>
                        <p class="text-xs text-secondary mt-0.5 truncate">{{ $concentrationName }}</p>
                    </div>
                </a>

                <span class="shrink-0 rounded-md bg-slate-100 border border-slate-200 px-2 py-0.5 text-[11px] font-semibold text-slate-700">
                    {{ $curriculumCode }}
                </span>
            </div>

            <div class="mt-3 border-y border-border divide-y divide-border text-xs">
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <span class="text-secondary flex items-center gap-1.5">
                        <i data-lucide="user-check" class="size-3.5 text-secondary/60"></i>Wali Kelas
                    </span>
                    <span class="font-medium text-foreground text-right">{{ $teacherName }}</span>
                </div>

                <div class="flex items-center justify-between gap-3 py-2.5">
                    <span class="text-secondary flex items-center gap-1.5">
                        <i data-lucide="users" class="size-3.5 text-secondary/60"></i>Peserta Didik
                    </span>
                    <div class="inline-flex items-center gap-1.5">
                        <span class="rounded-md bg-slate-100 px-2 py-0.5 font-semibold text-slate-700">Total: {{ $rombel->total_students_count ?? 0 }}</span>
                        <span class="rounded-md bg-blue-50 px-2 py-0.5 font-semibold text-blue-700">L: {{ $rombel->male_students_count ?? 0 }}</span>
                        <span class="rounded-md bg-rose-50 px-2 py-0.5 font-semibold text-rose-700">P: {{ $rombel->female_students_count ?? 0 }}</span>
                    </div>
                </div>
            </div>

            <div class="mt-3 flex items-center justify-start">
                <a href="{{ route('classes.classes.show', $rombel->id) }}"
                    title="Kelola Rombongan Belajar"
                    class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-primary/5 hover:text-primary hover:border-primary/30 transition-colors">
                    <i data-lucide="eye" class="size-4 pointer-events-none"></i>
                </a>
            </div>
        </div>
        @empty
        <div class="px-4 py-16 text-center text-secondary">
            <div class="flex flex-col items-center gap-3">
                <i data-lucide="inbox" class="size-10 text-border"></i>
                <p class="font-medium text-sm">Belum ada data rombongan belajar pada semester ini.</p>
            </div>
        </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    <x-ui.pagination :paginator="$classGroups" hxTarget="#class-groups-container" />

    <script>
        if (typeof lucide !== 'undefined') lucide.createIcons();
    </script>
</div>
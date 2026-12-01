<div id="class-teachers-container"
    hx-get="{{ $teacherListUrl ?? request()->fullUrl() }}"
    hx-trigger="refreshClassTeachersList from:body"
    hx-select="#class-teachers-container"
    hx-swap="outerHTML"
    hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}'>

    {{-- ============ 1. DESKTOP TABLE ============ --}}
    <x-ui.table>
        <thead>
            <tr class="border-b border-border text-left">
                <x-ui.table.th width="w-[45%]" sub="Nama &amp; Kode Mapel" class="text-left">Mata Pelajaran</x-ui.table.th>
                <x-ui.table.th width="w-[45%]" sub="Nama Guru Pengampu" class="text-left">Pengajar</x-ui.table.th>
                <x-ui.table.th width="w-[10%]" sub="Edit | Delete" class="text-left">Aksi</x-ui.table.th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border border-b border-border text-left">
            @forelse ($teachingAssignments as $assignment)
            @php
            $subject = $assignment->subject;
            $teacher = $assignment->staff;
            $teacherName = $teacher?->name_with_title ?: ($teacher?->name ?? null);
            $teacherNip = $teacher?->vault?->nip_encrypted ?: '-';
            @endphp

            <tr class="group transition-colors hover:bg-muted/40">
                {{-- Kolom 1: Mata Pelajaran --}}
                <x-ui.table.td class="text-left">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                            <i data-lucide="book-open" class="size-5"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="font-semibold text-foreground text-sm truncate">{{ $subject?->name ?? '-' }}</div>
                            <div class="text-xs text-secondary mt-0.5">{{ $subject?->code ?? '-' }}</div>
                        </div>
                    </div>
                </x-ui.table.td>

                {{-- Kolom 2: Pengajar --}}
                <x-ui.table.td class="text-left">
                    @if ($teacherName)
                    <div class="font-medium text-foreground text-sm truncate">{{ $teacherName }}</div>
                    <div class="text-xs text-secondary mt-0.5">NIP {{ $teacherNip }}</div>
                    @else
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-amber-50 text-amber-700 border border-amber-200 px-2.5 py-1 text-xs font-medium">
                        Belum Ditentukan
                    </span>
                    @endif
                </x-ui.table.td>

                {{-- Kolom 3: Aksi (Edit | Delete) --}}
                <x-ui.table.td class="text-left">
                    <div class="inline-flex items-center justify-start gap-1.5">
                        <button type="button"
                            title="Edit"
                            hx-get="{{ route('classes.classes.teachers.edit', [$classGroup->id, $assignment->id]) }}"
                            hx-target="#modal-container"
                            hx-select="unset"
                            hx-swap="innerHTML"
                            class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-primary/5 hover:text-primary hover:border-primary/30 transition-colors cursor-pointer">
                            <i data-lucide="pencil" class="size-4 pointer-events-none"></i>
                        </button>

                        <button type="button"
                            title="Hapus"
                            hx-get="{{ route('classes.classes.teachers.confirm-delete', [$classGroup->id, $assignment->id]) }}"
                            hx-target="#modal-container"
                            hx-select="unset"
                            hx-swap="innerHTML"
                            class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-error/10 hover:text-error hover:border-error/30 transition-colors cursor-pointer">
                            <i data-lucide="trash-2" class="size-4 pointer-events-none"></i>
                        </button>
                    </div>
                </x-ui.table.td>
            </tr>
            @empty
            <tr>
                <td colspan="3" class="px-4 py-16 text-center text-secondary">
                    <div class="flex flex-col items-center gap-3">
                        <i data-lucide="inbox" class="size-10 text-border"></i>
                        <p class="font-medium text-sm">Belum ada mata pelajaran yang ditambahkan.</p>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </x-ui.table>

    {{-- ============ 2. MOBILE CARDS ============ --}}
    <div class="lg:hidden divide-y divide-border border-y border-border -mx-5 mt-2 mb-4 text-left">
        @forelse ($teachingAssignments as $assignment)
        @php
        $subject = $assignment->subject;
        $teacher = $assignment->staff;
        $teacherName = $teacher?->name_with_title ?: ($teacher?->name ?? 'Belum Ditentukan');
        $teacherNip = $teacher?->vault?->nip_encrypted ?: '-';
        @endphp

        <div class="px-5 py-4">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                        <i data-lucide="book-open" class="size-5"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="font-semibold text-foreground text-sm truncate">{{ $subject?->name ?? '-' }}</div>
                        <div class="text-xs text-secondary mt-0.5">{{ $subject?->code ?? '-' }}</div>
                    </div>
                </div>
            </div>

            <div class="mt-3 border-y border-border py-2.5 flex items-center justify-between gap-3 text-xs">
                <span class="text-secondary">Pengajar</span>
                <div class="text-right">
                    <div class="font-medium {{ $teacher ? 'text-foreground' : 'text-amber-700' }}">{{ $teacherName }}</div>
                    @if ($teacher)
                    <div class="text-[11px] text-secondary mt-0.5">NIP {{ $teacherNip }}</div>
                    @endif
                </div>
            </div>

            <div class="mt-3 flex items-center justify-start gap-1.5">
                <button type="button"
                    title="Edit"
                    hx-get="{{ route('classes.classes.teachers.edit', [$classGroup->id, $assignment->id]) }}"
                    hx-target="#modal-container"
                    hx-select="unset"
                    hx-swap="innerHTML"
                    class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-primary/5 hover:text-primary hover:border-primary/30 transition-colors cursor-pointer">
                    <i data-lucide="pencil" class="size-4 pointer-events-none"></i>
                </button>

                <button type="button"
                    title="Hapus"
                    hx-get="{{ route('classes.classes.teachers.confirm-delete', [$classGroup->id, $assignment->id]) }}"
                    hx-target="#modal-container"
                    hx-select="unset"
                    hx-swap="innerHTML"
                    class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-error/10 hover:text-error hover:border-error/30 transition-colors cursor-pointer">
                    <i data-lucide="trash-2" class="size-4 pointer-events-none"></i>
                </button>
            </div>
        </div>
        @empty
        <div class="px-4 py-16 text-center text-secondary">
            <div class="flex flex-col items-center gap-3">
                <i data-lucide="inbox" class="size-10 text-border"></i>
                <p class="font-medium text-sm">Belum ada mata pelajaran yang ditambahkan.</p>
            </div>
        </div>
        @endforelse
    </div>

    <x-ui.pagination :paginator="$teachingAssignments" hxTarget="#class-teachers-container" hxPageName="teacher_page" />

    <script>
        if (typeof lucide !== 'undefined') lucide.createIcons();
    </script>
</div>
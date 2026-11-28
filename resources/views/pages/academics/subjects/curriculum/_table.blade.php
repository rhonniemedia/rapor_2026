<div id="curriculum-subjects-container"
    hx-get="{{ $listUrl ?? request()->fullUrl() }}"
    hx-trigger="refreshCurriculumSubjectsList from:body"
    hx-select="#curriculum-subjects-container"
    hx-swap="outerHTML"
    hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}'>

    {{-- ============ 1. DESKTOP TABLE ============ --}}
    <x-ui.table>
        <thead>
            <tr class="border-b border-border">
                <x-ui.table.th width="w-[30%]" sub="Nama | Kode">Kurikulum</x-ui.table.th>
                <x-ui.table.th width="w-[30%]" sub="Mapel | Kelompok">Mata Pelajaran</x-ui.table.th>
                <x-ui.table.th width="w-[15%]" sub="10 | 11 | 12">Tingkat</x-ui.table.th>
                <x-ui.table.th width="w-[15%]" sub="Di rapor">Urutan</x-ui.table.th>
                <x-ui.table.th width="w-[10%]" sub="Kelola">Aksi</x-ui.table.th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border border-b border-border">
            @forelse ($curriculumSubjects as $r)
            <tr id="row-curriculum-subject-{{ $r->id }}" class="group transition-colors hover:bg-muted/40">
                <x-ui.table.td>
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="size-10 rounded-xl bg-primary/10 flex items-center justify-center shrink-0">
                            <i data-lucide="swatch-book" class="size-5 text-primary"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <x-ui.table.text :text="$r->curriculum?->name ?? '-'" class="font-semibold text-foreground text-sm" />
                            <div class="text-xs text-secondary mt-1 font-mono font-semibold text-foreground/80 truncate">
                                {{ $r->curriculum?->code ?? '-' }}
                            </div>
                        </div>
                    </div>
                </x-ui.table.td>

                <x-ui.table.td>
                    <div class="text-sm font-medium text-foreground truncate">{{ $r->subject?->name ?? '-' }}</div>
                    <div class="flex items-center gap-1.5 text-xs text-secondary mt-1 min-w-0">
                        <span class="font-mono">{{ $r->subject?->code ?? '-' }}</span>
                        @if ($r->subjectGroup)
                        <span class="text-secondary/50">•</span>
                        <span class="truncate">{{ $r->subjectGroup->name }}</span>
                        @endif
                    </div>
                </x-ui.table.td>

                <x-ui.table.td>
                    <span class="inline-flex items-center rounded-md bg-primary/10 text-primary px-2 py-0.5 text-xs font-semibold">
                        {{ $r->gradeLabel() }}
                    </span>
                </x-ui.table.td>

                <x-ui.table.td>
                    <span class="inline-flex items-center justify-center size-8 rounded-lg bg-slate-100 text-slate-700 border border-slate-200 text-xs font-bold">
                        {{ $r->sort_order }}
                    </span>
                </x-ui.table.td>

                <x-ui.table.td>
                    @include('pages.academics.subjects.curriculum._actions', ['r' => $r])
                </x-ui.table.td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="px-4 py-16 text-center text-secondary">
                    <div class="flex flex-col items-center gap-3">
                        <i data-lucide="inbox" class="size-10 text-border"></i>
                        <p class="font-medium text-sm">Belum ada relasi kurikulum.</p>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </x-ui.table>

    {{-- ============ 2. MOBILE CARDS ============ --}}
    <div class="lg:hidden divide-y divide-border border-y border-border -mx-5 mt-2 mb-4">
        @forelse ($curriculumSubjects as $r)
        <div id="card-curriculum-subject-{{ $r->id }}" class="px-5 py-4">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="size-10 rounded-xl bg-primary/10 flex items-center justify-center shrink-0">
                        <i data-lucide="swatch-book" class="size-5 text-primary"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="font-semibold text-foreground text-sm truncate">{{ $r->curriculum?->name ?? '-' }}</div>
                        <p class="text-xs text-secondary mt-1 truncate font-mono">{{ $r->curriculum?->code ?? '-' }}</p>
                    </div>
                </div>
                <span class="shrink-0 rounded-md bg-primary/10 text-primary px-2 py-0.5 text-xs font-semibold">
                    {{ $r->gradeLabel() }}
                </span>
            </div>

            <div class="mt-3 border-y border-border divide-y divide-border text-xs">
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <p class="text-secondary flex items-center gap-1.5"><i data-lucide="book-open" class="size-3.5 text-secondary/50"></i>Mapel</p>
                    <p class="font-medium text-foreground text-right">{{ $r->subject?->name ?? '-' }}</p>
                </div>
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <p class="text-secondary flex items-center gap-1.5"><i data-lucide="layers" class="size-3.5 text-secondary/50"></i>Kelompok</p>
                    <p class="font-medium text-foreground text-right">{{ $r->subjectGroup?->name ?? '-' }}</p>
                </div>
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <p class="text-secondary flex items-center gap-1.5"><i data-lucide="list-ordered" class="size-3.5 text-secondary/50"></i>Urutan</p>
                    <p class="font-medium text-foreground">{{ $r->sort_order }}</p>
                </div>
            </div>

            <div class="mt-3 flex items-center justify-end">
                @include('pages.academics.subjects.curriculum._actions', ['r' => $r])
            </div>
        </div>
        @empty
        <div class="px-4 py-16 text-center text-secondary">
            <div class="flex flex-col items-center gap-3">
                <i data-lucide="inbox" class="size-10 text-border"></i>
                <p class="font-medium text-sm">Belum ada relasi kurikulum.</p>
            </div>
        </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    <x-ui.pagination :paginator="$curriculumSubjects" hxTarget="#curriculum-subjects-container" hxPageName="cs_page" />

    <script>
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    </script>
</div>
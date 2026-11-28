<div id="groups-container"
    hx-get="{{ $listUrl ?? request()->fullUrl() }}"
    hx-trigger="refreshGroupsList from:body"
    hx-select="#groups-container"
    hx-swap="outerHTML"
    hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}'>

    {{-- ============ 1. DESKTOP TABLE ============ --}}
    <x-ui.table>
        <thead>
            <tr class="border-b border-border">
                <x-ui.table.th width="w-[50%]" sub="Nama | Kode">Kelompok</x-ui.table.th>
                <x-ui.table.th width="w-[40%]" sub="Kurikulum | Kelas">Pemakaian</x-ui.table.th>
                <x-ui.table.th width="w-[10%]" sub="Kelola">Aksi</x-ui.table.th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border border-b border-border">
            @forelse ($groups as $g)
            <tr id="row-group-{{ $g->id }}" class="group transition-colors hover:bg-muted/40">
                <x-ui.table.td>
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="size-10 rounded-xl bg-primary/10 flex items-center justify-center shrink-0">
                            <i data-lucide="layers" class="size-5 text-primary"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <x-ui.table.text :text="$g->name" class="font-semibold text-foreground text-sm" />
                            <div class="text-xs text-secondary mt-1 font-mono font-semibold text-foreground/80 truncate">
                                {{ $g->code }}
                            </div>
                        </div>
                    </div>
                </x-ui.table.td>

                <x-ui.table.td>
                    <div class="text-sm font-medium text-foreground">{{ $g->curriculum_subjects_count }} relasi kurikulum</div>
                    <div class="text-xs text-secondary mt-1 truncate">
                        {{ $g->class_group_subjects_count }} mapel kelas
                    </div>
                </x-ui.table.td>

                <x-ui.table.td>
                    @include('pages.academics.subjects.group._actions', ['g' => $g])
                </x-ui.table.td>
            </tr>
            @empty
            <tr>
                <td colspan="3" class="px-4 py-16 text-center text-secondary">
                    <div class="flex flex-col items-center gap-3">
                        <i data-lucide="inbox" class="size-10 text-border"></i>
                        <p class="font-medium text-sm">Belum ada kelompok mata pelajaran.</p>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </x-ui.table>

    {{-- ============ 2. MOBILE CARDS ============ --}}
    <div class="lg:hidden divide-y divide-border border-y border-border -mx-5 mt-2 mb-4">
        @forelse ($groups as $g)
        <div id="card-group-{{ $g->id }}" class="px-5 py-4">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="size-10 rounded-xl bg-primary/10 flex items-center justify-center shrink-0">
                        <i data-lucide="layers" class="size-5 text-primary"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="font-semibold text-foreground text-sm truncate">{{ $g->name }}</div>
                        <p class="text-xs text-secondary mt-1 truncate font-mono">{{ $g->code }}</p>
                    </div>
                </div>
            </div>

            <div class="mt-3 border-y border-border divide-y divide-border text-xs">
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <p class="text-secondary flex items-center gap-1.5"><i data-lucide="swatch-book" class="size-3.5 text-secondary/50"></i>Relasi Kurikulum</p>
                    <p class="font-medium text-foreground">{{ $g->curriculum_subjects_count }} relasi</p>
                </div>
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <p class="text-secondary flex items-center gap-1.5"><i data-lucide="book-open" class="size-3.5 text-secondary/50"></i>Mapel Kelas</p>
                    <p class="font-medium text-foreground">{{ $g->class_group_subjects_count }} mapel</p>
                </div>
            </div>

            <div class="mt-3 flex items-center justify-end">
                @include('pages.academics.subjects.group._actions', ['g' => $g])
            </div>
        </div>
        @empty
        <div class="px-4 py-16 text-center text-secondary">
            <div class="flex flex-col items-center gap-3">
                <i data-lucide="inbox" class="size-10 text-border"></i>
                <p class="font-medium text-sm">Belum ada kelompok mata pelajaran.</p>
            </div>
        </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    <x-ui.pagination :paginator="$groups" hxTarget="#groups-container" hxPageName="group_page" />

    <script>
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    </script>
</div>
<div id="extracurriculars-container"
    hx-get="{{ $listUrl ?? request()->fullUrl() }}"
    hx-trigger="refreshExtracurricularsList from:body"
    hx-select="#extracurriculars-container"
    hx-swap="outerHTML"
    hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}'>

    {{-- ============ 1. DESKTOP TABLE ============ --}}
    <x-ui.table>
        <thead>
            <tr class="border-b border-border text-left">
                <x-ui.table.th width="w-[30]" sub="Nama Kegiatan" class="text-left">Ekstrakurikuler</x-ui.table.th>
                <x-ui.table.th width="w-[30]" sub="Keterangan Kegiatan" class="text-left">Deskripsi</x-ui.table.th>
                <x-ui.table.th width="w-[30]" sub="Aktif | Arsip" class="text-left">Status</x-ui.table.th>
                <x-ui.table.th width="w-[10%]" sub="Kelola" class="text-left">Aksi</x-ui.table.th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border border-b border-border text-left">
            @forelse ($extracurriculars as $e)
            <tr id="row-extracurricular-{{ $e->id }}" class="group transition-colors hover:bg-muted/40">
                {{-- Kolom 1: Nama Ekstrakurikuler --}}
                <x-ui.table.td class="text-left">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="size-10 rounded-xl bg-primary/10 flex items-center justify-center shrink-0">
                            <i data-lucide="trophy" class="size-5 text-primary"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <x-ui.table.text :text="$e->name" class="font-semibold text-foreground text-sm" />
                        </div>
                    </div>
                </x-ui.table.td>

                {{-- Kolom 2: Deskripsi --}}
                <x-ui.table.td class="text-left">
                    <div class="text-sm text-foreground truncate" title="{{ $e->description ?? '' }}">
                        {{ $e->description ?: '-' }}
                    </div>
                </x-ui.table.td>

                {{-- Kolom 3: Status --}}
                <x-ui.table.td class="text-left">
                    @if ($e->isActive())
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-1 text-xs font-semibold">
                        <span class="size-1.5 rounded-full bg-emerald-500"></span>Aktif
                    </span>
                    @else
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200 px-2.5 py-1 text-xs font-semibold">
                        <span class="size-1.5 rounded-full bg-slate-400"></span>Arsip
                    </span>
                    @endif
                </x-ui.table.td>

                {{-- Kolom 4: Aksi (Edit & Hapus) --}}
                <x-ui.table.td class="text-left">
                    <div class="inline-flex items-center justify-start gap-1.5">
                        <button type="button"
                            title="Edit Ekstrakurikuler"
                            hx-get="{{ route('academics.extracurriculars.edit', $e->id) }}"
                            hx-target="#modal-container"
                            hx-select="unset"
                            hx-swap="innerHTML"
                            class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-primary/5 hover:text-primary hover:border-primary/30 transition-colors cursor-pointer">
                            <i data-lucide="square-pen" class="size-4 pointer-events-none"></i>
                        </button>

                        <button type="button"
                            title="Hapus Ekstrakurikuler"
                            hx-get="{{ route('academics.extracurriculars.confirm-delete', $e->id) }}"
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
                <td colspan="4" class="px-4 py-16 text-center text-secondary">
                    <div class="flex flex-col items-center gap-3">
                        <i data-lucide="inbox" class="size-10 text-border"></i>
                        <p class="font-medium text-sm">Belum ada data ekstrakurikuler.</p>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </x-ui.table>

    {{-- ============ 2. MOBILE CARDS ============ --}}
    <div class="lg:hidden divide-y divide-border border-y border-border -mx-5 mt-2 mb-4 text-left">
        @forelse ($extracurriculars as $e)
        <div id="card-extracurricular-{{ $e->id }}" class="px-5 py-4">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="size-10 rounded-xl bg-primary/10 flex items-center justify-center shrink-0">
                        <i data-lucide="trophy" class="size-5 text-primary"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="font-semibold text-foreground text-sm truncate">{{ $e->name }}</div>
                    </div>
                </div>
                @if ($e->isActive())
                <span class="shrink-0 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-1 text-xs font-semibold">Aktif</span>
                @else
                <span class="shrink-0 rounded-full bg-slate-100 text-slate-600 border border-slate-200 px-2.5 py-1 text-xs font-semibold">Arsip</span>
                @endif
            </div>

            <div class="mt-3 border-y border-border divide-y divide-border text-xs">
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <p class="text-secondary flex items-center gap-1.5"><i data-lucide="file-text" class="size-3.5 text-secondary/50"></i>Deskripsi</p>
                    <p class="font-medium text-foreground text-right">{{ $e->description ?: '-' }}</p>
                </div>
            </div>

            <div class="mt-3 flex items-center justify-start gap-1.5">
                <button type="button"
                    title="Edit Ekstrakurikuler"
                    hx-get="{{ route('academics.extracurriculars.edit', $e->id) }}"
                    hx-target="#modal-container"
                    hx-select="unset"
                    hx-swap="innerHTML"
                    class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-primary/5 hover:text-primary hover:border-primary/30 transition-colors cursor-pointer">
                    <i data-lucide="square-pen" class="size-4 pointer-events-none"></i>
                </button>

                <button type="button"
                    title="Hapus Ekstrakurikuler"
                    hx-get="{{ route('academics.extracurriculars.confirm-delete', $e->id) }}"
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
                <p class="font-medium text-sm">Belum ada data ekstrakurikuler.</p>
            </div>
        </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    <x-ui.pagination :paginator="$extracurriculars" hxTarget="#extracurriculars-container" />

    <script>
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    </script>
</div>
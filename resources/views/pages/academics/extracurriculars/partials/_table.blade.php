<div id="extracurriculars-container"
    hx-get="{{ $listUrl ?? request()->fullUrl() }}"
    hx-trigger="refreshExtracurricularsList from:body"
    hx-select="#extracurriculars-container"
    hx-swap="outerHTML"
    hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}'>

    {{-- ============ 1. DESKTOP TABLE ============ --}}
    <x-ui.table>
        <thead>
            <tr class="border-b border-border">
                <x-ui.table.th width="w-[35%]" sub="Nama | Pembina">Ekstrakurikuler</x-ui.table.th>
                <x-ui.table.th width="w-[35%]" sub="Kegiatan Ekstrakurikuler">Deskripsi</x-ui.table.th>
                <x-ui.table.th width="w-[20%]" sub="Aktif | Arsip">Status</x-ui.table.th>
                <x-ui.table.th width="w-[10%]" sub="Kelola">Aksi</x-ui.table.th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border border-b border-border">
            @forelse ($extracurriculars as $e)
            @php
            $supervisor = $e->supervisors->first();
            $supervisorName = $supervisor?->staff?->name_with_title
            ?: ($supervisor?->staff?->name ?? 'Belum ditetapkan');
            @endphp
            <tr id="row-extracurricular-{{ $e->id }}" class="group transition-colors hover:bg-muted/40">
                {{-- Kolom 1: Ekstrakurikuler (Nama | Pembina) --}}
                <x-ui.table.td>
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="size-10 rounded-xl bg-primary/10 flex items-center justify-center shrink-0">
                            <i data-lucide="trophy" class="size-5 text-primary"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <x-ui.table.text :text="$e->name" class="font-semibold text-foreground text-sm" />
                            <div class="text-xs text-secondary mt-1 truncate">
                                Pembina: <span class="font-medium text-foreground/85">{{ $supervisorName }}</span>
                            </div>
                        </div>
                    </div>
                </x-ui.table.td>

                {{-- Kolom 2: Deskripsi --}}
                <x-ui.table.td>
                    <div class="text-sm text-foreground truncate" title="{{ $e->description ?? '' }}">
                        {{ $e->description ?: '-' }}
                    </div>
                </x-ui.table.td>

                {{-- Kolom 3: Status --}}
                <x-ui.table.td>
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

                {{-- Kolom 4: Aksi --}}
                <x-ui.table.td>
                    @include('pages.academics.extracurriculars.partials._actions', ['e' => $e])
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
    <div class="lg:hidden divide-y divide-border border-y border-border -mx-5 mt-2 mb-4">
        @forelse ($extracurriculars as $e)
        @php
        $supervisor = $e->supervisors->first();
        $supervisorName = $supervisor?->staff?->name_with_title
        ?: ($supervisor?->staff?->name ?? 'Belum ditetapkan');
        @endphp
        <div id="card-extracurricular-{{ $e->id }}" class="px-5 py-4">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="size-10 rounded-xl bg-primary/10 flex items-center justify-center shrink-0">
                        <i data-lucide="trophy" class="size-5 text-primary"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="font-semibold text-foreground text-sm truncate">{{ $e->name }}</div>
                        <p class="text-xs text-secondary mt-1 truncate">{{ $supervisorName }}</p>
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

            <div class="mt-3 flex items-center justify-end">
                @include('pages.academics.extracurriculars.partials._actions', ['e' => $e])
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
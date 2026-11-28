<div id="major-subjects-container"
    hx-get="{{ $listUrl ?? request()->fullUrl() }}"
    hx-trigger="refreshMajorSubjectsList from:body"
    hx-select="#major-subjects-container"
    hx-swap="outerHTML"
    hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}'>

    {{-- ============ 1. DESKTOP TABLE ============ --}}
    <x-ui.table>
        <thead>
            <tr class="border-b border-border">
                <x-ui.table.th width="w-[35%]" sub="Nama | Jurusan">Mata Pelajaran</x-ui.table.th>
                <x-ui.table.th width="w-[30%]" sub="Konsentrasi Keahlian">Jurusan</x-ui.table.th>
                <x-ui.table.th width="w-[25%]" sub="Wajib | Pilihan">Kurikulum &amp; Status</x-ui.table.th>
                <x-ui.table.th width="w-[10%]" sub="Kelola">Aksi</x-ui.table.th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border border-b border-border">
            @forelse ($majorSubjects as $r)
            @php
            $isRequired = $r->type === \App\Models\Rapor\ConcentrationSubject::TYPE_REQUIRED;
            $badgeClass = $isRequired
            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
            : 'bg-sky-50 text-sky-700 border-sky-200';
            $dotClass = $isRequired ? 'bg-emerald-500' : 'bg-sky-500';
            $majorLabel = $r->concentration?->alias ?: ($r->concentration?->code ?: '-');
            @endphp
            <tr id="row-major-subject-{{ $r->id }}" class="group transition-colors hover:bg-muted/40">
                {{-- Kolom 1: Mata Pelajaran (Nama | Jurusan) --}}
                <x-ui.table.td>
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="size-10 rounded-xl bg-primary/10 flex items-center justify-center shrink-0">
                            <i data-lucide="book-open" class="size-5 text-primary"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <x-ui.table.text :text="$r->subject?->name ?? '-'" class="font-semibold text-foreground text-sm" />
                            <div class="flex items-center gap-1.5 text-xs text-secondary mt-1 min-w-0">
                                <span class="font-mono font-semibold text-foreground/80">{{ $r->subject?->code ?? '-' }}</span>
                                <span class="text-secondary/50">•</span>
                                <span class="truncate">{{ $r->concentration?->name ?? '-' }}</span>
                            </div>
                        </div>
                    </div>
                </x-ui.table.td>

                {{-- Kolom 2: Jurusan (Konsentrasi Keahlian) --}}
                <x-ui.table.td>
                    <div class="text-sm font-medium text-foreground truncate">{{ $r->concentration?->name ?? '-' }}</div>
                    <div class="text-xs text-secondary mt-1 font-mono truncate">{{ $majorLabel }}</div>
                </x-ui.table.td>

                {{-- Kolom 3: Kurikulum & Status (Wajib | Pilihan) --}}
                <x-ui.table.td>
                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold {{ $badgeClass }}">
                        <span class="size-1.5 rounded-full {{ $dotClass }}"></span>{{ $r->typeLabel() }}
                    </span>
                    @if ($r->curriculum)
                    <div class="text-xs text-secondary mt-1 truncate">
                        Kurikulum: <span class="font-medium text-foreground">{{ $r->curriculum->name }}</span>
                    </div>
                    @endif
                </x-ui.table.td>

                {{-- Kolom 4: Aksi (Kelola) --}}
                <x-ui.table.td>
                    @include('pages.academics.subjects.major._actions', ['r' => $r])
                </x-ui.table.td>
            </tr>
            @empty
            <tr>
                <td colspan="4" class="px-4 py-16 text-center text-secondary">
                    <div class="flex flex-col items-center gap-3">
                        <i data-lucide="inbox" class="size-10 text-border"></i>
                        <p class="font-medium text-sm">Belum ada relasi jurusan.</p>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </x-ui.table>

    {{-- ============ 2. MOBILE CARDS ============ --}}
    <div class="lg:hidden divide-y divide-border border-y border-border -mx-5 mt-2 mb-4">
        @forelse ($majorSubjects as $r)
        @php
        $isRequired = $r->type === \App\Models\Rapor\ConcentrationSubject::TYPE_REQUIRED;
        $badgeClass = $isRequired
        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
        : 'bg-sky-50 text-sky-700 border-sky-200';
        @endphp
        <div id="card-major-subject-{{ $r->id }}" class="px-5 py-4">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="size-10 rounded-xl bg-primary/10 flex items-center justify-center shrink-0">
                        <i data-lucide="book-open" class="size-5 text-primary"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="font-semibold text-foreground text-sm truncate">{{ $r->subject?->name ?? '-' }}</div>
                        <p class="text-xs text-secondary mt-1 truncate">{{ $r->concentration?->name ?? '-' }}</p>
                    </div>
                </div>
                <span class="shrink-0 rounded-full border px-2.5 py-1 text-xs font-semibold {{ $badgeClass }}">{{ $r->typeLabel() }}</span>
            </div>

            <div class="mt-3 border-y border-border divide-y divide-border text-xs">
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <p class="text-secondary flex items-center gap-1.5"><i data-lucide="graduation-cap" class="size-3.5 text-secondary/50"></i>Jurusan</p>
                    <p class="font-medium text-foreground text-right">{{ $r->concentration?->name ?? '-' }}</p>
                </div>
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <p class="text-secondary flex items-center gap-1.5"><i data-lucide="swatch-book" class="size-3.5 text-secondary/50"></i>Kurikulum</p>
                    <p class="font-medium text-foreground text-right">{{ $r->curriculum?->name ?? 'Semua / Umum' }}</p>
                </div>
            </div>

            <div class="mt-3 flex items-center justify-end">
                @include('pages.academics.subjects.major._actions', ['r' => $r])
            </div>
        </div>
        @empty
        <div class="px-4 py-16 text-center text-secondary">
            <div class="flex flex-col items-center gap-3">
                <i data-lucide="inbox" class="size-10 text-border"></i>
                <p class="font-medium text-sm">Belum ada relasi jurusan.</p>
            </div>
        </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    <x-ui.pagination :paginator="$majorSubjects" hxTarget="#major-subjects-container" hxPageName="ms_page" />

    <script>
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    </script>
</div>
<div id="curriculum-subjects-container"
    hx-get="{{ $listUrl ?? request()->fullUrl() }}"
    hx-trigger="refreshCurriculumSubjectsList from:body"
    hx-select="#curriculum-subjects-container"
    hx-swap="outerHTML"
    hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}'>

    {{-- ============ 1. DESKTOP TABLE (4 KOLOM) ============ --}}
    <x-ui.table>
        <thead>
            <tr class="border-b border-border">
                <x-ui.table.th width="w-[30%]" sub="Mapel | Kurikulum & Kelompok">Mata Pelajaran</x-ui.table.th>
                <x-ui.table.th width="w-[30%]" sub="Tingkat | Konsentrasi">Tingkat &amp; Jurusan</x-ui.table.th>
                <x-ui.table.th width="w-[30%]" sub="Wajib/Pilihan | Urutan">Status &amp; Urutan</x-ui.table.th>
                <x-ui.table.th width="w-[10%]" sub="Kelola">Aksi</x-ui.table.th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border border-b border-border">
            @forelse ($curriculumSubjects as $r)
            @php
            $isRequired = $r->type === \App\Models\Rapor\CurriculumSubject::TYPE_REQUIRED;
            $badgeClass = $isRequired
            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
            : 'bg-sky-50 text-sky-700 border-sky-200';
            $dotClass = $isRequired ? 'bg-emerald-500' : 'bg-sky-500';
            $majorLabel = $r->concentration
            ? ($r->concentration->alias ?: $r->concentration->code)
            : 'Semua Jurusan';
            @endphp
            <tr id="row-curriculum-subject-{{ $r->id }}" class="group transition-colors hover:bg-muted/40">
                {{-- Kolom 1: Mata Pelajaran + Badge Kode Kurikulum --}}
                <x-ui.table.td>
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="size-10 rounded-xl bg-primary/10 flex items-center justify-center shrink-0">
                            <i data-lucide="book-open" class="size-5 text-primary"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2 min-w-0">
                                <x-ui.table.text :text="$r->subject?->name ?? '-'" class="font-semibold text-foreground text-sm" />
                                @if ($r->curriculum?->code)
                                <span class="shrink-0 inline-flex items-center rounded-md bg-indigo-50 text-indigo-700 border border-indigo-200 px-1.5 py-0.5 text-[11px] font-mono font-semibold"
                                    title="{{ $r->curriculum->name }}">
                                    {{ $r->curriculum->code }}
                                </span>
                                @endif
                            </div>
                            <div class="flex items-center gap-1.5 text-xs text-secondary mt-1 min-w-0">
                                <span class="font-mono font-semibold text-foreground/80">{{ $r->subject?->code ?? '-' }}</span>
                                @if ($r->subjectGroup)
                                <span class="text-secondary/50">•</span>
                                <span class="truncate">{{ $r->subjectGroup->name }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </x-ui.table.td>

                {{-- Kolom 2: Tingkat & Jurusan --}}
                <x-ui.table.td>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="inline-flex items-center rounded-md bg-primary/10 text-primary px-2 py-0.5 text-xs font-semibold">
                            {{ $r->gradeLabel() }}
                        </span>
                        <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {{ $r->concentration ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                            {{ $majorLabel }}
                        </span>
                    </div>
                    @if ($r->concentration?->name)
                    <div class="text-xs text-secondary mt-1 truncate" title="{{ $r->concentration->name }}">
                        {{ $r->concentration->name }}
                    </div>
                    @endif
                </x-ui.table.td>

                {{-- Kolom 3: Status & Urutan --}}
                <x-ui.table.td>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                            <span class="size-1.5 rounded-full {{ $dotClass }}"></span>{{ $r->typeLabel() }}
                        </span>
                        <span class="inline-flex items-center justify-center size-7 rounded-lg bg-slate-100 text-slate-700 border border-slate-200 text-xs font-bold"
                            title="Urutan di rapor">
                            {{ $r->sort_order }}
                        </span>
                    </div>
                </x-ui.table.td>

                {{-- Kolom 4: Aksi --}}
                <x-ui.table.td>
                    <div hx-select="unset">
                        @include('pages.academics.subjects.curriculum._actions', ['r' => $r])
                    </div>
                </x-ui.table.td>
            </tr>
            @empty
            <tr>
                <td colspan="4" class="px-4 py-16 text-center text-secondary">
                    <div class="flex flex-col items-center gap-3">
                        <i data-lucide="inbox" class="size-10 text-border"></i>
                        <p class="font-medium text-sm">Belum ada data struktur kurikulum.</p>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </x-ui.table>

    {{-- ============ 2. MOBILE CARDS ============ --}}
    <div class="lg:hidden divide-y divide-border border-y border-border -mx-5 mt-2 mb-4">
        @forelse ($curriculumSubjects as $r)
        @php
        $isRequired = $r->type === \App\Models\Rapor\CurriculumSubject::TYPE_REQUIRED;
        $badgeClass = $isRequired
        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
        : 'bg-sky-50 text-sky-700 border-sky-200';
        @endphp
        <div id="card-curriculum-subject-{{ $r->id }}" class="px-5 py-4">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="size-10 rounded-xl bg-primary/10 flex items-center justify-center shrink-0">
                        <i data-lucide="book-open" class="size-5 text-primary"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="font-semibold text-foreground text-sm truncate">{{ $r->subject?->name ?? '-' }}</span>
                            @if ($r->curriculum?->code)
                            <span class="shrink-0 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-200 px-1.5 py-0.5 text-[11px] font-mono font-semibold">
                                {{ $r->curriculum->code }}
                            </span>
                            @endif
                        </div>
                        <p class="text-xs text-secondary mt-1 truncate font-mono">{{ $r->subject?->code ?? '-' }}</p>
                    </div>
                </div>
                <span class="shrink-0 rounded-md bg-primary/10 text-primary px-2 py-0.5 text-xs font-semibold">
                    {{ $r->gradeLabel() }}
                </span>
            </div>

            <div class="mt-3 border-y border-border divide-y divide-border text-xs">
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <p class="text-secondary flex items-center gap-1.5"><i data-lucide="graduation-cap" class="size-3.5 text-secondary/50"></i>Jurusan</p>
                    <p class="font-medium text-foreground text-right">{{ $r->concentration?->name ?? 'Semua Jurusan (Umum)' }}</p>
                </div>
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <p class="text-secondary flex items-center gap-1.5"><i data-lucide="layers" class="size-3.5 text-secondary/50"></i>Kelompok</p>
                    <p class="font-medium text-foreground text-right">{{ $r->subjectGroup?->name ?? '-' }}</p>
                </div>
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <p class="text-secondary flex items-center gap-1.5"><i data-lucide="check-circle-2" class="size-3.5 text-secondary/50"></i>Status &amp; Urutan</p>
                    <div class="flex items-center gap-2">
                        <span class="rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $badgeClass }}">{{ $r->typeLabel() }}</span>
                        <span class="font-bold text-foreground">#{{ $r->sort_order }}</span>
                    </div>
                </div>
            </div>

            <div class="mt-3 flex items-center justify-end">
                <div hx-select="unset">
                    @include('pages.academics.subjects.curriculum._actions', ['r' => $r])
                </div>
            </div>
        </div>
        @empty
        <div class="px-4 py-16 text-center text-secondary">
            <div class="flex flex-col items-center gap-3">
                <i data-lucide="inbox" class="size-10 text-border"></i>
                <p class="font-medium text-sm">Belum ada data struktur kurikulum.</p>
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
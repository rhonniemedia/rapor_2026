@extends('layouts.main.app')

@section('title', 'Kelas Ajar')
@section('page_title', 'Kelas Ajar')
@section('page_subtitle', 'Rombongan belajar dan mata pelajaran yang Anda ampu')

@section('content')
@php
$barClass = fn (int $pct, int $scored) => $pct >= 100 ? 'bg-emerald-500' : ($scored > 0 ? 'bg-amber-500' : 'bg-slate-300');
$badge = function (int $pct, int $scored) {
if ($pct >= 100) return ['Lengkap', 'bg-emerald-50 text-emerald-600 border-emerald-200', 'check'];
if ($scored > 0) return ['Sebagian', 'bg-amber-50 text-amber-600 border-amber-200', 'ellipsis'];
return ['Belum diisi', 'bg-rose-50 text-rose-600 border-rose-200', 'x'];
};
@endphp

<div class="px-4 py-6 sm:px-6 md:p-8">

    {{-- 1. PAGE HEADER --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div class="min-w-0 max-w-2xl">
            <h1 class="text-2xl md:text-3xl font-bold text-foreground tracking-tight mb-1">Kelas Ajar</h1>
            <p class="text-xs sm:text-sm text-secondary leading-relaxed">
                Daftar rombongan belajar dan mata pelajaran yang Anda ampu pada semester yang sedang dipilih, lengkap dengan progres input nilai akhir.
            </p>
        </div>

        <a href="{{ route('teaching.classes.index') }}"
            title="Segarkan halaman"
            class="inline-flex items-center justify-center gap-2 h-10 sm:h-11 px-4 rounded-full border border-border bg-white text-foreground font-semibold text-xs sm:text-sm hover:border-primary hover:text-primary transition-all whitespace-nowrap shrink-0">
            <i data-lucide="refresh-cw" class="size-4 shrink-0"></i>
            <span>Segarkan</span>
        </a>
    </div>

    @if (session('warning'))
    <div class="mb-4 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        <i data-lucide="triangle-alert" class="mt-0.5 size-4 shrink-0 text-amber-600"></i>
        <p class="leading-relaxed">{{ session('warning') }}</p>
    </div>
    @endif

    @if (! $semester)
    <div class="bg-white rounded-2xl border border-border p-8 sm:p-12 text-center shadow-2xs">
        <div class="mx-auto size-12 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center">
            <i data-lucide="calendar-off" class="size-6"></i>
        </div>
        <h3 class="mt-4 text-base sm:text-lg font-bold text-foreground">Periode Semester Belum Dipilih</h3>
        <p class="mt-1 text-xs sm:text-sm text-secondary max-w-md mx-auto leading-relaxed">
            Pilih Tahun Ajaran dan Semester pada bilah atas terlebih dahulu.
        </p>
    </div>

    @elseif ($summary['assignments'] === 0)
    <div class="bg-white rounded-2xl border border-dashed border-border px-6 py-16 text-center">
        <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-slate-50 text-secondary ring-1 ring-border">
            <i data-lucide="inbox" class="size-5"></i>
        </div>
        <p class="mt-4 text-sm font-semibold text-foreground">Belum ada penugasan mengajar</p>
        <p class="mx-auto mt-1 max-w-md text-xs text-secondary leading-relaxed">
            Anda belum ditugaskan mengajar mata pelajaran apa pun pada semester ini. Hubungi admin bila ini tidak sesuai.
        </p>
    </div>

    @else

    {{-- 2. RINGKASAN PROGRES --}}
    @php $sp = $summary['percent']; @endphp
    <div class="bg-white rounded-2xl border border-border p-4 sm:p-5 md:p-6 shadow-2xs mb-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start sm:items-center gap-3 sm:gap-3.5 min-w-0">
                <div class="size-10 rounded-xl {{ $sp >= 100 ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600' }} flex items-center justify-center shrink-0">
                    <i data-lucide="{{ $sp >= 100 ? 'circle-check' : 'clipboard-list' }}" class="size-5"></i>
                </div>
                <div class="min-w-0">
                    <h2 class="text-base sm:text-lg font-bold text-foreground leading-snug">
                        @if ($sp >= 100)
                        Seluruh nilai akhir sudah terisi
                        @else
                        Nilai akhir baru terisi {{ $sp }}%
                        @endif
                    </h2>
                    <p class="text-xs sm:text-sm text-secondary mt-0.5 leading-relaxed">
                        {{ $summary['filled'] }} dari {{ $summary['target'] }} nilai siswa,
                        {{ $summary['complete'] }} dari {{ $summary['assignments'] }} penugasan sudah lengkap.
                    </p>
                </div>
            </div>
            <div class="sm:w-64 shrink-0">
                <div class="h-2.5 rounded-full bg-slate-100 overflow-hidden">
                    <div class="h-full rounded-full {{ $barClass($sp, $summary['filled']) }}" style="width: {{ $sp }}%"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- 3. DAFTAR PENUGASAN --}}
    <div class="bg-white rounded-2xl border border-border p-5 shadow-2xs">

        {{-- ============ TOOLBAR CARI & FILTER (di luar container agar input tidak kehilangan fokus saat swap) ============ --}}
        <form id="assignment-filter" method="GET" action="{{ route('teaching.classes.index') }}"
            hx-get="{{ route('teaching.classes.index') }}"
            hx-target="#assignments-container" hx-select="#assignments-container"
            hx-swap="outerHTML" hx-push-url="true"
            hx-trigger="input delay:400ms, change, submit" hx-sync="this:replace"
            class="mb-4 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">

            <div class="flex items-center gap-3 min-w-0">
                <div class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                    <i data-lucide="book-open-check" class="size-5"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-base font-bold text-foreground leading-snug">Penugasan Mengajar</h3>
                    <p class="text-xs sm:text-sm text-secondary mt-0.5 leading-relaxed">
                        Cari berdasarkan kelas, konsentrasi, atau mata pelajaran, atau filter berdasarkan status.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                {{-- Pencarian --}}
                <div class="relative flex-1 lg:flex-none">
                    <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-secondary"></i>
                    <input id="assignment-search" type="text" name="q" value="{{ $filters['q'] }}"
                        placeholder="Cari kelas atau mapel..." autocomplete="off"
                        class="h-10 w-full lg:w-64 rounded-xl border border-border bg-white pl-9 pr-9 text-sm text-foreground placeholder:text-secondary/70 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 transition-colors">
                    <button id="assignment-search-clear" type="button" title="Hapus pencarian"
                        class="{{ $filters['q'] === '' ? 'hidden' : '' }} absolute right-2.5 top-1/2 size-5 -translate-y-1/2 inline-flex items-center justify-center rounded-full bg-slate-100 text-secondary hover:bg-slate-200 transition-colors">
                        <i data-lucide="x" class="size-3 pointer-events-none"></i>
                    </button>
                </div>

                {{-- Filter --}}
                <div class="relative shrink-0">
                    <button id="assignment-filter-toggle" type="button" title="Filter"
                        class="relative size-10 inline-flex items-center justify-center rounded-xl border border-border bg-white text-secondary hover:border-primary hover:text-primary transition-colors">
                        <i data-lucide="filter" class="size-4 pointer-events-none"></i>
                        <span id="assignment-filter-dot"
                            class="{{ ($filters['status'] || $filters['grade']) ? '' : 'hidden' }} absolute -right-0.5 -top-0.5 size-2.5 rounded-full bg-primary ring-2 ring-white"></span>
                    </button>

                    <div id="assignment-filter-panel"
                        class="hidden absolute right-0 top-full z-20 mt-2 w-64 rounded-xl border border-border bg-white p-4 shadow-lg">
                        <div class="space-y-3">
                            <div>
                                <label for="filter-status" class="mb-1 block text-xs font-semibold text-foreground">Status</label>
                                <select id="filter-status" name="status"
                                    class="h-9 w-full rounded-lg border border-border bg-white px-2.5 text-sm text-foreground focus:border-primary focus:outline-none">
                                    <option value="">Semua status</option>
                                    <option value="complete" @selected($filters['status']==='complete' )>Lengkap</option>
                                    <option value="partial" @selected($filters['status']==='partial' )>Sebagian</option>
                                    <option value="empty" @selected($filters['status']==='empty' )>Belum diisi</option>
                                </select>
                            </div>
                            <div>
                                <label for="filter-grade" class="mb-1 block text-xs font-semibold text-foreground">Tingkat</label>
                                <select id="filter-grade" name="grade"
                                    class="h-9 w-full rounded-lg border border-border bg-white px-2.5 text-sm text-foreground focus:border-primary focus:outline-none">
                                    <option value="">Semua tingkat</option>
                                    @foreach ($gradeLevels as $g)
                                    <option value="{{ $g }}" @selected($filters['grade']===$g)>Tingkat {{ $g }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button id="assignment-filter-reset" type="button"
                                class="w-full h-9 rounded-lg border border-border text-xs font-semibold text-secondary hover:border-primary hover:text-primary transition-colors">
                                Atur ulang filter
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <div id="assignments-container">

            {{-- ============ DESKTOP TABLE ============ --}}
            <x-ui.table>
                <thead>
                    <tr class="border-b border-border text-left">
                        <x-ui.table.th width="w-[34%]" sub="Kelas | Konsentrasi" class="text-left">Rombongan Belajar</x-ui.table.th>
                        <x-ui.table.th width="w-[30%]" sub="Mata pelajaran yang diampu" class="text-left">Mata Pelajaran</x-ui.table.th>
                        <x-ui.table.th width="w-[24%]" sub="Nilai terisi | Persentase" class="text-left">Progres Nilai</x-ui.table.th>
                        <x-ui.table.th width="w-[12%]" sub="Input nilai" class="text-left">Aksi</x-ui.table.th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border border-b border-border text-left">
                    @forelse ($rows as $r)
                    @php
                    $cg = $r['classGroup'];
                    $subject = $r['subject'];
                    [$label, $badgeClass, $icon] = $badge($r['percent'], $r['scored']);
                    $subjectLabel = $subject->name . (($subject->is_religion_subject && $subject->religion) ? ' (' . ucfirst(strtolower($subject->religion)) . ')' : '');
                    $showUrl = route('teaching.classes.show', $r['assignment']->id);
                    @endphp

                    <tr id="row-assignment-{{ $r['assignment']->id }}" class="group transition-colors hover:bg-muted/40">
                        {{-- Kolom 1: Rombongan Belajar --}}
                        <x-ui.table.td class="text-left">
                            <a href="{{ $showUrl }}" class="flex items-center gap-3 min-w-0 group/link">
                                <div class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                                    <i data-lucide="school" class="size-5"></i>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="font-semibold text-foreground text-sm group-hover/link:text-primary transition-colors truncate">{{ $cg->display_name }}</span>
                                        <span title="{{ $label }}"
                                            class="shrink-0 inline-flex size-5 items-center justify-center rounded-full border {{ $badgeClass }}">
                                            <i data-lucide="{{ $icon }}" class="size-3 pointer-events-none"></i>
                                            <span class="sr-only">{{ $label }}</span>
                                        </span>
                                    </div>
                                    <div class="text-xs text-secondary mt-0.5 truncate">{{ $cg->concentration?->name ?? '-' }}</div>
                                </div>
                            </a>
                        </x-ui.table.td>

                        {{-- Kolom 2: Mata Pelajaran --}}
                        <x-ui.table.td class="text-left">
                            <div class="flex items-center gap-2 min-w-0 text-sm font-medium text-foreground">
                                <i data-lucide="book-open" class="size-4 shrink-0 text-secondary"></i>
                                <span class="truncate">{{ $subjectLabel }}</span>
                            </div>
                        </x-ui.table.td>

                        {{-- Kolom 3: Progres (kecil) --}}
                        <x-ui.table.td class="text-left">
                            <div class="flex items-center gap-2">
                                <div class="h-1.5 w-20 rounded-full bg-slate-100 overflow-hidden shrink-0">
                                    <div class="h-full rounded-full {{ $barClass($r['percent'], $r['scored']) }}" style="width: {{ $r['percent'] }}%"></div>
                                </div>
                                <span class="text-xs font-semibold text-foreground">{{ $r['percent'] }}%</span>
                            </div>
                            <div class="text-[11px] text-secondary mt-1">{{ $r['scored'] }}/{{ $r['total'] }} siswa</div>
                        </x-ui.table.td>

                        {{-- Kolom 4: Aksi --}}
                        <x-ui.table.td class="text-left">
                            <a href="{{ $showUrl }}"
                                title="Input nilai"
                                class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-primary/5 hover:text-primary hover:border-primary/30 transition-colors">
                                <i data-lucide="pencil-line" class="size-4 pointer-events-none"></i>
                            </a>
                        </x-ui.table.td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="px-4 py-16 text-center text-secondary">
                            <div class="flex flex-col items-center gap-3">
                                <i data-lucide="search-x" class="size-10 text-border"></i>
                                <p class="font-medium text-sm">Tidak ada penugasan yang cocok dengan pencarian atau filter.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </x-ui.table>

            {{-- ============ MOBILE CARDS ============ --}}
            <div class="lg:hidden divide-y divide-border border-y border-border -mx-5 text-left">
                @forelse ($rows as $r)
                @php
                $cg = $r['classGroup'];
                $subject = $r['subject'];
                [$label, $badgeClass, $icon] = $badge($r['percent'], $r['scored']);
                $subjectLabel = $subject->name . (($subject->is_religion_subject && $subject->religion) ? ' (' . ucfirst(strtolower($subject->religion)) . ')' : '');
                $showUrl = route('teaching.classes.show', $r['assignment']->id);
                @endphp

                <div id="card-assignment-{{ $r['assignment']->id }}" class="px-5 py-4">
                    <div class="flex items-start justify-between gap-3">
                        <a href="{{ $showUrl }}" class="flex items-center gap-3 min-w-0">
                            <div class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                                <i data-lucide="school" class="size-5"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="font-semibold text-foreground text-sm truncate">{{ $cg->display_name }}</div>
                                <p class="text-xs text-secondary mt-0.5 truncate">{{ $cg->concentration?->name ?? '-' }}</p>
                            </div>
                        </a>
                        <span title="{{ $label }}"
                            class="shrink-0 inline-flex size-6 items-center justify-center rounded-full border {{ $badgeClass }}">
                            <i data-lucide="{{ $icon }}" class="size-3.5 pointer-events-none"></i>
                            <span class="sr-only">{{ $label }}</span>
                        </span>
                    </div>

                    <div class="mt-3 border-y border-border divide-y divide-border text-xs">
                        <div class="flex items-center justify-between gap-3 py-2.5">
                            <span class="text-secondary flex items-center gap-1.5">
                                <i data-lucide="book-open" class="size-3.5 text-secondary/60"></i>Mata Pelajaran
                            </span>
                            <span class="font-medium text-foreground text-right">{{ $subjectLabel }}</span>
                        </div>

                        <div class="flex items-center justify-between gap-3 py-2.5">
                            <span class="text-secondary flex items-center gap-1.5">
                                <i data-lucide="chart-no-axes-column" class="size-3.5 text-secondary/60"></i>Progres Nilai
                            </span>
                            <div class="flex items-center gap-2">
                                <div class="h-1.5 w-16 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full rounded-full {{ $barClass($r['percent'], $r['scored']) }}" style="width: {{ $r['percent'] }}%"></div>
                                </div>
                                <span class="font-semibold text-foreground">{{ $r['scored'] }}/{{ $r['total'] }} ({{ $r['percent'] }}%)</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 flex items-center justify-start">
                        <a href="{{ $showUrl }}"
                            title="Input nilai"
                            class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-primary/5 hover:text-primary hover:border-primary/30 transition-colors">
                            <i data-lucide="pencil-line" class="size-4 pointer-events-none"></i>
                        </a>
                    </div>
                </div>
                @empty
                <div class="px-4 py-16 text-center text-secondary">
                    <div class="flex flex-col items-center gap-3">
                        <i data-lucide="search-x" class="size-10 text-border"></i>
                        <p class="font-medium text-sm">Tidak ada penugasan yang cocok dengan pencarian atau filter.</p>
                    </div>
                </div>
                @endforelse
            </div>

            {{-- Pagination --}}
            <x-ui.pagination :paginator="$rows" hxTarget="#assignments-container" />

            {{-- Re-init ikon setelah container di-swap oleh htmx --}}
            <script>
                if (typeof lucide !== 'undefined') lucide.createIcons();
            </script>
        </div>{{-- /#assignments-container --}}
    </div>

    <script>
        (function() {
            const form = document.getElementById('assignment-filter');
            if (!form) return;

            const panel = document.getElementById('assignment-filter-panel');
            const toggle = document.getElementById('assignment-filter-toggle');
            const dot = document.getElementById('assignment-filter-dot');
            const search = document.getElementById('assignment-search');
            const clear = document.getElementById('assignment-search-clear');
            const selects = panel.querySelectorAll('select');

            const sync = () => {
                clear.classList.toggle('hidden', !search.value);
                dot.classList.toggle('hidden', ![...selects].some(s => s.value));
            };

            toggle.addEventListener('click', e => {
                e.stopPropagation();
                panel.classList.toggle('hidden');
            });

            document.addEventListener('click', e => {
                if (!panel.contains(e.target) && !toggle.contains(e.target)) panel.classList.add('hidden');
            });

            clear.addEventListener('click', () => {
                search.value = '';
                sync();
                search.dispatchEvent(new Event('input', {
                    bubbles: true
                }));
                search.focus();
            });

            document.getElementById('assignment-filter-reset').addEventListener('click', () => {
                selects.forEach(s => s.value = '');
                sync();
                panel.dispatchEvent(new Event('change', {
                    bubbles: true
                }));
            });

            form.addEventListener('input', sync);
            form.addEventListener('change', sync);
        })();
    </script>
    @endif
</div>

<script>
    if (typeof lucide !== 'undefined') lucide.createIcons();
</script>
@endsection
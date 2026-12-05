@extends('layouts.main.app')

@section('title', 'Kelas Ajar')
@section('page_title', 'Kelas Ajar')
@section('page_subtitle', 'Rombongan belajar dan mata pelajaran yang Anda ampu')

@section('content')
@php
$barClass = fn (int $pct, int $scored) => $pct >= 100 ? 'bg-emerald-500' : ($scored > 0 ? 'bg-amber-500' : 'bg-slate-300');
$badge = function (int $pct, int $scored) {
if ($pct >= 100) return ['Lengkap', 'bg-emerald-50 text-emerald-700 border-emerald-200'];
if ($scored > 0) return ['Sebagian', 'bg-amber-50 text-amber-700 border-amber-200'];
return ['Belum diisi', 'bg-slate-100 text-slate-600 border-slate-200'];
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

    @elseif ($rows->isEmpty())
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
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($rows as $r)
        @php
        $cg = $r['classGroup'];
        $subject = $r['subject'];
        [$label, $badgeClass] = $badge($r['percent'], $r['scored']);
        $subjectLabel = $subject->name . (($subject->is_religion_subject && $subject->religion) ? ' (' . ucfirst(strtolower($subject->religion)) . ')' : '');
        @endphp

        <a href="{{ route('teaching.classes.show', $r['assignment']->id) }}"
            class="group flex flex-col rounded-2xl border border-border bg-white p-4 sm:p-5 shadow-2xs transition-all hover:border-primary/40 hover:shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                        <i data-lucide="school" class="size-5"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="font-semibold text-foreground text-sm truncate group-hover:text-primary transition-colors">{{ $cg->display_name }}</div>
                        <div class="text-xs text-secondary mt-0.5 truncate">{{ $cg->concentration?->name ?? '-' }}</div>
                    </div>
                </div>
                <span class="shrink-0 inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $badgeClass }}">{{ $label }}</span>
            </div>

            <div class="mt-4 flex items-center gap-2 text-sm font-medium text-foreground min-w-0">
                <i data-lucide="book-open" class="size-4 shrink-0 text-secondary"></i>
                <span class="truncate">{{ $subjectLabel }}</span>
            </div>

            <div class="mt-4">
                <div class="flex items-center justify-between text-xs text-secondary mb-1.5">
                    <span>Nilai terisi {{ $r['scored'] }}/{{ $r['total'] }} siswa</span>
                    <span class="font-semibold text-foreground">{{ $r['percent'] }}%</span>
                </div>
                <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                    <div class="h-full rounded-full {{ $barClass($r['percent'], $r['scored']) }}" style="width: {{ $r['percent'] }}%"></div>
                </div>
            </div>

            <div class="mt-4 flex items-center justify-end gap-1.5 text-xs font-semibold text-primary">
                <span>Input nilai</span>
                <i data-lucide="arrow-right" class="size-3.5"></i>
            </div>
        </a>
        @endforeach
    </div>
    @endif
</div>

<script>
    if (typeof lucide !== 'undefined') lucide.createIcons();
</script>
@endsection
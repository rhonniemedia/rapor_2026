@extends('layouts.main.app')

@section('title', 'Kehadiran')
@section('page_title', 'Kehadiran')
@section('page_subtitle', 'Rekap ketidakhadiran peserta didik per semester')

@section('content')
<div class="px-4 py-6 sm:px-6 md:p-8">

    {{-- 1. PAGE HEADER --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div class="min-w-0 max-w-2xl">
            <h1 class="text-2xl md:text-3xl font-bold text-foreground tracking-tight mb-1">Kehadiran</h1>
            <p class="text-xs sm:text-sm text-secondary leading-relaxed">
                Entri rekap ketidakhadiran (Sakit, Izin, dan Tanpa Keterangan) peserta didik oleh wali kelas.
            </p>
        </div>

        <div class="flex items-center gap-2.5 shrink-0">
            <a href="{{ route('assessment.attendance.index') }}"
                title="Segarkan halaman"
                onclick="document.getElementById('refresh-icon')?.classList.add('animate-spin');"
                class="inline-flex items-center justify-center gap-2 h-10 sm:h-11 px-4 rounded-full border border-border bg-white text-foreground font-semibold text-xs sm:text-sm hover:border-primary hover:text-primary transition-all cursor-pointer whitespace-nowrap">
                <i id="refresh-icon" data-lucide="refresh-cw" class="size-4 shrink-0"></i>
                <span>Segarkan</span>
            </a>

            @if ($semester)
            <div class="inline-flex items-center justify-center gap-2 h-10 sm:h-11 px-4 rounded-full border border-border bg-white text-secondary font-semibold text-xs sm:text-sm whitespace-nowrap">
                <i data-lucide="calendar-range" class="size-4 text-primary shrink-0"></i>
                <span>{{ $semester->academicYear?->name ?? '-' }} ({{ $semester->type === 'odd' ? 'Ganjil' : 'Genap' }})</span>
            </div>
            @endif
        </div>
    </div>

    {{-- 2. WORKSPACE CONTAINER (HTMX TARGET) --}}
    @include('pages.assessment.attendance.partials._workspace')

</div>
@endsection
@extends('layouts.main.app')

@section('title', 'Nilai Akhir')
@section('page_title', 'Nilai Akhir')
@section('page_subtitle', 'Entri nilai akhir mata pelajaran dan capaian kompetensi siswa')

@section('content')
<div class="px-4 py-6 sm:px-6 md:p-8"
    x-data="{
        generateModalOpen: false
    }">

    {{-- 1. PAGE HEADER (Selaras dengan index.blade.php referensi) --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div class="min-w-0 max-w-2xl">
            <h1 class="text-2xl md:text-3xl font-bold text-foreground tracking-tight mb-1">Nilai Akhir</h1>
            <p class="text-xs sm:text-sm text-secondary leading-relaxed">
                Entri nilai akhir mata pelajaran dan kelola deskripsi capaian kompetensi rapor siswa.
            </p>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:items-center gap-2.5 shrink-0">
            <a href="{{ route('assessment.grades.index') }}"
                title="Segarkan halaman"
                onclick="document.getElementById('refresh-icon')?.classList.add('animate-spin');"
                class="inline-flex items-center justify-center gap-2 h-10 sm:h-11 px-4 rounded-full border border-border bg-white text-foreground font-semibold text-xs sm:text-sm hover:border-primary hover:text-primary transition-all cursor-pointer whitespace-nowrap">
                <i id="refresh-icon" data-lucide="refresh-cw" class="size-4 shrink-0"></i>
                <span>Segarkan</span>
            </a>

            @if ($semester && $selectedClassGroup &&$selectedAssignment)
            <button type="button"
                @click="generateModalOpen = true"
                class="inline-flex items-center justify-center gap-2 h-10 sm:h-11 px-4 sm:px-5 rounded-full bg-primary text-white font-semibold text-xs sm:text-sm hover:bg-primary/90 shadow-sm shadow-primary/25 transition-all cursor-pointer whitespace-nowrap">
                <i data-lucide="sparkles" class="size-4 shrink-0"></i>
                <span>Generate Capaian</span>
            </button>
            @elseif ($semester)
            <div class="inline-flex items-center justify-center gap-2 h-10 sm:h-11 px-4 rounded-full border border-border bg-white text-secondary font-semibold text-xs sm:text-sm whitespace-nowrap">
                <i data-lucide="calendar-range" class="size-4 text-primary shrink-0"></i>
                <span>{{ $semester->academicYear?->name ?? '-' }} ({{ $semester->type === 'odd' ? 'Ganjil' : 'Genap' }})</span>
            </div>
            @endif
        </div>
    </div>

    {{-- 2. WORKSPACE CONTAINER (HTMX TARGET) --}}
    @include('pages.assessment.grades.partials._workspace')

</div>
@endsection
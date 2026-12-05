@extends('layouts.main.app')

@php
$cg = $selectedClassGroup;
$subject = $selectedAssignment?->subject;
$subjectLabel = ($subject?->name ?? '-') . (($subject?->is_religion_subject && $subject?->religion) ? ' (' . ucfirst(strtolower($subject->religion)) . ')' : '');
@endphp

@section('title', 'Input Nilai - ' . ($cg?->display_name ?? ''))
@section('page_title', 'Kelas Ajar')
@section('page_subtitle', ($cg?->display_name ?? '-') . ' • ' . $subjectLabel)

@section('content')
<div class="px-4 py-6 sm:px-6 md:p-8"
    x-data="{ generateModalOpen: false }">

    {{-- 1. PAGE HEADER --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div class="min-w-0 max-w-2xl">
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <h1 class="text-2xl md:text-3xl font-bold text-foreground tracking-tight">{{ $cg?->display_name ?? '-' }}</h1>
                <span class="inline-flex items-center rounded-full bg-primary/10 text-primary px-3 py-0.5 text-xs font-semibold">
                    {{ $subjectLabel }}
                </span>
            </div>
            <p class="text-xs sm:text-sm text-secondary leading-relaxed">
                Input nilai akhir dan kelola capaian kompetensi untuk mata pelajaran ini.
            </p>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:items-center gap-2.5 shrink-0">
            <a href="{{ route('teaching.classes.index') }}"
                class="inline-flex items-center justify-center gap-2 h-10 sm:h-11 px-4 rounded-full border border-border bg-white text-foreground font-semibold text-xs sm:text-sm hover:border-primary hover:text-primary transition-all whitespace-nowrap">
                <i data-lucide="arrow-left" class="size-4 shrink-0"></i>
                <span>Kembali</span>
            </a>

            @if ($semester && $selectedClassGroup && $selectedAssignment)
            <button type="button"
                @click="generateModalOpen = true"
                class="inline-flex items-center justify-center gap-2 h-10 sm:h-11 px-4 sm:px-5 rounded-full bg-primary text-white font-semibold text-xs sm:text-sm hover:bg-primary/90 shadow-sm shadow-primary/25 transition-all cursor-pointer whitespace-nowrap">
                <i data-lucide="sparkles" class="size-4 shrink-0"></i>
                <span>Generate Capaian</span>
            </button>
            @endif
        </div>
    </div>

    {{-- 2. WORKSPACE (partial yang sama dengan Nilai Akhir; kartu filter disembunyikan karena $workspaceLocked) --}}
    @include('pages.assessment.grades.partials._workspace')

</div>
@endsection
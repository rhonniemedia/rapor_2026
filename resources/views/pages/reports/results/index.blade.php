@extends('layouts.main.app')

@section('title', 'Daftar Nilai')
@section('page_title', 'Daftar Nilai')
@section('page_subtitle', 'Leger nilai hasil belajar per rombongan belajar')

@section('content')
<div class="px-4 py-6 sm:px-6 md:p-8">

    {{-- 1. PAGE HEADER --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div class="min-w-0 max-w-2xl">
            <h1 class="text-2xl md:text-3xl font-bold text-foreground tracking-tight mb-1">Daftar Nilai</h1>
            <p class="text-xs sm:text-sm text-secondary leading-relaxed">
                Pratinjau dan cetak leger nilai hasil belajar peserta didik per rombongan belajar pada semester yang sedang dilihat.
            </p>
        </div>

        <div class="flex items-center gap-2.5 shrink-0">
            <a href="{{ route('reports.results.index') }}"
                title="Segarkan halaman"
                onclick="document.getElementById('refresh-icon')?.classList.add('animate-spin');"
                class="inline-flex items-center justify-center gap-2 h-10 sm:h-11 px-4 rounded-full border border-border bg-white text-foreground font-semibold text-xs sm:text-sm hover:border-primary hover:text-primary transition-all cursor-pointer whitespace-nowrap">
                <i id="refresh-icon" data-lucide="refresh-cw" class="size-4 shrink-0"></i>
                <span>Segarkan</span>
            </a>
        </div>
    </div>

    {{-- 2. PILIH ROMBEL --}}
    <div class="bg-white rounded-2xl border border-border p-4 sm:p-5 md:p-6 shadow-2xs mb-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-start sm:items-center gap-3 sm:gap-3.5 min-w-0">
                <div class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                    <i data-lucide="list-checks" class="size-5"></i>
                </div>
                <div class="min-w-0">
                    <h2 class="text-base sm:text-lg font-bold text-foreground leading-snug">Pilih Rombongan Belajar</h2>
                    <p class="text-xs sm:text-sm text-secondary mt-0.5 leading-relaxed">
                        Daftar rombel mengikuti semester di topbar dan hak akses Anda.
                    </p>
                </div>
            </div>

            <form id="leger-filter-form"
                hx-get="{{ route('reports.results.index') }}"
                hx-trigger="change"
                hx-target="#leger-container"
                hx-select="#leger-container"
                hx-swap="outerHTML"
                hx-push-url="true"
                class="w-full lg:w-80 shrink-0">
                <x-ui.select
                    name="class_group_id"
                    :options="$options"
                    :value="$selectedId"
                    placeholder="-- Pilih Rombel --" />
            </form>
        </div>
    </div>

    {{-- 3. PRATINJAU LEGER --}}
    @include('pages.reports.results.partials._preview')

</div>
@endsection
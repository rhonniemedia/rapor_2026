@extends('layouts.main.app')

@section('title', 'Daftar Pendidik')
@section('page_title', 'Daftar Pendidik')
@section('page_subtitle', 'Kelola data pendidik dan penetapan guru pendidikan agama')

@section('content')
<div class="px-4 py-6 sm:px-6 md:p-8"
    x-data="{
        filterModalOpen: false,
        isFilterActive: {{ (!empty($filterRole) || !empty($filterReligion)) ? 'true' : 'false' }},
        checkFilterStatus() {
            const role = document.querySelector('[name=filter_role]')?.value || '';
            const religion = document.querySelector('[name=filter_religion]')?.value || '';
            this.isFilterActive = (role !== '' || religion !== '');
        },
        closeOpenActionMenus() {
            window.dispatchEvent(new CustomEvent('close-action-menus'));
        }
    }"
    @htmx:after-request.document="checkFilterStatus()"
    @htmx:before-swap.document="closeOpenActionMenus()">

    {{-- 1. PAGE HEADER --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div class="min-w-0 max-w-2xl">
            <h1 class="text-2xl md:text-3xl font-bold text-foreground tracking-tight mb-1">Daftar Pendidik</h1>
            <p class="text-xs sm:text-sm text-secondary leading-relaxed">
                Data pendidik terintegrasi otomatis dengan kepegawaian. Tetapkan status Guru Pendidikan Agama untuk penyaringan otomatis pada penugasan kelas.
            </p>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:items-center gap-2.5 shrink-0">
            <a href="{{ route('classes.teachers.index') }}"
                title="Segarkan halaman"
                onclick="document.getElementById('refresh-icon')?.classList.add('animate-spin');"
                class="inline-flex items-center justify-center gap-2 h-10 sm:h-11 px-4 rounded-full border border-border bg-white text-foreground font-semibold text-xs sm:text-sm hover:border-primary hover:text-primary transition-all cursor-pointer whitespace-nowrap">
                <i id="refresh-icon" data-lucide="refresh-cw" class="size-4 shrink-0"></i>
                <span>Segarkan</span>
            </a>

            <button type="button"
                hx-get="{{ route('classes.teachers.create') }}"
                hx-target="#modal-container"
                hx-swap="innerHTML"
                class="inline-flex items-center justify-center gap-2 h-10 sm:h-11 px-4 sm:px-5 rounded-full bg-primary text-white font-semibold text-xs sm:text-sm hover:bg-primary/90 shadow-sm shadow-primary/25 transition-all cursor-pointer whitespace-nowrap">
                <i data-lucide="user-plus" class="size-4 shrink-0"></i>
                <span>Tetapkan Guru Agama</span>
            </button>
        </div>
    </div>

    {{-- 2. KARTU TABEL --}}
    <div class="bg-white rounded-2xl border border-border p-4 sm:p-5 md:p-6 shadow-2xs">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-5">
            <div class="flex items-start sm:items-center gap-3 sm:gap-3.5 min-w-0">
                <div class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0 mt-0.5 sm:mt-0">
                    <i data-lucide="users" class="size-5"></i>
                </div>
                <div class="min-w-0">
                    <h2 class="text-base sm:text-lg font-bold text-foreground leading-snug">Direktori Pendidik &amp; Guru Agama</h2>
                    <p class="text-xs sm:text-sm text-secondary mt-0.5 leading-relaxed">
                        Cari berdasarkan nama pendidik, atau filter berdasarkan status guru agama dan agama pegawai.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 w-full sm:w-auto shrink-0" x-data="{ searchQuery: @js($search ?? '') }">
                <div class="relative flex-1 sm:w-60 xl:w-72 flex items-center">
                    <i data-lucide="search"
                        class="absolute left-3.5 size-4 transition-colors pointer-events-none"
                        :class="searchQuery.length > 0 ? 'text-primary' : 'text-secondary'"></i>

                    <input
                        x-ref="searchInput"
                        type="text"
                        name="search"
                        x-model="searchQuery"
                        placeholder="Cari nama pendidik..."
                        autocomplete="off"
                        hx-get="{{ route('classes.teachers.index') }}"
                        hx-trigger="keyup changed delay:400ms, search"
                        hx-target="#teachers-container"
                        hx-select="#teachers-container"
                        hx-swap="outerHTML"
                        hx-include="#teachers-filter-form"
                        hx-push-url="true"
                        class="h-10 sm:h-11 w-full bg-white border rounded-xl pl-10 pr-9 text-xs sm:text-sm focus:outline-none focus:border-primary transition-all"
                        :class="searchQuery.length > 0 ? 'border-primary/60 text-foreground font-medium' : 'border-border text-foreground'">

                    <button
                        type="button"
                        x-show="searchQuery.length > 0"
                        x-cloak
                        title="Hapus pencarian"
                        aria-label="Hapus pencarian"
                        @click="searchQuery = ''; $nextTick(() => $refs.searchInput.dispatchEvent(new Event('search')))"
                        class="absolute right-2.5 flex items-center justify-center size-5 rounded-full bg-slate-100 hover:bg-error/10 text-secondary hover:text-error transition-colors cursor-pointer focus:outline-none">
                        <i data-lucide="x" class="size-3"></i>
                    </button>
                </div>

                <button
                    type="button"
                    @click="filterModalOpen = true"
                    title="Filter pendidik"
                    aria-label="Filter pendidik"
                    class="relative flex h-10 w-10 sm:h-11 sm:w-11 shrink-0 items-center justify-center rounded-xl border border-border bg-white hover:bg-muted/60 hover:border-primary/40 transition-colors cursor-pointer focus:outline-none">
                    <i data-lucide="filter" class="size-4 text-secondary"></i>
                    <span x-show="isFilterActive" x-cloak class="absolute -top-1 -right-1 flex h-3 w-3">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-primary opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-3 w-3 bg-primary border-2 border-white"></span>
                    </span>
                </button>
            </div>
        </div>

        @include('pages.classes.teachers.partials._table', compact('teachers'))
    </div>

    @include('pages.classes.teachers.partials._filter-modal', [
    'filterRole' => $filterRole ?? '',
    'filterReligion' => $filterReligion ?? '',
    'roleOptions' => $roleOptions ?? [],
    'religionOptions' => $religionOptions ?? [],
    ])

</div>
@endsection
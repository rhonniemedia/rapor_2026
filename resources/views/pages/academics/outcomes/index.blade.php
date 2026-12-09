@extends('layouts.main.app')

@section('title', 'Capaian')
@section('page_title', 'Capaian')
@section('page_subtitle', 'Kelola template capaian nilai, kokurikuler, dan ekstrakurikuler rapor')

@php
$tabs = [
'grade' => ['label' => 'Capaian Nilai', 'icon' => 'award', 'add' => 'Tambah Capaian Nilai', 'url' => route('academics.outcomes.grades.create')],
'cocurricular' => ['label' => 'Capaian Kokurikuler', 'icon' => 'sparkles', 'add' => 'Tambah Capaian Kokurikuler', 'url' => route('academics.outcomes.cocurriculars.create')],
'extracurricular' => ['label' => 'Capaian Ekstrakurikuler', 'icon' => 'trophy', 'add' => 'Tambah Capaian Ekstrakurikuler', 'url' => route('academics.outcomes.extracurriculars.create')],
];

$cards = [
'grade' => [
'title' => 'Daftar Capaian Nilai',
'desc' => 'Template deskripsi capaian kompetensi per mata pelajaran.',
'search' => 'Cari mata pelajaran atau deskripsi...',
'name' => 'grade_search',
'queryVar' => 'gradeQuery',
'initial' => $gradeSearch ?? '',
'target' => '#grade-outcomes-container',
'include' => '#grade-filter-form, [name=cocurricular_search], [name=extracurricular_search]',
],
'cocurricular' => [
'title' => 'Daftar Capaian Kokurikuler',
'desc' => 'Template deskripsi capaian kegiatan kokurikuler.',
'search' => 'Cari kokurikuler atau deskripsi...',
'name' => 'cocurricular_search',
'queryVar' => 'cocurricularQuery',
'initial' => $cocurricularSearch ?? '',
'target' => '#cocurricular-outcomes-container',
'include' => '#grade-filter-form, [name=grade_search], [name=extracurricular_search]',
],
'extracurricular' => [
'title' => 'Daftar Capaian Ekstrakurikuler',
'desc' => 'Template deskripsi capaian kegiatan ekstrakurikuler.',
'search' => 'Cari ekstrakurikuler atau deskripsi...',
'name' => 'extracurricular_search',
'queryVar' => 'extracurricularQuery',
'initial' => $extracurricularSearch ?? '',
'target' => '#extracurricular-outcomes-container',
'include' => '#grade-filter-form, [name=grade_search], [name=cocurricular_search]',
],
];
@endphp

@section('content')
<div class="px-4 py-6 sm:px-6 md:p-8"
    x-data="{
        activeTab: (['grade', 'cocurricular', 'extracurricular'].includes(location.hash.slice(1)) ? location.hash.slice(1) : 'grade'),
        setTab(tab) {
            this.activeTab = tab;
            history.replaceState(null, '', location.pathname + location.search + '#' + tab);
            this.$nextTick(() => { if (typeof lucide !== 'undefined') lucide.createIcons(); });
        },
        gradeFilterModalOpen: false,
        isGradeFilterActive: {{ (!empty($gradeFilterSubject) || !empty($gradeFilterLevel)) ? 'true' : 'false' }},
        checkGradeFilterStatus() {
            const subject = document.querySelector('[name=filter_subject]')?.value || '';
            const level = document.querySelector('[name=filter_grade_level]')?.value || '';
            this.isGradeFilterActive = (subject !== '' || level !== '');
        },
        closeOpenActionMenus() {
            window.dispatchEvent(new CustomEvent('close-action-menus'));
        }
    }"
    @htmx:after-request.document="checkGradeFilterStatus()"
    @htmx:before-swap.document="closeOpenActionMenus()">

    {{-- 1. PAGE HEADER --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div class="min-w-0 max-w-2xl">
            <h1 class="text-2xl md:text-3xl font-bold text-foreground tracking-tight mb-1">Capaian</h1>
            <p class="text-xs sm:text-sm text-secondary leading-relaxed">
                Kelola template capaian nilai, kokurikuler, dan ekstrakurikuler pada sistem rapor.
            </p>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:items-center gap-2.5 shrink-0">
            <a href="{{ route('academics.outcomes.index') }}"
                title="Segarkan halaman"
                onclick="document.getElementById('refresh-icon')?.classList.add('animate-spin');"
                class="inline-flex items-center justify-center gap-2 h-10 sm:h-11 px-4 rounded-full border border-border bg-white text-foreground font-semibold text-xs sm:text-sm hover:border-primary hover:text-primary transition-all cursor-pointer whitespace-nowrap">
                <i id="refresh-icon" data-lucide="refresh-cw" class="size-4 shrink-0"></i>
                <span>Segarkan</span>
            </a>

            @foreach ($tabs as $key => $tab)
            <button type="button"
                x-show="activeTab === '{{ $key }}'"
                @if ($key !=='grade' ) x-cloak @endif
                hx-get="{{ $tab['url'] }}"
                hx-target="#modal-container"
                hx-swap="innerHTML"
                class="inline-flex items-center justify-center gap-2 h-10 sm:h-11 px-4 sm:px-5 rounded-full bg-primary text-white font-semibold text-xs sm:text-sm hover:bg-primary/90 shadow-sm shadow-primary/25 transition-all cursor-pointer whitespace-nowrap">
                <i data-lucide="plus" class="size-4 shrink-0"></i>
                <span>{{ $tab['add'] }}</span>
            </button>
            @endforeach
        </div>
    </div>

    {{-- 2. TAB NAVIGASI --}}
    <div class="mb-5 border-b border-border overflow-x-auto" role="tablist">
        <div class="flex items-center gap-1 min-w-max">
            @foreach ($tabs as $key => $tab)
            <button type="button" role="tab"
                @click="setTab('{{ $key }}')"
                :aria-selected="activeTab === '{{ $key }}'"
                :class="activeTab === '{{ $key }}' ? 'border-primary text-primary' : 'border-transparent text-secondary hover:text-foreground'"
                class="relative -mb-px inline-flex items-center gap-2 px-4 py-3 border-b-2 text-xs sm:text-sm font-semibold transition-colors cursor-pointer focus:outline-none whitespace-nowrap">
                <i data-lucide="{{ $tab['icon'] }}" class="size-4 shrink-0"></i>
                <span>{{ $tab['label'] }}</span>
            </button>
            @endforeach
        </div>
    </div>

    {{-- 3. PANEL TAB --}}
    @foreach ($tabs as $key => $tab)
    @php $c = $cards[$key]; @endphp
    <div x-show="activeTab === '{{ $key }}'" @if ($key !=='grade' ) x-cloak @endif role="tabpanel">
        <div data-tab-card class="bg-white rounded-2xl border border-border p-4 sm:p-5 md:p-6 shadow-2xs">

            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-5">
                <div class="flex items-start sm:items-center gap-3 sm:gap-3.5 min-w-0">
                    <div class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0 mt-0.5 sm:mt-0">
                        <i data-lucide="{{ $tab['icon'] }}" class="size-5"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base sm:text-lg font-bold text-foreground leading-snug">{{ $c['title'] }}</h2>
                            @if ($currentAcademicPeriod ?? null)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-primary/10 text-primary px-2.5 py-0.5 text-xs font-semibold">
                                <i data-lucide="calendar-days" class="size-3.5"></i>
                                {{ $currentAcademicPeriod->label }}
                            </span>
                            @endif
                        </div>
                        <p class="text-xs sm:text-sm text-secondary mt-0.5 leading-relaxed">{{ $c['desc'] }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 w-full sm:w-auto shrink-0" x-data="{ q: @js($c['initial']) }">
                    <div class="relative flex-1 sm:w-60 xl:w-72 flex items-center">
                        <i data-lucide="search"
                            class="absolute left-3.5 size-4 transition-colors pointer-events-none"
                            :class="q.length > 0 ? 'text-primary' : 'text-secondary'"></i>

                        <input
                            x-ref="searchInput"
                            type="text"
                            name="{{ $c['name'] }}"
                            x-model="q"
                            placeholder="{{ $c['search'] }}"
                            autocomplete="off"
                            hx-get="{{ route('academics.outcomes.index') }}"
                            hx-trigger="keyup changed delay:400ms, search"
                            hx-target="{{ $c['target'] }}"
                            hx-select="{{ $c['target'] }}"
                            hx-swap="outerHTML"
                            hx-include="{{ $c['include'] }}"
                            hx-push-url="true"
                            class="h-10 sm:h-11 w-full bg-white border rounded-xl pl-10 pr-9 text-xs sm:text-sm focus:outline-none focus:border-primary transition-all"
                            :class="q.length > 0 ? 'border-primary/60 text-foreground font-medium' : 'border-border text-foreground'">

                        <button
                            type="button"
                            x-show="q.length > 0"
                            x-cloak
                            title="Hapus pencarian"
                            aria-label="Hapus pencarian"
                            @click="q = ''; $nextTick(() => $refs.searchInput.dispatchEvent(new Event('search')))"
                            class="absolute right-2.5 flex items-center justify-center size-5 rounded-full bg-slate-100 hover:bg-error/10 text-secondary hover:text-error transition-colors cursor-pointer focus:outline-none">
                            <i data-lucide="x" class="size-3"></i>
                        </button>
                    </div>

                    @if ($key === 'grade')
                    <button
                        type="button"
                        @click="gradeFilterModalOpen = true"
                        title="Filter capaian nilai"
                        aria-label="Filter capaian nilai"
                        class="relative flex h-10 w-10 sm:h-11 sm:w-11 shrink-0 items-center justify-center rounded-xl border border-border bg-white hover:bg-muted/60 hover:border-primary/40 transition-colors cursor-pointer focus:outline-none">
                        <i data-lucide="filter" class="size-4 text-secondary"></i>
                        <span x-show="isGradeFilterActive" x-cloak class="absolute -top-1 -right-1 flex h-3 w-3">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-primary opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-3 w-3 bg-primary border-2 border-white"></span>
                        </span>
                    </button>
                    @endif
                </div>
            </div>

            @if ($key === 'grade')
            @include('pages.academics.outcomes.grades._table', compact('gradeOutcomes'))
            @elseif ($key === 'cocurricular')
            @include('pages.academics.outcomes.cocurriculars._table', compact('cocurricularOutcomes'))
            @elseif ($key === 'extracurricular')
            @include('pages.academics.outcomes.extracurriculars._table', compact('extracurricularOutcomes'))
            @endif
        </div>
    </div>
    @endforeach

    @include('pages.academics.outcomes.grades._filter-modal', [
        'filterSubject'     => $gradeFilterSubject ?? '',
        'filterGradeLevel'  => $gradeFilterLevel ?? '',
        'subjectOptions'    => $gradeSubjectOptions ?? [],
        'gradeLevelOptions' => $gradeLevelOptions ?? [],
    ])

</div>
@endsection
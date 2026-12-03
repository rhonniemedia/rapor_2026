@extends('layouts.main.app')

@section('title', 'Detail Rombongan Belajar - ' . $classGroup->display_name)
@section('page_title', 'Detail Rombongan Belajar')
@section('page_subtitle', $classGroup->display_name)

@php
// Kurikulum efektif dihitung di controller (pilihan eksplisit rombel, atau pemetaan tingkat di tahun ajaran).
$effectiveCurriculum = $effectiveCurriculum ?? $classGroup->effectiveAcademicYearCurriculum()?->curriculum;
$curriculumCode = $effectiveCurriculum?->code ?? '-';
$curriculumName = $effectiveCurriculum?->name ?? 'Belum ditetapkan';
$structureSubjectCount = $structureSubjectCount ?? null;
$teacher = $classGroup->homeroomTeacher;
$teacherName = $teacher?->name_with_title ?: ($teacher?->name ?? 'Belum Ditentukan');
@endphp

@section('content')
<div class="px-4 py-6 sm:px-6 md:p-8"
    x-data="{ activeTab: '{{ $activeTab ?? 'students' }}' }">

    {{-- 1. PAGE HEADER --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div class="min-w-0 max-w-2xl">
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <h1 class="text-2xl md:text-3xl font-bold text-foreground tracking-tight">{{ $classGroup->display_name }}</h1>
                <span class="inline-flex items-center rounded-full bg-primary/10 text-primary px-3 py-0.5 text-xs font-semibold">
                    Tingkat {{ $classGroup->grade_level }}
                </span>
                <span class="inline-flex items-center rounded-full bg-slate-100 text-slate-700 border border-border px-3 py-0.5 text-xs font-semibold">
                    {{ $curriculumCode }}
                </span>
            </div>
            <p class="text-xs sm:text-sm text-secondary leading-relaxed">
                {{ $classGroup->concentration?->name ?? '-' }} &bull; Semester {{ $classGroup->semester?->label ?? $currentAcademicPeriod?->label ?? '-' }}
            </p>
        </div>

        <div class="flex items-center gap-2.5 shrink-0">
            <a href="{{ route('classes.classes.index') }}"
                class="inline-flex items-center justify-center gap-2 h-10 sm:h-11 px-4 rounded-full border border-border bg-white text-foreground font-semibold text-xs sm:text-sm hover:border-primary hover:text-primary transition-all cursor-pointer whitespace-nowrap">
                <i data-lucide="arrow-left" class="size-4 shrink-0"></i>
                <span>Kembali</span>
            </a>

            <a href="{{ route('classes.classes.show', $classGroup->id) }}"
                title="Segarkan halaman"
                onclick="document.getElementById('refresh-icon')?.classList.add('animate-spin');"
                class="inline-flex items-center justify-center gap-2 h-10 sm:h-11 px-4 rounded-full border border-border bg-white text-foreground font-semibold text-xs sm:text-sm hover:border-primary hover:text-primary transition-all cursor-pointer whitespace-nowrap">
                <i id="refresh-icon" data-lucide="refresh-cw" class="size-4 shrink-0"></i>
                <span class="hidden sm:inline">Segarkan</span>
            </a>
        </div>
    </div>

    {{-- 2. RINGKASAN INFO ROMBEL --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-border p-4 shadow-2xs flex items-center gap-3.5 min-w-0">
            <div class="size-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                <i data-lucide="user-check" class="size-5"></i>
            </div>
            <div class="min-w-0 flex-1">
                <div class="text-xs text-secondary">Wali Kelas</div>
                <div class="text-sm font-bold text-foreground truncate mt-0.5">{{ $teacherName }}</div>
                <div class="text-[11px] text-secondary truncate">NIP {{ $classGroup->homeroom_teacher_nip }}</div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-border p-4 shadow-2xs flex items-center gap-3.5 min-w-0">
            <div class="size-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <i data-lucide="users" class="size-5"></i>
            </div>
            <div class="min-w-0 flex-1">
                <div class="text-xs text-secondary">Peserta Didik Aktif</div>
                <div class="text-sm font-bold text-foreground mt-0.5">{{ $classGroup->total_students_count ?? 0 }} Siswa</div>
                <div class="text-[11px] text-secondary">
                    Laki-laki: <span class="font-semibold text-blue-700">{{ $classGroup->male_students_count ?? 0 }}</span> &bull;
                    Perempuan: <span class="font-semibold text-rose-700">{{ $classGroup->female_students_count ?? 0 }}</span>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-border p-4 shadow-2xs flex items-center gap-3.5 min-w-0">
            <div class="size-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <i data-lucide="book-open-check" class="size-5"></i>
            </div>
            <div class="min-w-0 flex-1">
                <div class="text-xs text-secondary">Kurikulum Rombel</div>
                <div class="text-sm font-bold text-foreground truncate mt-0.5">{{ $curriculumName }}</div>
                <div class="text-[11px] text-secondary truncate">
                    Penugasan Guru: <span class="font-semibold text-foreground">{{ $classGroup->total_teachers_count ?? 0 }} Mapel</span>
                </div>
            </div>
        </div>
    </div>

    {{-- 3. NAVIGASI TAB --}}
    <div class="bg-white rounded-2xl border border-border shadow-2xs overflow-hidden">
        <div class="flex items-center gap-1 px-4 sm:px-6 pt-3 border-b border-border bg-slate-50/60 overflow-x-auto">
            <button type="button"
                @click="activeTab = 'students'"
                :class="activeTab === 'students'
                    ? 'border-primary text-primary bg-white shadow-2xs'
                    : 'border-transparent text-secondary hover:text-foreground hover:bg-white/60'"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-t-xl border-b-2 text-xs sm:text-sm font-semibold transition-all cursor-pointer whitespace-nowrap">
                <i data-lucide="users" class="size-4"></i>
                <span>Peserta Didik</span>
                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-700">
                    {{ $students->total() }}
                </span>
            </button>

            <button type="button"
                @click="activeTab = 'teachers'"
                :class="activeTab === 'teachers'
                    ? 'border-primary text-primary bg-white shadow-2xs'
                    : 'border-transparent text-secondary hover:text-foreground hover:bg-white/60'"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-t-xl border-b-2 text-xs sm:text-sm font-semibold transition-all cursor-pointer whitespace-nowrap">
                <i data-lucide="graduation-cap" class="size-4"></i>
                <span>Penugasan Guru</span>
                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-700">
                    {{ $teachingAssignments->total() }}
                </span>
            </button>
        </div>

        {{-- TAB 1: PESERTA DIDIK AKTIF --}}
        <div x-show="activeTab === 'students'" class="p-4 sm:p-5 md:p-6">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-5">
                <div class="flex items-start sm:items-center gap-3 min-w-0">
                    <div class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                        <i data-lucide="users" class="size-5"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-base sm:text-lg font-bold text-foreground leading-snug">Daftar Peserta Didik Aktif</h2>
                        <p class="text-xs sm:text-sm text-secondary mt-0.5">
                            Peserta didik yang terdaftar aktif pada rombongan belajar ini.
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 w-full sm:w-auto shrink-0" x-data="{ searchQuery: @js($studentSearch ?? '') }">
                    <div class="relative flex-1 sm:w-64 xl:w-72 flex items-center">
                        <i data-lucide="search"
                            class="absolute left-3.5 size-4 transition-colors pointer-events-none"
                            :class="searchQuery.length > 0 ? 'text-primary' : 'text-secondary'"></i>

                        <input
                            x-ref="studentSearchInput"
                            type="text"
                            name="student_search"
                            x-model="searchQuery"
                            placeholder="Cari nama atau NIS siswa..."
                            autocomplete="off"
                            hx-get="{{ route('classes.classes.students.index', $classGroup->id) }}"
                            hx-trigger="keyup changed delay:400ms, search"
                            hx-target="#class-students-container"
                            hx-select="#class-students-container"
                            hx-swap="outerHTML"
                            class="h-10 sm:h-11 w-full bg-white border rounded-xl pl-10 pr-9 text-xs sm:text-sm focus:outline-none focus:border-primary transition-all"
                            :class="searchQuery.length > 0 ? 'border-primary/60 text-foreground font-medium' : 'border-border text-foreground'">

                        <button
                            type="button"
                            x-show="searchQuery.length > 0"
                            x-cloak
                            title="Hapus pencarian"
                            @click="searchQuery = ''; $nextTick(() => $refs.studentSearchInput.dispatchEvent(new Event('search')))"
                            class="absolute right-2.5 flex items-center justify-center size-5 rounded-full bg-slate-100 hover:bg-error/10 text-secondary hover:text-error transition-colors cursor-pointer">
                            <i data-lucide="x" class="size-3"></i>
                        </button>
                    </div>
                </div>
            </div>

            @include('pages.classes.classes.show.partials._student', compact('classGroup', 'students', 'studentListUrl'))
        </div>

        {{-- TAB 2: PENUGASAN GURU MENGAJAR --}}
        <div x-show="activeTab === 'teachers'" x-cloak class="p-4 sm:p-5 md:p-6">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-5">
                <div class="flex items-start sm:items-center gap-3 min-w-0">
                    <div class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                        <i data-lucide="graduation-cap" class="size-5"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-base sm:text-lg font-bold text-foreground leading-snug">Penugasan Guru Mengajar</h2>
                        <p class="text-xs sm:text-sm text-secondary mt-0.5">
                            Kelola mata pelajaran dan guru pengampu pada rombongan belajar ini.
                        </p>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full lg:w-auto shrink-0">
                    <div class="flex items-center gap-2 flex-1 sm:w-auto" x-data="{ searchQuery: @js($teacherSearch ?? '') }">
                        <div class="relative flex-1 sm:w-60 xl:w-68 flex items-center">
                            <i data-lucide="search"
                                class="absolute left-3.5 size-4 transition-colors pointer-events-none"
                                :class="searchQuery.length > 0 ? 'text-primary' : 'text-secondary'"></i>

                            <input
                                x-ref="teacherSearchInput"
                                type="text"
                                name="teacher_search"
                                x-model="searchQuery"
                                placeholder="Cari mapel atau guru..."
                                autocomplete="off"
                                hx-get="{{ route('classes.classes.show', $classGroup->id) }}"
                                hx-trigger="keyup changed delay:400ms, search"
                                hx-target="#class-teachers-container"
                                hx-select="#class-teachers-container"
                                hx-swap="outerHTML"
                                class="h-10 sm:h-11 w-full bg-white border rounded-xl pl-10 pr-9 text-xs sm:text-sm focus:outline-none focus:border-primary transition-all"
                                :class="searchQuery.length > 0 ? 'border-primary/60 text-foreground font-medium' : 'border-border text-foreground'">

                            <button
                                type="button"
                                x-show="searchQuery.length > 0"
                                x-cloak
                                title="Hapus pencarian"
                                @click="searchQuery = ''; $nextTick(() => $refs.teacherSearchInput.dispatchEvent(new Event('search')))"
                                class="absolute right-2.5 flex items-center justify-center size-5 rounded-full bg-slate-100 hover:bg-error/10 text-secondary hover:text-error transition-colors cursor-pointer">
                                <i data-lucide="x" class="size-3"></i>
                            </button>
                        </div>
                    </div>

                    <button type="button"
                        @disabled($structureSubjectCount === 0)
                        hx-get="{{ route('classes.classes.teachers.create', $classGroup->id) }}"
                        hx-target="#modal-container"
                        hx-select="unset"
                        hx-swap="innerHTML"
                        class="inline-flex items-center justify-center gap-2 h-10 sm:h-11 px-4 rounded-xl bg-primary text-white font-semibold text-xs sm:text-sm hover:bg-primary/90 shadow-sm shadow-primary/30 transition-all cursor-pointer whitespace-nowrap disabled:opacity-50 disabled:cursor-not-allowed">
                        <i data-lucide="plus" class="size-4 shrink-0"></i>
                        <span>Tambah Penugasan</span>
                    </button>
                </div>
            </div>

            @if ($structureSubjectCount === 0)
            <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs sm:text-sm text-amber-800 leading-relaxed">
                @if ($effectiveCurriculum)
                Struktur kurikulum <b>{{ $effectiveCurriculum->name }}</b> untuk tingkat {{ $classGroup->grade_level }} pada semester ini belum diatur,
                sehingga penugasan guru belum bisa ditambahkan. Atur dulu mata pelajaran pada struktur kurikulum.
                @else
                Kurikulum untuk rombel ini belum ditetapkan, sehingga penugasan guru belum bisa ditambahkan.
                Pasang kurikulum ke tahun ajaran ini dan pilih tingkat {{ $classGroup->grade_level }} pada pengaturan kurikulum.
                @endif
            </div>
            @endif

            @include('pages.classes.classes.show.partials._teacher', compact('classGroup', 'teachingAssignments', 'teacherListUrl'))
        </div>
    </div>

</div>
@endsection
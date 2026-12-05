@extends('layouts.main.app')

@section('title', 'Data Pelajar - Kelas Binaan')
@section('page_title', 'Kelas Binaan')
@section('page_subtitle', $classGroup?->display_name ?? 'Data Pelajar')

@section('content')
<div class="px-4 py-6 sm:px-6 md:p-8">

    {{-- HEADER --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div class="min-w-0 max-w-2xl">
            <h1 class="text-2xl md:text-3xl font-bold text-foreground tracking-tight mb-1">Data Pelajar</h1>
            <p class="text-xs sm:text-sm text-secondary leading-relaxed">
                @if ($classGroup)
                {{ $classGroup->display_name }} &bull; {{ $classGroup->concentration?->name ?? '-' }}
                &bull; Semester {{ $classGroup->semester?->label ?? '-' }}
                @else
                Peserta didik pada kelas binaan Anda.
                @endif
            </p>
        </div>

        <a href="{{ route('homeroom.students.index') }}"
            class="inline-flex items-center justify-center gap-2 h-10 sm:h-11 px-4 rounded-full border border-border bg-white text-foreground font-semibold text-xs sm:text-sm hover:border-primary hover:text-primary transition-all whitespace-nowrap">
            <i data-lucide="refresh-cw" class="size-4 shrink-0"></i>
            <span>Segarkan</span>
        </a>
    </div>

    @if (! $classGroup)
    <div class="bg-white rounded-2xl border border-border p-10 text-center text-secondary shadow-2xs">
        <div class="flex flex-col items-center gap-3">
            <i data-lucide="inbox" class="size-10 text-border"></i>
            <p class="font-medium text-sm">Anda belum menjadi wali kelas pada semester yang dipilih.</p>
        </div>
    </div>
    @else

    {{-- PILIHAN KELAS (hanya tampil bila wali punya lebih dari satu kelas) --}}
    @if ($groups->count() > 1)
    <div class="flex flex-wrap gap-2 mb-4">
        @foreach ($groups as $g)
        <a href="{{ route('homeroom.students.index', ['class_group_id' => $g->id]) }}"
            class="rounded-full border px-4 py-1.5 text-xs font-semibold transition-colors
            {{ $g->id === $classGroup->id ? 'border-primary bg-primary/10 text-primary' : 'border-border bg-white text-secondary hover:border-primary/40' }}">
            {{ $g->name }}
        </a>
        @endforeach
    </div>
    @endif

    {{-- RINGKASAN INFO ROMBEL --}}
    @php
    $curriculumName = $effectiveCurriculum?->name ?? 'Belum ditetapkan';
    $teacher = $classGroup->homeroomTeacher;
    $teacherName = $teacher?->name_with_title ?: ($teacher?->name ?? 'Belum Ditentukan');
    @endphp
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
                <div class="mt-0.5 flex flex-wrap items-center gap-x-2.5 gap-y-0.5">
                    <span class="text-sm font-bold text-foreground">{{ $classGroup->total_students_count ?? 0 }} Siswa</span>

                    <div class="flex items-center gap-2 text-[11px] font-semibold">
                        <!-- Laki-laki -->
                        <span class="inline-flex items-center gap-0.5 text-blue-700" title="Laki-laki">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 3h5v5" />
                                <path d="m21 3-6.75 6.75" />
                                <circle cx="10" cy="14" r="6" />
                            </svg>
                            {{ $classGroup->male_students_count ?? 0 }}
                        </span>

                        <span class="text-secondary/40">&bull;</span>

                        <!-- Perempuan -->
                        <span class="inline-flex items-center gap-0.5 text-rose-700" title="Perempuan">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 15v7" />
                                <path d="M9 19h6" />
                                <circle cx="12" cy="9" r="6" />
                            </svg>
                            {{ $classGroup->female_students_count ?? 0 }}
                        </span>
                    </div>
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
            </div>
        </div>
    </div>

    {{-- KARTU DAFTAR SISWA --}}
    <div class="bg-white rounded-2xl border border-border p-4 sm:p-5 md:p-6 shadow-2xs">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-5">
            <div class="flex items-start sm:items-center gap-3 min-w-0">
                <div class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                    <i data-lucide="users" class="size-5"></i>
                </div>
                <div class="min-w-0">
                    <h2 class="text-base sm:text-lg font-bold text-foreground leading-snug">Daftar Peserta Didik Aktif</h2>
                    <p class="text-xs sm:text-sm text-secondary mt-0.5">{{ $students->total() }} peserta didik pada kelas ini.</p>
                </div>
            </div>

            <div class="flex items-center gap-2 w-full sm:w-auto shrink-0" x-data="{ searchQuery: @js($studentSearch ?? '') }">
                <input type="hidden" name="class_group_id" value="{{ $classGroup->id }}">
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
                        hx-get="{{ route('homeroom.students.index') }}"
                        hx-trigger="keyup changed delay:400ms, search"
                        hx-include="[name=class_group_id]"
                        hx-target="#class-students-container"
                        hx-select="#class-students-container"
                        hx-swap="outerHTML"
                        class="h-10 sm:h-11 w-full bg-white border rounded-xl pl-10 pr-9 text-xs sm:text-sm focus:outline-none focus:border-primary transition-all"
                        :class="searchQuery.length > 0 ? 'border-primary/60 text-foreground font-medium' : 'border-border text-foreground'">

                    <button type="button"
                        x-show="searchQuery.length > 0" x-cloak
                        title="Hapus pencarian"
                        @click="searchQuery = ''; $nextTick(() => $refs.studentSearchInput.dispatchEvent(new Event('search')))"
                        class="absolute right-2.5 flex items-center justify-center size-5 rounded-full bg-slate-100 hover:bg-error/10 text-secondary hover:text-error transition-colors cursor-pointer">
                        <i data-lucide="x" class="size-3"></i>
                    </button>
                </div>
            </div>
        </div>

        {{-- Partial yang sama dengan halaman admin --}}
        @include('pages.classes.classes.show.partials._student', compact('classGroup', 'students', 'studentListUrl'))
    </div>
    @endif
</div>
@endsection
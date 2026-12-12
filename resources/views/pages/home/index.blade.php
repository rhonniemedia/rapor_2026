@extends('layouts.main.app')

@section('title', 'Beranda')
@section('page_title', 'Beranda')
@section('page_subtitle', 'Ringkasan pengisian rapor')

@section('content')
@php
$user = auth()->user();
$displayName = $user->staff?->name ?? $user->username ?? 'Pengguna';
$roleLabel = ['superadmin' => 'Super Admin', 'admin' => 'Admin', 'user' => 'Guru'][$role ?? ''] ?? '';
$semesterLabel = $semester
? ($semester->academicYear?->name ?? '-') . ', semester ' . \App\Models\Rapor\ReportSetting::typeLabel($semester->type)
: null;

$semesterShort = $semester
? ($semester->academicYear?->name ?? '-') . ':' . (str_contains(strtolower(\App\Models\Rapor\ReportSetting::typeLabel($semester->type)), 'ganjil') ? '01' : '02')
: null;

$hasHomeroom = ! empty($homeroom);
$hasTeaching = ! empty($teacher);

$subtitle = $isAdmin
? 'Pantau kelengkapan pengisian rapor seluruh rombel pada semester ini.'
: ($hasHomeroom
? 'Pantau dan lengkapi pengisian rapor pada rombel yang Anda walikan.'
: 'Lanjutkan pengisian nilai pada kelas yang Anda ampu.');
@endphp

<div class="w-full space-y-4 px-4 py-6 sm:px-6 md:space-y-6 md:p-8">

    {{-- Sambutan --}}
    <section class="relative overflow-hidden rounded-2xl bg-[#BE1E3C] p-5 text-white sm:p-6 md:px-10 md:py-9">
        <span class="pointer-events-none absolute -right-12 -top-16 size-44 rounded-full border-[18px] border-white/10 md:-right-16 md:-top-24 md:size-72 md:border-[28px]"></span>
        <span class="pointer-events-none absolute -bottom-16 -right-10 size-36 rounded-full border-[14px] border-white/10 md:-bottom-28 md:right-24 md:size-64 md:border-[22px]"></span>

        <div class="relative flex flex-col gap-4 sm:gap-5 md:flex-row md:items-end md:justify-between">
            <div class="max-w-xl">
                <div class="flex items-center justify-between gap-2 sm:flex-wrap sm:justify-start">
                    <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-white/15 px-2.5 py-1 text-[11px] font-medium backdrop-blur sm:gap-2 sm:px-3 sm:text-xs">
                        <i data-lucide="calendar" class="size-3.5"></i>
                        <span class="sm:hidden">{{ now()->locale('id')->isoFormat('ddd, DD/MM/YYYY') }}</span>
                        <span class="hidden sm:inline">{{ now()->locale('id')->isoFormat('dddd, D MMMM Y') }}</span>
                    </span>
                    @if ($semesterLabel)
                    <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-white/15 px-2.5 py-1 text-[11px] font-medium backdrop-blur sm:gap-2 sm:px-3 sm:text-xs">
                        <i data-lucide="graduation-cap" class="size-3.5"></i>
                        <span class="sm:hidden">{{ $semesterShort }}</span>
                        <span class="hidden sm:inline">{{ $semesterLabel }}</span>
                    </span>
                    @endif
                </div>

                <p class="mt-4 text-xs font-medium text-white/80 sm:text-sm md:hidden">Selamat datang,</p>
                <h1 class="mt-0.5 break-words text-2xl font-bold leading-tight tracking-tight md:mt-4 md:text-4xl"><span class="hidden md:inline">Selamat datang, </span>{{ $displayName }}</h1>
                <p class="mt-2 text-xs leading-relaxed text-white/80 sm:text-sm md:mt-2 md:text-base">{{ $subtitle }}</p>
            </div>

            <div class="grid grid-cols-2 gap-2.5 sm:flex sm:items-center sm:gap-3 [&>a:only-child]:col-span-2">
                @if ($isAdmin)
                <a href="{{ route('reports.results.index') }}"
                    class="inline-flex h-10 items-center justify-center gap-2 whitespace-nowrap rounded-full bg-white px-4 text-xs font-bold sm:h-11 sm:px-5 sm:text-sm text-foreground transition hover:bg-white/90">
                    <i data-lucide="list-checks" class="size-4"></i>
                    Daftar Nilai
                </a>
                <a href="{{ route('reports.printing.index') }}"
                    class="inline-flex h-10 items-center justify-center gap-2 whitespace-nowrap rounded-full bg-white/15 px-4 text-xs font-semibold sm:h-11 sm:px-5 sm:text-sm text-white ring-1 ring-white/30 transition hover:bg-white/25">
                    <i data-lucide="printer" class="size-4"></i>
                    Cetak Rapor
                </a>
                @else
                <a href="{{ route('assessment.grades.index') }}"
                    class="inline-flex h-10 items-center justify-center gap-2 whitespace-nowrap rounded-full bg-white px-4 text-xs font-bold sm:h-11 sm:px-5 sm:text-sm text-foreground transition hover:bg-white/90">
                    <i data-lucide="clipboard-list" class="size-4"></i>
                    Isi Nilai Akhir
                </a>
                @if ($hasHomeroom)
                <a href="{{ route('reports.printing.index') }}"
                    class="inline-flex h-10 items-center justify-center gap-2 whitespace-nowrap rounded-full bg-white/15 px-4 text-xs font-semibold sm:h-11 sm:px-5 sm:text-sm text-white ring-1 ring-white/30 transition hover:bg-white/25">
                    <i data-lucide="printer" class="size-4"></i>
                    Cetak Rapor
                </a>
                @endif
                @endif
            </div>
        </div>
    </section>

    @if (! $semester)
    <div class="rounded-2xl border border-dashed border-border bg-slate-50/60 px-4 py-12 text-center sm:px-6 sm:py-16">
        <i data-lucide="calendar-x" class="mx-auto size-10 text-border"></i>
        <p class="mt-3 text-sm font-semibold text-foreground">Semester belum dipilih</p>
        <p class="mx-auto mt-1 max-w-md text-xs leading-relaxed text-secondary">Pilih tahun ajaran dan semester pada topbar untuk melihat ringkasan pengisian rapor.</p>
    </div>

    @elseif ($isAdmin)
    @include('pages.home.partials._admin')

    @else
    @if ($hasHomeroom)
    @include('pages.home.partials._homeroom')
    @endif

    @if ($hasTeaching)
    @include('pages.home.partials._teacher')
    @endif

    @if (! $hasHomeroom && ! $hasTeaching)
    <div class="rounded-2xl border border-dashed border-border bg-slate-50/60 px-4 py-12 text-center sm:px-6 sm:py-16">
        <i data-lucide="inbox" class="mx-auto size-10 text-border"></i>
        <p class="mt-3 text-sm font-semibold text-foreground">Belum ada kelas atau mata pelajaran</p>
        <p class="mx-auto mt-1 max-w-md text-xs leading-relaxed text-secondary">
            {{ $hasStaff ? 'Anda belum memiliki penugasan mengajar atau perwalian pada semester ini. Hubungi admin bila ini keliru.' : 'Akun Anda belum terhubung dengan data pegawai. Hubungi admin.' }}
        </p>
    </div>
    @endif
    @endif
</div>
@endsection
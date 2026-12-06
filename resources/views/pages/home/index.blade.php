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

$hasHomeroom = ! empty($homeroom);
$hasTeaching = ! empty($teacher);

$subtitle = $isAdmin
? 'Pantau kelengkapan pengisian rapor seluruh rombel pada semester ini.'
: ($hasHomeroom
? 'Pantau dan lengkapi pengisian rapor pada rombel yang Anda walikan.'
: 'Lanjutkan pengisian nilai pada kelas yang Anda ampu.');
@endphp

<div class="w-full space-y-6 px-5 py-6 md:px-8 md:py-8">

    {{-- Sambutan --}}
    <section class="relative overflow-hidden rounded-3xl bg-[#BE1E3C] px-6 py-7 text-white md:px-10 md:py-9">
        <span class="pointer-events-none absolute -right-16 -top-24 size-72 rounded-full border-[28px] border-white/10"></span>
        <span class="pointer-events-none absolute -bottom-28 right-24 size-64 rounded-full border-[22px] border-white/10"></span>

        <div class="relative flex flex-col gap-6 md:flex-row md:items-end md:justify-between">
            <div class="max-w-xl">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-xs font-medium backdrop-blur">
                        <i data-lucide="calendar" class="size-3.5"></i>
                        {{ now()->locale('id')->isoFormat('dddd, D MMMM Y') }}
                    </span>
                    @if ($semesterLabel)
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-xs font-medium backdrop-blur">
                        <i data-lucide="graduation-cap" class="size-3.5"></i>
                        {{ $semesterLabel }}
                    </span>
                    @endif
                </div>

                <h1 class="mt-4 text-2xl font-bold leading-tight tracking-tight md:text-4xl">Selamat datang, {{ $displayName }}</h1>
                <p class="mt-2 text-sm leading-relaxed text-white/85 md:text-base">{{ $subtitle }}</p>
            </div>

            <div class="grid grid-cols-2 gap-2 md:flex md:items-center md:gap-3">
                @if ($isAdmin)
                <a href="{{ route('reports.results.index') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-full bg-white px-5 py-3 text-sm font-bold text-foreground transition hover:bg-white/90">
                    <i data-lucide="list-checks" class="size-4"></i>
                    Daftar Nilai
                </a>
                <a href="{{ route('reports.printing.index') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-full bg-white/15 px-5 py-3 text-sm font-semibold text-white ring-1 ring-white/30 transition hover:bg-white/25">
                    <i data-lucide="printer" class="size-4"></i>
                    Cetak Rapor
                </a>
                @else
                <a href="{{ route('assessment.grades.index') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-full bg-white px-5 py-3 text-sm font-bold text-foreground transition hover:bg-white/90">
                    <i data-lucide="clipboard-list" class="size-4"></i>
                    Isi Nilai Akhir
                </a>
                @if ($hasHomeroom)
                <a href="{{ route('reports.printing.index') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-full bg-white/15 px-5 py-3 text-sm font-semibold text-white ring-1 ring-white/30 transition hover:bg-white/25">
                    <i data-lucide="printer" class="size-4"></i>
                    Cetak Rapor
                </a>
                @endif
                @endif
            </div>
        </div>
    </section>

    @if (! $semester)
    <div class="rounded-2xl border border-dashed border-border bg-slate-50/60 px-6 py-16 text-center">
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
    <div class="rounded-2xl border border-dashed border-border bg-slate-50/60 px-6 py-16 text-center">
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
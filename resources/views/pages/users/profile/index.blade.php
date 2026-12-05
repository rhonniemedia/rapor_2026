@extends('layouts.main.app')

@section('title', 'Profil Saya')
@section('page_title', 'Profil Saya')
@section('page_subtitle', 'Kelola informasi akun dan keamanan Anda')

@php
$initials = collect(preg_split('/\s+/', trim($profile['name'])))
->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');

$fields = [
['label' => 'Nama Lengkap', 'value' => $profile['name'], 'icon' => 'user'],
['label' => 'Username', 'value' => $profile['username'], 'icon' => 'at-sign'],
['label' => 'Email', 'value' => $profile['email'], 'icon' => 'mail'],
['label' => 'Telepon', 'value' => $profile['phone'], 'icon' => 'phone'],
['label' => 'NIP', 'value' => $profile['nip'], 'icon' => 'id-card'],
['label' => 'Role', 'value' => $profile['role'], 'icon' => 'shield-check'],
];
@endphp

@section('content')
<div class="px-4 py-6 sm:px-6 md:p-8">

    {{-- 1. PAGE HEADER --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div class="min-w-0 max-w-2xl">
            <h1 class="text-2xl md:text-3xl font-bold text-foreground tracking-tight mb-1">Profil Saya</h1>
            <p class="text-xs sm:text-sm text-secondary leading-relaxed">
                Lihat informasi akun Anda dan perbarui kata sandi.
            </p>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:items-center gap-2.5 shrink-0">
            <a href="{{ route('users.profile.index') }}"
                title="Segarkan halaman"
                onclick="document.getElementById('refresh-icon')?.classList.add('animate-spin');"
                class="inline-flex items-center justify-center gap-2 h-10 sm:h-11 px-4 rounded-full border border-border bg-white text-foreground font-semibold text-xs sm:text-sm hover:border-primary hover:text-primary transition-all cursor-pointer whitespace-nowrap">
                <i id="refresh-icon" data-lucide="refresh-cw" class="size-4 shrink-0"></i>
                <span>Segarkan</span>
            </a>

            <button type="button"
                hx-get="{{ route('users.profile.edit-password') }}"
                hx-target="#modal-container"
                hx-swap="innerHTML"
                class="inline-flex items-center justify-center gap-2 h-10 sm:h-11 px-4 sm:px-5 rounded-full bg-primary text-white font-semibold text-xs sm:text-sm hover:bg-primary/90 shadow-sm shadow-primary/25 transition-all cursor-pointer whitespace-nowrap">
                <i data-lucide="key-round" class="size-4 shrink-0"></i>
                <span>Ubah Kata Sandi</span>
            </button>
        </div>
    </div>

    {{-- 2. KARTU IDENTITAS --}}
    <div class="bg-white rounded-2xl border border-border p-4 sm:p-5 md:p-6 shadow-2xs mb-4">
        <div class="flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-5">
            {{-- Avatar: foto bila ada dan bisa dimuat, selain itu inisial --}}
            <div class="relative size-16 sm:size-20 shrink-0 rounded-full bg-primary/10 border border-primary/20 flex items-center justify-center overflow-hidden shadow-sm">
                <span class="text-xl sm:text-2xl font-bold text-primary tracking-wide">{{ $initials ?: 'U' }}</span>
                @if ($profile['photo'])
                <img src="{{ $profile['photo'] }}" alt="Foto {{ $profile['name'] }}"
                    onerror="this.remove()"
                    class="absolute inset-0 size-full object-cover">
                @endif
            </div>

            <div class="flex-1 min-w-0">
                <h2 class="text-lg sm:text-xl font-bold text-foreground leading-snug">{{ $profile['name'] }}</h2>
                <p class="text-xs sm:text-sm text-secondary mt-0.5 truncate">{{ $profile['username'] }}</p>
                <span class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-primary/10 text-primary border border-primary/20 px-2.5 py-1 text-xs font-semibold">
                    <i data-lucide="shield-check" class="size-3"></i>
                    {{ $profile['role'] ?: '-' }}
                </span>
            </div>

            @if ($profile['active'])
            <span class="inline-flex items-center gap-1.5 self-start sm:self-center rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-1 text-xs font-semibold">
                <span class="size-1.5 rounded-full bg-emerald-500"></span>Aktif
            </span>
            @else
            <span class="inline-flex items-center gap-1.5 self-start sm:self-center rounded-full bg-slate-100 text-slate-600 border border-slate-200 px-2.5 py-1 text-xs font-semibold">
                <span class="size-1.5 rounded-full bg-slate-400"></span>Nonaktif
            </span>
            @endif
        </div>
    </div>

    {{-- 3. KARTU INFORMASI PRIBADI --}}
    <div class="bg-white rounded-2xl border border-border p-4 sm:p-5 md:p-6 shadow-2xs">
        <div class="flex items-start sm:items-center gap-3 sm:gap-3.5 mb-5">
            <div class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0 mt-0.5 sm:mt-0">
                <i data-lucide="id-card" class="size-5"></i>
            </div>
            <div class="min-w-0">
                <h2 class="text-base sm:text-lg font-bold text-foreground leading-snug">Informasi Pribadi</h2>
                <p class="text-xs sm:text-sm text-secondary mt-0.5 leading-relaxed">
                    Data bersumber dari data kepegawaian dan hanya dapat dilihat di sini.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($fields as $field)
            <div class="min-w-0">
                <label class="block text-sm font-medium text-foreground mb-1.5">{{ $field['label'] }}</label>
                <div class="w-full rounded-xl bg-slate-50 border border-border text-foreground text-sm px-3.5 py-2.5 flex items-center gap-2.5 min-h-[44px] cursor-default select-none">
                    <i data-lucide="{{ $field['icon'] }}" class="size-4 text-secondary/60 shrink-0"></i>
                    <span class="font-medium truncate" title="{{ $field['value'] }}">{{ $field['value'] ?: '-' }}</span>
                </div>
            </div>
            @endforeach
        </div>
    </div>

</div>
@endsection

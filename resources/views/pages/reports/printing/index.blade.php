@extends('layouts.main.app')

@section('title', 'Cetak Rapor')
@section('page_title', 'Cetak Rapor')
@section('page_subtitle', 'Pratinjau dan cetak rapor serta biodata peserta didik')

@section('content')
<div class="px-4 py-6 sm:px-6 md:p-8">

    <div class="flex flex-col gap-4 mb-6 lg:flex-row lg:items-end lg:justify-between">
        <div class="min-w-0 max-w-2xl">
            <h1 class="text-2xl md:text-3xl font-bold text-foreground tracking-tight mb-1">Cetak Rapor</h1>
            <p class="text-xs sm:text-sm text-secondary leading-relaxed">
                Pilih rombel, lalu telusuri rapor tiap peserta didik. Halaman ini hanya untuk admin dan wali kelas rombel yang bersangkutan.
            </p>
        </div>

        <div class="flex items-center gap-2.5 shrink-0">
            <form id="rapor-class-form"
                hx-get="{{ route('reports.printing.index') }}"
                hx-trigger="change"
                hx-target="#rapor-container"
                hx-select="#rapor-container"
                hx-swap="outerHTML"
                hx-push-url="true"
                class="w-full sm:w-72">
                <x-ui.select
                    name="class_group_id"
                    :options="$options"
                    :value="$selectedId"
                    placeholder="Pilih rombongan belajar" />
            </form>

            <a href="{{ route('reports.printing.index') }}"
                title="Segarkan halaman"
                aria-label="Segarkan halaman"
                class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl border border-border bg-white text-secondary hover:border-primary hover:text-primary transition-colors">
                <i data-lucide="refresh-cw" class="size-4"></i>
            </a>
        </div>
    </div>

    @include('pages.reports.printing.partials._preview')

</div>
@endsection

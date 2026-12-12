{{-- Dashboard wali kelas. Data: $homeroom = daftar rombel yang diwalikan (lihat DashboardService::homeroom). --}}
@php
$metricMeta = [
'nilai' => ['Nilai akhir', 'clipboard-list'],
'kokurikuler' => ['Kokurikuler', 'notebook-pen'],
'kehadiran' => ['Kehadiran', 'calendar-check'],
'catatan' => ['Catatan wali kelas', 'message-square-text'],
'ekskul' => ['Ekstrakurikuler', 'medal'],
];
@endphp

<section class="space-y-4 md:space-y-6">
    <div class="flex items-center gap-3">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"><i data-lucide="user-check" class="size-5"></i></span>
        <div class="min-w-0">
            <h2 class="text-base font-bold text-foreground sm:text-lg">Rombel yang Saya Walikan</h2>
            <p class="mt-0.5 text-xs text-secondary">Kelengkapan pengisian rapor pada kelas perwalian Anda</p>
        </div>
    </div>

    @foreach ($homeroom as $class)
    @php
    $nilai = $class['metrics']['nilai'];
    $unfilled = collect($class['assignments'])->filter(fn($a) => $a['expected'] > $a['filled'])->sortBy('pct')->values();
    @endphp

    <article class="rounded-2xl border border-border bg-white shadow-2xs">
        <header class="flex flex-col gap-3 border-b border-border p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5 md:p-6">
            <div class="min-w-0">
                <h3 class="truncate text-lg font-bold tracking-tight text-foreground">Kelas {{ $class['name'] }}</h3>
                <p class="mt-0.5 text-xs text-secondary">{{ $class['students'] }} peserta didik, {{ count($class['assignments']) }} mata pelajaran</p>
            </div>
            <div class="grid shrink-0 grid-cols-2 gap-2 sm:flex sm:items-center">
                <a href="{{ $class['urls']['leger'] }}" class="inline-flex h-10 items-center justify-center gap-2 whitespace-nowrap rounded-xl border sm:h-9 border-border bg-white px-3.5 text-xs font-semibold text-foreground transition-colors hover:border-primary hover:text-primary">
                    <i data-lucide="list-checks" class="size-4"></i>Daftar Nilai
                </a>
                <a href="{{ route('reports.printing.index', ['class_group_id' => $class['id']]) }}" class="inline-flex h-10 items-center justify-center gap-2 whitespace-nowrap rounded-xl bg-primary sm:h-9 px-3.5 text-xs font-semibold text-white transition-colors hover:bg-primary/90">
                    <i data-lucide="printer" class="size-4"></i>Cetak Rapor
                </a>
            </div>
        </header>

        <div class="grid grid-cols-1 gap-5 p-4 sm:p-5 md:gap-6 md:p-6 xl:grid-cols-5">
            {{-- Donat nilai akhir --}}
            <div class="xl:col-span-2">
                <p class="mb-4 text-sm font-semibold text-foreground">Kelengkapan nilai akhir</p>
                @if ($nilai['expected'] > 0)
                @include('pages.home.partials._donut', [
                'pct' => $nilai['pct'],
                'filled' => $nilai['filled'],
                'expected' => $nilai['expected'],
                'caption' => 'nilai akhir kelas ' . $class['name'],
                ])
                @else
                <p class="py-10 text-center text-sm text-secondary">Belum ada penugasan mapel di rombel ini.</p>
                @endif
            </div>

            {{-- Lima jenis penilaian --}}
            <div class="xl:col-span-3">
                <p class="mb-4 text-sm font-semibold text-foreground">Progres per jenis penilaian</p>
                <ul class="space-y-4">
                    @foreach ($metricMeta as $key => [$mTitle, $mIcon])
                    @php $m = $class['metrics'][$key]; @endphp
                    <li>
                        <a href="{{ $class['urls'][$key] }}" class="grid grid-cols-1 items-center gap-1.5 rounded-xl px-2 py-1.5 transition-colors hover:bg-muted/60 sm:grid-cols-[11rem_1fr] sm:gap-4">
                            <span class="flex items-center gap-2 text-sm font-medium text-foreground">
                                <i data-lucide="{{ $mIcon }}" class="size-4 text-secondary"></i>{{ $mTitle }}
                            </span>
                            @include('pages.home.partials._progress', [
                            'pct' => $m['pct'],
                            'filled' => $m['filled'],
                            'expected' => $m['expected'],
                            'label' => $mTitle,
                            'compact' => false,
                            ])
                        </a>
                    </li>
                    @endforeach
                </ul>
                <p class="mt-3 text-xs leading-relaxed text-secondary">
                    Ekstrakurikuler dihitung dari peserta yang sudah dinilai dan keterangannya terisi.
                </p>
            </div>
        </div>

        {{-- Rincian per mapel --}}
        <div class="border-t border-border p-4 sm:p-5 md:p-6">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                <p class="text-sm font-semibold text-foreground">Nilai akhir per mata pelajaran</p>
                <span class="text-xs text-secondary">
                    {{ $unfilled->isEmpty() ? 'Semua mapel sudah lengkap' : $unfilled->count() . ' mapel belum lengkap' }}
                </span>
            </div>

            @forelse ($class['assignments'] as $a)
            <a href="{{ $a['url'] }}" class="grid grid-cols-1 items-center gap-1.5 rounded-xl px-2 py-2 transition-colors hover:bg-muted/60 md:grid-cols-[minmax(0,16rem)_1fr] md:gap-4">
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium text-foreground">{{ $a['subject'] }}</p>
                    <p class="truncate text-[11px] text-secondary">{{ $a['staff'] ?? 'Guru belum ditentukan' }}</p>
                </div>
                @include('pages.home.partials._progress', [
                'pct' => $a['pct'],
                'filled' => $a['filled'],
                'expected' => $a['expected'],
                'label' => $a['subject'],
                'compact' => false,
                ])
            </a>
            @empty
            <p class="py-6 text-center text-sm text-secondary">Belum ada penugasan mapel.</p>
            @endforelse
        </div>
    </article>
    @endforeach
</section>
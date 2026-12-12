{{-- Dashboard guru mapel. Data: $teacher = daftar kelas yang diampu, hanya mapel penugasannya sendiri. --}}
@php
$totalFilled = collect($teacher)->sum(fn($c) => $c['metrics']['nilai']['filled']);
$totalExpected = collect($teacher)->sum(fn($c) => $c['metrics']['nilai']['expected']);
$totalPct = $totalExpected > 0 ? ($totalFilled >= $totalExpected ? 100 : (int) floor($totalFilled / $totalExpected * 100)) : null;
$assignmentCount = collect($teacher)->sum(fn($c) => count($c['assignments']));
@endphp

<section class="space-y-4 md:space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"><i data-lucide="book-open" class="size-5"></i></span>
            <div class="min-w-0">
                <h2 class="text-base font-bold text-foreground sm:text-lg">Kelas yang Saya Ampu</h2>
                <p class="mt-0.5 text-xs text-secondary">{{ $assignmentCount }} penugasan di {{ count($teacher) }} kelas</p>
            </div>
        </div>

        <div class="w-full rounded-2xl border border-border bg-white px-4 py-3 shadow-2xs sm:w-80">
            <p class="mb-1.5 text-xs font-semibold text-secondary">Keseluruhan nilai akhir saya</p>
            @include('pages.home.partials._progress', [
            'pct' => $totalPct,
            'filled' => $totalFilled,
            'expected' => $totalExpected,
            'label' => 'Keseluruhan nilai akhir',
            'compact' => false,
            ])
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 md:gap-6 xl:grid-cols-2">
        @foreach ($teacher as $class)
        @php $nilai = $class['metrics']['nilai']; @endphp
        <article class="rounded-2xl border border-border bg-white shadow-2xs">
            <header class="flex items-center justify-between gap-3 border-b border-border p-4 sm:p-5">
                <div class="min-w-0">
                    <h3 class="truncate text-base font-bold text-foreground">Kelas {{ $class['name'] }}</h3>
                    <p class="mt-0.5 text-xs text-secondary">{{ $class['students'] }} peserta didik</p>
                </div>
                <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-bold ring-1
                    {{ $nilai['pct'] === null ? 'bg-slate-50 text-slate-600 ring-slate-200' : ($nilai['pct'] >= 100 ? 'bg-emerald-50 text-emerald-700 ring-emerald-100' : ($nilai['pct'] >= 50 ? 'bg-amber-50 text-amber-700 ring-amber-100' : 'bg-red-50 text-red-600 ring-red-100')) }}">
                    {{ $nilai['pct'] === null ? '-' : $nilai['pct'] . '%' }}
                </span>
            </header>

            <div class="p-1.5 sm:p-3">
                @foreach ($class['assignments'] as $a)
                <a href="{{ $a['url'] }}" class="block rounded-xl px-3 py-3 transition-colors hover:bg-muted/60">
                    <div class="mb-1.5 flex items-center justify-between gap-3">
                        <span class="truncate text-sm font-semibold text-foreground">{{ $a['subject'] }}</span>
                        @if ($a['pct'] !== null && $a['pct'] >= 100)
                        <span class="inline-flex shrink-0 items-center gap-1 text-[11px] font-semibold text-emerald-600">
                            <i data-lucide="circle-check" class="size-3.5"></i>Lengkap
                        </span>
                        @else
                        <span class="shrink-0 text-[11px] text-secondary">
                            {{ max(0, $a['expected'] - $a['filled']) }} siswa belum dinilai
                        </span>
                        @endif
                    </div>
                    @include('pages.home.partials._progress', [
                    'pct' => $a['pct'],
                    'filled' => $a['filled'],
                    'expected' => $a['expected'],
                    'label' => $a['subject'] . ' ' . $class['name'],
                    'compact' => false,
                    ])
                </a>
                @endforeach
            </div>
        </article>
        @endforeach
    </div>
</section>
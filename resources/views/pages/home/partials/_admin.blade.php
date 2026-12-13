{{-- Dashboard admin / superadmin. Data: $admin (lihat DashboardService). --}}
@php
$overall = $admin['overall'];
$stats = $admin['stats'];
$issues = $admin['issues'];
$setting = $admin['setting'];

$metricMeta = [
'nilai' => ['Nilai akhir', 'clipboard-list'],
'kokurikuler' => ['Kokurikuler', 'notebook-pen'],
'kehadiran' => ['Kehadiran', 'calendar-check'],
'catatan' => ['Catatan wali kelas', 'message-square-text'],
'ekskul' => ['Ekstrakurikuler', 'medal'],
];

$statCards = [
['Rombel', $stats['classes'], 'Rombongan belajar semester ini', 'school', 'from-sky-500 to-indigo-600 shadow-indigo-500/30', route('classes.classes.index')],
['Peserta didik', $stats['students'], 'Siswa aktif di seluruh rombel', 'users', 'from-emerald-500 to-teal-600 shadow-emerald-500/30', route('classes.classes.index')],
['Guru pengampu', $stats['teachers'], 'Guru yang memiliki penugasan', 'user-round-check', 'from-amber-400 to-orange-500 shadow-orange-500/30', route('classes.teachers.index')],
['Penugasan mapel', $stats['assignments'], 'Mapel yang sudah ditugaskan', 'book-open', 'from-rose-500 to-red-600 shadow-red-500/30', route('classes.classes.index')],
];

$issueCount = count($issues['no_homeroom']) + count($issues['no_assignments']) + count($issues['no_teacher']) + ($issues['no_setting'] ? 1 : 0);
$daysLeft = $setting ? (int) now()->startOfDay()->diffInDays($setting['date']->copy()->startOfDay(), false) : null;
@endphp

{{-- Kartu ringkasan --}}
<section class="grid grid-cols-2 gap-3 sm:gap-4 md:gap-5 lg:grid-cols-4">
    @foreach ($statCards as [$sTitle, $sValue, $sCaption, $sIcon, $sTone, $sUrl])
    <a href="{{ $sUrl }}"
        class="group flex flex-col gap-4 rounded-2xl border border-border bg-white p-4 shadow-2xs transition-all sm:gap-5 sm:p-5 duration-300 hover:-translate-y-1 hover:border-primary/30 hover:shadow-xl hover:shadow-primary/5 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br sm:size-12 sm:rounded-2xl {{ $sTone }} text-white shadow-lg transition-transform duration-300 group-hover:scale-105">
            <i data-lucide="{{ $sIcon }}" class="size-5 sm:size-6"></i>
        </span>
        <div>
            <p class="text-2xl font-extrabold leading-none tracking-tight tabular-nums text-foreground sm:text-3xl md:text-[34px]">{{ number_format($sValue, 0, ',', '.') }}</p>
            <p class="mt-2 text-sm font-semibold text-foreground sm:mt-2.5">{{ $sTitle }}</p>
            <p class="mt-0.5 text-xs text-secondary">{{ $sCaption }}</p>
        </div>
    </a>
    @endforeach
</section>

{{-- Donat + progres per jenis penilaian --}}
<section class="grid grid-cols-1 gap-4 md:gap-6 xl:grid-cols-3">
    <div class="rounded-2xl border border-border bg-white p-4 shadow-2xs sm:p-5 md:p-6">
        <div class="mb-5 flex items-center gap-3">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"><i data-lucide="pie-chart" class="size-5"></i></span>
            <div class="min-w-0">
                <h2 class="text-base font-bold text-foreground sm:text-lg">Kelengkapan Nilai Akhir</h2>
                <p class="mt-0.5 text-xs text-secondary">Seluruh rombel, semua mapel penugasan</p>
            </div>
        </div>

        @if ($overall['nilai']['expected'] > 0)
        @include('pages.home.partials._donut', [
        'pct' => $overall['nilai']['pct'],
        'filled' => $overall['nilai']['filled'],
        'expected' => $overall['nilai']['expected'],
        'caption' => 'nilai akhir',
        ])
        @else
        <p class="py-10 text-center text-sm text-secondary">Belum ada penugasan mapel untuk dihitung.</p>
        @endif
    </div>

    <div class="flex flex-col gap-4 md:gap-6 xl:col-span-2">
        <div class="rounded-2xl border border-border bg-white p-4 shadow-2xs sm:p-5 md:p-6">
            <div class="mb-5 flex items-center gap-3">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"><i data-lucide="chart-no-axes-column" class="size-5"></i></span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-foreground sm:text-lg">Progres per Jenis Penilaian</h2>
                    <p class="mt-0.5 text-xs text-secondary">Gabungan seluruh rombel pada semester ini</p>
                </div>
            </div>

            <ul class="space-y-4">
                @foreach ($metricMeta as $key => [$mTitle, $mIcon])
                <li class="grid grid-cols-1 items-center gap-1.5 sm:grid-cols-[11rem_1fr] sm:gap-4">
                    <span class="flex items-center gap-2 text-sm font-medium text-foreground">
                        <i data-lucide="{{ $mIcon }}" class="size-4 text-secondary"></i>{{ $mTitle }}
                    </span>
                    @include('pages.home.partials._progress', [
                    'pct' => $overall[$key]['pct'],
                    'filled' => $overall[$key]['filled'],
                    'expected' => $overall[$key]['expected'],
                    'label' => $mTitle,
                    'compact' => false,
                    ])
                </li>
                @endforeach
            </ul>
        </div>

        {{-- Pengaturan rapor --}}
        @if ($setting)
        <div class="flex items-center gap-3 rounded-2xl border border-border bg-white p-4 shadow-2xs sm:gap-4 sm:p-5">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600"><i data-lucide="calendar-clock" class="size-5"></i></span>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-bold text-foreground">Tanggal rapor {{ $setting['date']->locale('id')->translatedFormat('d F Y') }}</p>
                <p class="mt-0.5 truncate text-xs text-secondary">Kepala sekolah: {{ $setting['headmaster'] ?? 'belum ditetapkan' }}</p>
            </div>
            <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1
                {{ $daysLeft < 0 ? 'bg-slate-50 text-slate-600 ring-slate-200' : ($daysLeft <= 7 ? 'bg-red-50 text-red-600 ring-red-100' : ($daysLeft <= 30 ? 'bg-amber-50 text-amber-700 ring-amber-100' : 'bg-emerald-50 text-emerald-700 ring-emerald-100')) }}">
                {{ $daysLeft < 0 ? 'Sudah lewat ' . abs($daysLeft) . ' hari' : ($daysLeft === 0 ? 'Hari ini' : $daysLeft . ' hari lagi') }}
            </span>
        </div>
        @endif
    </div>
</section>

{{-- Progres per rombel --}}
<section class="rounded-2xl border border-border bg-white shadow-2xs">
    <div class="flex items-center gap-3 p-4 pb-3 sm:p-5 sm:pb-4 md:p-6 md:pb-4">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"><i data-lucide="table-properties" class="size-5"></i></span>
        <div class="min-w-0">
            <h2 class="text-base font-bold text-foreground sm:text-lg">Progres per Rombel</h2>
            <p class="mt-0.5 text-xs text-secondary">Ketuk untuk membuka halaman pengisiannya</p>
        </div>
    </div>

    @if (empty($admin['classes']))
    <p class="px-4 pb-8 pt-4 text-center sm:px-6 text-sm text-secondary">Belum ada rombel pada semester ini.</p>
    @else
    @php
    // Warna progres berdasarkan persentase (kelas ditulis utuh agar terdeteksi Tailwind)
    $tone = fn ($pct) => $pct >= 80
    ? ['bar' => 'bg-emerald-500', 'text' => 'text-emerald-700', 'chip' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20']
    : ($pct >= 50
    ? ['bar' => 'bg-amber-500', 'text' => 'text-amber-700', 'chip' => 'bg-amber-50 text-amber-700 ring-amber-600/20']
    : ['bar' => 'bg-rose-500', 'text' => 'text-rose-700', 'chip' => 'bg-rose-50 text-rose-700 ring-rose-600/20']);
    @endphp

    {{-- Mobile: kartu ringkas per rombel, ketuk untuk membuka rincian --}}
    <div class="max-h-[40rem] space-y-2.5 overflow-y-auto border-t border-border bg-slate-50/60 p-3 sm:p-4 md:hidden">
        @foreach ($admin['classes'] as $class)
        @php
        $avg = (int) round(collect($class['metrics'])->avg('pct') ?? 0);
        $avgTone = $tone($avg);
        $low = collect($class['metrics'])->filter(fn ($m) => $m['pct'] < 50)->count();
            @endphp
            <details class="group overflow-hidden rounded-xl border border-border bg-white shadow-2xs open:shadow-md">
                <summary class="flex cursor-pointer list-none items-center gap-3 p-3.5 active:bg-muted/40 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary [&::-webkit-details-marker]:hidden">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="truncate text-[15px] font-bold text-foreground">{{ $class['name'] }}</h3>
                            <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-bold tabular-nums ring-1 ring-inset {{ $avgTone['chip'] }}">{{ $avg }}%</span>
                        </div>
                        <p class="mt-0.5 truncate text-xs text-secondary">
                            {{ $class['students'] }} siswa
                            @if ($low > 0)
                            <span class="text-rose-600">&middot; {{ $low }} perlu perhatian</span>
                            @endif
                        </p>
                        {{-- Indikator 5 penilaian: satu segmen per jenis, urutan sama dengan rincian --}}
                        <div class="mt-2.5 flex gap-1" aria-hidden="true">
                            @foreach (array_keys($metricMeta) as $key)
                            @php $mt = $tone($class['metrics'][$key]['pct']); @endphp
                            <span class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100">
                                <span class="block h-full rounded-full {{ $mt['bar'] }}" style="width: {{ min(100, max(0, $class['metrics'][$key]['pct'])) }}%"></span>
                            </span>
                            @endforeach
                        </div>
                    </div>
                    <i data-lucide="chevron-down" class="size-5 shrink-0 text-secondary transition-transform duration-200 group-open:rotate-180"></i>
                </summary>

                <div class="border-t border-border/60">
                    <p class="flex items-center gap-1.5 px-3.5 pt-3 text-xs text-secondary">
                        <i data-lucide="user-round" class="size-3.5 shrink-0"></i>
                        <span class="truncate">{{ $class['homeroom'] ?? 'Wali kelas belum ditentukan' }}</span>
                    </p>

                    <ul class="mt-1 divide-y divide-border/60">
                        @foreach ($metricMeta as $key => [$mTitle, $mIcon])
                        @php $m = $class['metrics'][$key]; $t = $tone($m['pct']); @endphp
                        <li>
                            <a href="{{ $class['urls'][$key] }}"
                                class="flex items-center gap-3 px-3.5 py-3 active:bg-muted/40 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary"
                                aria-label="{{ $mTitle }}: {{ $m['filled'] }} dari {{ $m['expected'] }}, {{ $m['pct'] }} persen">
                                <i data-lucide="{{ $mIcon }}" class="size-4 shrink-0 text-secondary"></i>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-baseline justify-between gap-2">
                                        <span class="truncate text-[13px] font-medium text-foreground">{{ $mTitle }}</span>
                                        <span class="shrink-0 text-xs tabular-nums text-secondary">
                                            {{ $m['filled'] }}/{{ $m['expected'] }}
                                            <b class="ml-1 font-bold {{ $t['text'] }}">{{ $m['pct'] }}%</b>
                                        </span>
                                    </div>
                                    <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-100">
                                        <div class="h-full rounded-full {{ $t['bar'] }}" style="width: {{ min(100, max(0, $m['pct'])) }}%"></div>
                                    </div>
                                </div>
                                <i data-lucide="chevron-right" class="size-4 shrink-0 text-secondary/50"></i>
                            </a>
                        </li>
                        @endforeach
                    </ul>

                    <a href="{{ $class['urls']['leger'] }}"
                        class="flex items-center justify-center gap-2 border-t border-border/60 bg-slate-50 px-3.5 py-3 text-[13px] font-semibold text-primary active:bg-muted/60 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary">
                        <i data-lucide="table-2" class="size-4"></i>
                        Buka leger {{ $class['name'] }}
                    </a>
                </div>
            </details>
            @endforeach
    </div>

    {{-- Tablet/desktop: tabel --}}
    <div class="hidden max-h-[34rem] overflow-auto border-t border-border md:block">
        <table class="w-full min-w-[860px] border-separate border-spacing-0 text-sm">
            <thead class="sticky top-0 z-10 bg-slate-50 text-xs text-secondary">
                <tr>
                    <th class="sticky left-0 z-20 min-w-[10rem] border-b border-border bg-slate-50 px-4 py-3 text-left font-semibold sm:px-5 md:px-6">Rombel</th>
                    @foreach ($metricMeta as [$mTitle, $mIcon])
                    <th class="w-36 border-b border-border px-3 py-3 text-left font-semibold">{{ $mTitle }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($admin['classes'] as $class)
                <tr class="transition-colors hover:bg-muted/40">
                    <td class="sticky left-0 z-[1] min-w-[10rem] border-b border-border/60 bg-white px-4 py-3 sm:px-5 md:px-6">
                        <a href="{{ $class['urls']['leger'] }}" class="font-semibold text-foreground hover:text-primary">{{ $class['name'] }}</a>
                        <p class="mt-0.5 truncate text-xs text-secondary">
                            {{ $class['students'] }} siswa, {{ $class['homeroom'] ?? 'wali kelas belum ditentukan' }}
                        </p>
                    </td>
                    @foreach (array_keys($metricMeta) as $key)
                    @php $m = $class['metrics'][$key]; @endphp
                    <td class="border-b border-border/60 px-3 py-3">
                        <a href="{{ $class['urls'][$key] }}" class="block" title="{{ $metricMeta[$key][0] }}: {{ $m['filled'] }} dari {{ $m['expected'] }}">
                            @include('pages.home.partials._progress', [
                            'pct' => $m['pct'],
                            'filled' => $m['filled'],
                            'expected' => $m['expected'],
                            'label' => $metricMeta[$key][0],
                            'compact' => true,
                            ])
                        </a>
                    </td>
                    @endforeach
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</section>

{{-- Perlu perhatian, nilai terendah, aktivitas --}}
<section class="grid grid-cols-1 gap-4 md:gap-6 lg:grid-cols-3">

    {{-- Perlu perhatian: daftar pemeriksaan selalu tampil, baris dibagi rata mengisi kartu --}}
    @php
    $names = fn ($list) => collect($list)->take(4)->pluck('name')->implode(', ') . (count($list) > 4 ? ', dan lainnya' : '');

    $checks = [
    [
    'bad' => (bool) $issues['no_setting'],
    'icon' => 'settings-2',
    'ok' => 'Pengaturan rapor sudah dibuat',
    'okNote' => 'Tanggal dan kepala sekolah sudah ditetapkan',
    'title' => 'Pengaturan rapor belum dibuat',
    'note' => 'Diperlukan untuk tanggal dan tanda tangan rapor.',
    'url' => route('reports.settings.index'),
    'cta' => 'Buat sekarang',
    ],
    [
    'bad' => (bool) $issues['no_homeroom'],
    'icon' => 'user-round',
    'ok' => 'Semua rombel punya wali kelas',
    'okNote' => 'Tidak ada rombel tanpa wali kelas',
    'title' => count($issues['no_homeroom']) . ' rombel belum punya wali kelas',
    'note' => $names($issues['no_homeroom']),
    ],
    [
    'bad' => (bool) $issues['no_assignments'],
    'icon' => 'book-open',
    'ok' => 'Semua rombel punya penugasan mapel',
    'okNote' => 'Setiap rombel sudah memiliki mapel',
    'title' => count($issues['no_assignments']) . ' rombel belum punya penugasan mapel',
    'note' => $names($issues['no_assignments']),
    ],
    [
    'bad' => (bool) $issues['no_teacher'],
    'icon' => 'user-round-check',
    'ok' => 'Semua penugasan sudah ada gurunya',
    'okNote' => 'Tidak ada mapel tanpa guru pengampu',
    'title' => count($issues['no_teacher']) . ' penugasan belum ada gurunya',
    'note' => collect($issues['no_teacher'])->take(3)->map(fn ($i) => $i['class'] . ': ' . $i['subject'])->implode('; ') . (count($issues['no_teacher']) > 3 ? '; dan ' . (count($issues['no_teacher']) - 3) . ' lainnya' : ''),
    'url' => $issues['no_teacher'][0]['url'] ?? null,
    'cta' => 'Tetapkan guru',
    ],
    ];
    @endphp

    <div class="flex flex-col rounded-2xl border border-border bg-white p-4 shadow-2xs sm:p-5 md:p-6">
        <div class="mb-4 flex items-center gap-3">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $issueCount ? 'bg-amber-50 text-amber-600' : 'bg-emerald-50 text-emerald-600' }}">
                <i data-lucide="{{ $issueCount ? 'triangle-alert' : 'circle-check' }}" class="size-5"></i>
            </span>
            <div class="min-w-0">
                <h2 class="text-base font-bold text-foreground sm:text-lg">Perlu Perhatian</h2>
                <p class="mt-0.5 text-xs text-secondary">{{ $issueCount ? $issueCount . ' hal perlu ditindaklanjuti' : 'Semua data dasar sudah lengkap' }}</p>
            </div>
        </div>

        <ul class="flex flex-1 flex-col gap-2.5">
            @foreach ($checks as $c)
            <li class="flex flex-1 items-center gap-3 rounded-xl px-3.5 py-3 {{ $c['bad'] ? 'bg-amber-50 ring-1 ring-amber-100' : 'bg-slate-50' }}">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-full {{ $c['bad'] ? 'bg-amber-100 text-amber-600' : 'bg-emerald-100 text-emerald-600' }}">
                    <i data-lucide="{{ $c['bad'] ? $c['icon'] : 'check' }}" class="size-4"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold {{ $c['bad'] ? 'text-amber-900' : 'text-foreground' }}">{{ $c['bad'] ? $c['title'] : $c['ok'] }}</p>
                    <p class="mt-0.5 text-xs leading-relaxed {{ $c['bad'] ? 'text-amber-800/80' : 'text-secondary' }}">{{ $c['bad'] ? $c['note'] : $c['okNote'] }}</p>
                    @if ($c['bad'] && ! empty($c['url']))
                    <a href="{{ $c['url'] }}" class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-amber-900 underline underline-offset-2">
                        {{ $c['cta'] }}<i data-lucide="arrow-right" class="size-3"></i>
                    </a>
                    @endif
                </div>
            </li>
            @endforeach
        </ul>
    </div>

    {{-- Nilai terendah --}}
    <div class="flex flex-col rounded-2xl border border-border bg-white p-4 shadow-2xs sm:p-5 md:p-6">
        <div class="mb-3 flex items-center gap-3">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600"><i data-lucide="trending-down" class="size-5"></i></span>
            <div class="min-w-0">
                <h2 class="text-base font-bold text-foreground sm:text-lg">Nilai Terendah</h2>
                <p class="mt-0.5 text-xs text-secondary">Lima rombel dengan nilai akhir paling sedikit terisi</p>
            </div>
        </div>

        @if (count($admin['lowest']))
        {{-- Baris dibagi rata mengisi tinggi kartu, sehingga tidak ada ruang kosong di bawah --}}
        <div class="flex flex-1 flex-col divide-y divide-border/60">
            @foreach ($admin['lowest'] as $i => $class)
            <a href="{{ $class['urls']['nilai'] }}" class="group flex flex-1 items-center gap-3 rounded-xl px-2 py-3 transition-colors hover:bg-muted/60">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-secondary transition-colors group-hover:bg-white">{{ $i + 1 }}</span>
                <div class="min-w-0 flex-1">
                    <div class="mb-1.5 flex items-center justify-between gap-3">
                        <span class="truncate text-sm font-semibold text-foreground">{{ $class['name'] }}</span>
                        <span class="shrink-0 truncate text-[11px] text-secondary">{{ $class['homeroom'] ?? 'tanpa wali kelas' }}</span>
                    </div>
                    @include('pages.home.partials._progress', [
                    'pct' => $class['metrics']['nilai']['pct'],
                    'filled' => $class['metrics']['nilai']['filled'],
                    'expected' => $class['metrics']['nilai']['expected'],
                    'label' => 'Nilai akhir ' . $class['name'],
                    'compact' => false,
                    ])
                </div>
            </a>
            @endforeach
        </div>

        <a href="{{ route('reports.results.index') }}" class="mt-3 inline-flex items-center justify-center gap-1.5 rounded-xl bg-slate-50 px-3 py-2.5 text-xs font-semibold text-foreground transition-colors hover:bg-slate-100">
            Lihat semua nilai
            <i data-lucide="arrow-right" class="size-3.5"></i>
        </a>
        @else
        <div class="flex flex-1 flex-col items-center justify-center py-8 text-center">
            <span class="flex size-14 items-center justify-center rounded-full bg-slate-50"><i data-lucide="bar-chart-3" class="size-7 text-border"></i></span>
            <p class="mt-3 text-sm font-semibold text-foreground">Belum ada data</p>
            <p class="mt-1 max-w-[15rem] text-xs leading-relaxed text-secondary">Peringkat muncul setelah ada rombel dengan penugasan mapel.</p>
        </div>
        @endif
    </div>

    {{-- Aktivitas terbaru --}}
    <div class="flex flex-col rounded-2xl border border-border bg-white p-4 shadow-2xs sm:p-5 md:p-6">
        <div class="mb-3 flex items-center gap-3">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"><i data-lucide="history" class="size-5"></i></span>
            <div class="min-w-0">
                <h2 class="text-base font-bold text-foreground sm:text-lg">Aktivitas Terbaru</h2>
                <p class="mt-0.5 text-xs text-secondary">Pengisian nilai akhir terakhir</p>
            </div>
        </div>

        @if (count($admin['activities']))
        <div class="flex flex-1 flex-col divide-y divide-border/60">
            @foreach ($admin['activities'] as $item)
            <div class="flex flex-1 items-center gap-3 py-2.5">
                <span class="size-1.5 shrink-0 rounded-full bg-emerald-400"></span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-foreground">{{ $item['student'] }}</p>
                    <p class="truncate text-xs text-secondary">{{ $item['subject'] }}, oleh {{ $item['by'] }}</p>
                </div>
                <span class="shrink-0 text-[11px] text-secondary">{{ $item['at']?->locale('id')->diffForHumans(null, true, true) }}</span>
            </div>
            @endforeach
        </div>
        @else
        <div class="flex flex-1 flex-col items-center justify-center py-8 text-center">
            <span class="flex size-14 items-center justify-center rounded-full bg-slate-50"><i data-lucide="clipboard-pen" class="size-7 text-border"></i></span>
            <p class="mt-3 text-sm font-semibold text-foreground">Belum ada aktivitas</p>
            <p class="mt-1 max-w-[15rem] text-xs leading-relaxed text-secondary">Pengisian nilai akhir oleh guru akan tampil di sini.</p>
        </div>
        @endif
    </div>
</section>
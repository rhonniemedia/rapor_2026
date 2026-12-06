{{-- Dashboard admin / superadmin. Data: $admin (lihat DashboardService::admin). --}}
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
<section class="grid grid-cols-2 gap-4 md:gap-5 lg:grid-cols-4">
    @foreach ($statCards as [$sTitle, $sValue, $sCaption, $sIcon, $sTone, $sUrl])
    <a href="{{ $sUrl }}"
        class="group flex flex-col gap-5 rounded-2xl border border-border bg-white p-5 transition-all duration-300 hover:-translate-y-1 hover:border-primary/30 hover:shadow-xl hover:shadow-primary/5 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary">
        <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br {{ $sTone }} text-white shadow-lg transition-transform duration-300 group-hover:scale-105">
            <i data-lucide="{{ $sIcon }}" class="size-6"></i>
        </span>
        <div>
            <p class="text-3xl font-extrabold leading-none tracking-tight tabular-nums text-foreground md:text-[34px]">{{ number_format($sValue, 0, ',', '.') }}</p>
            <p class="mt-2.5 text-sm font-semibold text-foreground">{{ $sTitle }}</p>
            <p class="mt-0.5 text-xs text-secondary">{{ $sCaption }}</p>
        </div>
    </a>
    @endforeach
</section>

{{-- Donat + progres per jenis penilaian --}}
<section class="grid grid-cols-1 gap-6 xl:grid-cols-3">
    <div class="rounded-2xl border border-border bg-white p-5 md:p-6">
        <div class="mb-5 flex items-center gap-3">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"><i data-lucide="pie-chart" class="size-5"></i></span>
            <div class="min-w-0">
                <h2 class="text-base font-bold text-foreground">Kelengkapan Nilai Akhir</h2>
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

    <div class="flex flex-col gap-6 xl:col-span-2">
        <div class="rounded-2xl border border-border bg-white p-5 md:p-6">
            <div class="mb-5 flex items-center gap-3">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"><i data-lucide="chart-no-axes-column" class="size-5"></i></span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-foreground">Progres per Jenis Penilaian</h2>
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
        <div class="flex items-center gap-4 rounded-2xl border border-border bg-white p-5">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600"><i data-lucide="calendar-clock" class="size-5"></i></span>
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
<section class="rounded-2xl border border-border bg-white">
    <div class="flex items-center gap-3 p-5 pb-4 md:p-6 md:pb-4">
        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"><i data-lucide="table-properties" class="size-5"></i></span>
        <div class="min-w-0">
            <h2 class="text-base font-bold text-foreground">Progres per Rombel</h2>
            <p class="mt-0.5 text-xs text-secondary">Klik angka untuk membuka halaman pengisiannya</p>
        </div>
    </div>

    @if (empty($admin['classes']))
    <p class="px-6 pb-10 pt-4 text-center text-sm text-secondary">Belum ada rombel pada semester ini.</p>
    @else
    <div class="max-h-[34rem] overflow-auto border-t border-border">
        <table class="w-full min-w-[860px] border-separate border-spacing-0 text-sm">
            <thead class="sticky top-0 z-10 bg-slate-50 text-xs text-secondary">
                <tr>
                    <th class="border-b border-border px-5 py-3 text-left font-semibold">Rombel</th>
                    @foreach ($metricMeta as [$mTitle, $mIcon])
                    <th class="w-36 border-b border-border px-3 py-3 text-left font-semibold">{{ $mTitle }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($admin['classes'] as $class)
                <tr class="transition-colors hover:bg-muted/40">
                    <td class="border-b border-border/60 px-5 py-3">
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
<section class="grid grid-cols-1 gap-6 lg:grid-cols-3">

    <div class="rounded-2xl border border-border bg-white p-5 md:p-6">
        <div class="mb-4 flex items-center gap-3">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl {{ $issueCount ? 'bg-amber-50 text-amber-600' : 'bg-emerald-50 text-emerald-600' }}">
                <i data-lucide="{{ $issueCount ? 'triangle-alert' : 'circle-check' }}" class="size-5"></i>
            </span>
            <div class="min-w-0">
                <h2 class="text-base font-bold text-foreground">Perlu Perhatian</h2>
                <p class="mt-0.5 text-xs text-secondary">{{ $issueCount ? $issueCount . ' hal perlu ditindaklanjuti' : 'Semua data dasar sudah lengkap' }}</p>
            </div>
        </div>

        <ul class="space-y-2.5 text-sm">
            @if ($issues['no_setting'])
            <li class="flex items-start gap-2.5 rounded-xl bg-amber-50 px-3 py-2.5 text-amber-900">
                <i data-lucide="settings-2" class="mt-0.5 size-4 shrink-0 text-amber-600"></i>
                <span>Pengaturan rapor semester ini belum dibuat.
                    <a href="{{ route('reports.settings.index') }}" class="font-semibold underline underline-offset-2">Buat sekarang</a></span>
            </li>
            @endif

            @if ($issues['no_homeroom'])
            <li class="rounded-xl bg-slate-50 px-3 py-2.5">
                <p class="font-semibold text-foreground">{{ count($issues['no_homeroom']) }} rombel belum punya wali kelas</p>
                <p class="mt-0.5 text-xs text-secondary">{{ collect($issues['no_homeroom'])->take(4)->pluck('name')->implode(', ') }}{{ count($issues['no_homeroom']) > 4 ? ', dan lainnya' : '' }}</p>
            </li>
            @endif

            @if ($issues['no_assignments'])
            <li class="rounded-xl bg-slate-50 px-3 py-2.5">
                <p class="font-semibold text-foreground">{{ count($issues['no_assignments']) }} rombel belum punya penugasan mapel</p>
                <p class="mt-0.5 text-xs text-secondary">{{ collect($issues['no_assignments'])->take(4)->pluck('name')->implode(', ') }}{{ count($issues['no_assignments']) > 4 ? ', dan lainnya' : '' }}</p>
            </li>
            @endif

            @if ($issues['no_teacher'])
            <li class="rounded-xl bg-slate-50 px-3 py-2.5">
                <p class="font-semibold text-foreground">{{ count($issues['no_teacher']) }} penugasan belum ada gurunya</p>
                <ul class="mt-1 space-y-0.5 text-xs text-secondary">
                    @foreach (array_slice($issues['no_teacher'], 0, 4) as $item)
                    <li class="truncate"><a href="{{ $item['url'] }}" class="hover:text-primary">{{ $item['class'] }}: {{ $item['subject'] }}</a></li>
                    @endforeach
                    @if (count($issues['no_teacher']) > 4)
                    <li>dan {{ count($issues['no_teacher']) - 4 }} lainnya</li>
                    @endif
                </ul>
            </li>
            @endif

            @if (! $issueCount)
            <li class="py-6 text-center text-sm text-secondary">Tidak ada yang perlu ditindaklanjuti.</li>
            @endif
        </ul>
    </div>

    <div class="rounded-2xl border border-border bg-white p-5 md:p-6">
        <div class="mb-4 flex items-center gap-3">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600"><i data-lucide="trending-down" class="size-5"></i></span>
            <div class="min-w-0">
                <h2 class="text-base font-bold text-foreground">Nilai Terendah</h2>
                <p class="mt-0.5 text-xs text-secondary">Lima rombel dengan nilai akhir paling sedikit terisi</p>
            </div>
        </div>

        @forelse ($admin['lowest'] as $class)
        <a href="{{ $class['urls']['nilai'] }}" class="block rounded-xl px-2 py-2.5 transition-colors hover:bg-muted/60">
            <div class="mb-1.5 flex items-center justify-between gap-3">
                <span class="truncate text-sm font-semibold text-foreground">{{ $class['name'] }}</span>
                <span class="shrink-0 text-[11px] text-secondary">{{ $class['homeroom'] ?? 'tanpa wali kelas' }}</span>
            </div>
            @include('pages.home.partials._progress', [
            'pct' => $class['metrics']['nilai']['pct'],
            'filled' => $class['metrics']['nilai']['filled'],
            'expected' => $class['metrics']['nilai']['expected'],
            'label' => 'Nilai akhir ' . $class['name'],
            'compact' => false,
            ])
        </a>
        @empty
        <p class="py-8 text-center text-sm text-secondary">Belum ada data untuk dibandingkan.</p>
        @endforelse
    </div>

    <div class="rounded-2xl border border-border bg-white p-5 md:p-6">
        <div class="mb-4 flex items-center gap-3">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"><i data-lucide="history" class="size-5"></i></span>
            <div class="min-w-0">
                <h2 class="text-base font-bold text-foreground">Aktivitas Terbaru</h2>
                <p class="mt-0.5 text-xs text-secondary">Pengisian nilai akhir terakhir</p>
            </div>
        </div>

        @forelse ($admin['activities'] as $item)
        <div class="flex items-start gap-3 border-t border-border/60 py-2.5 first:border-t-0">
            <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-emerald-400"></span>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-foreground">{{ $item['student'] }}</p>
                <p class="truncate text-xs text-secondary">{{ $item['subject'] }}, oleh {{ $item['by'] }}</p>
            </div>
            <span class="shrink-0 text-[11px] text-secondary">{{ $item['at']?->locale('id')->diffForHumans(null, true, true) }}</span>
        </div>
        @empty
        <p class="py-8 text-center text-sm text-secondary">Belum ada nilai yang diisi.</p>
        @endforelse
    </div>
</section>

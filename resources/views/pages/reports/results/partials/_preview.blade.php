@php
use App\Services\Rapor\LegerService as L;

$full = $data['full'] ?? true;
$subjects = $data['subjects'] ?? [];
$students = $data['students'] ?? [];
$meta = $data['meta'] ?? [];

// Batas nilai yang ditandai merah di pratinjau (hanya tampilan, tidak memengaruhi perhitungan).
$lowScoreLimit = 75;
@endphp

<div id="leger-container" class="w-full min-w-0">
    @if (! $group)
    <div class="bg-white rounded-2xl border border-border px-4 py-16 text-center text-secondary shadow-2xs">
        <div class="flex flex-col items-center gap-3">
            <i data-lucide="mouse-pointer-click" class="size-10 text-border"></i>
            <p class="font-medium text-sm">
                {{ empty($options) ? 'Belum ada rombongan belajar yang dapat Anda akses pada semester ini.' : 'Pilih rombongan belajar untuk menampilkan leger nilai.' }}
            </p>
        </div>
    </div>
    @else

    @if (! $meta['setting'])
    <div class="mb-4 rounded-2xl border border-amber-200 bg-amber-50 p-4 flex items-start gap-3 text-sm text-amber-800">
        <i data-lucide="triangle-alert" class="size-5 shrink-0 mt-0.5"></i>
        <div>
            <p class="font-semibold">Pengaturan rapor semester ini belum dibuat.</p>
            <p class="mt-0.5 text-amber-700">
                Kepala sekolah dan tanggal rapor belum ditetapkan, sehingga leger belum bisa dicetak.
                @can('manage-rapor')
                <a href="{{ route('reports.settings.index') }}" class="font-semibold underline">Buka Konfigurasi Rapor</a>
                @else
                Silakan hubungi admin untuk membuat pengaturan rapor.
                @endcan
            </p>
        </div>
    </div>
    @endif

    @if (! $full)
    <div class="mb-4 rounded-2xl border border-blue-200 bg-blue-50 p-4 flex items-start gap-3 text-sm text-blue-800">
        <i data-lucide="info" class="size-5 shrink-0 mt-0.5"></i>
        <p>Anda hanya melihat nilai mata pelajaran yang Anda ajar pada rombel ini.</p>
    </div>
    @endif

    <div class="bg-white rounded-2xl border border-border p-4 sm:p-5 md:p-6 shadow-2xs overflow-hidden">

        {{-- Header kartu + tombol --}}
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-5">
            <div class="flex items-center gap-3 min-w-0">
                <div class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                    <i data-lucide="file-spreadsheet" class="size-5"></i>
                </div>
                <div class="min-w-0">
                    <h2 class="text-base sm:text-lg font-bold text-foreground leading-snug truncate">Leger Kelas {{ $meta['kelas'] }}</h2>
                    <p class="text-xs sm:text-sm text-secondary mt-0.5">
                        {{ $meta['tahun_ajaran'] }} - Semester {{ $meta['semester'] }} &middot; {{ count($students) }} peserta didik
                    </p>
                </div>
            </div>

            @if ($canPrint)
            <div class="grid grid-cols-2 sm:flex items-center gap-2.5 shrink-0">
                <a href="{{ route('reports.results.pdf', ['classGroup' => $group->id, 'download' => 1]) }}"
                    class="inline-flex items-center justify-center gap-2 h-10 px-4 rounded-full border border-border bg-white text-foreground font-semibold text-xs sm:text-sm hover:border-primary hover:text-primary transition-all whitespace-nowrap">
                    <i data-lucide="download" class="size-4 shrink-0"></i>
                    <span>Unduh PDF</span>
                </a>
                <a href="{{ route('reports.results.pdf', ['classGroup' => $group->id]) }}" target="_blank" rel="noopener"
                    class="inline-flex items-center justify-center gap-2 h-10 px-5 rounded-full bg-primary text-white font-semibold text-xs sm:text-sm hover:bg-primary/90 shadow-sm shadow-primary/25 transition-all whitespace-nowrap">
                    <i data-lucide="printer" class="size-4 shrink-0"></i>
                    <span>Cetak</span>
                </a>
            </div>
            @endif
        </div>

        {{-- Info rombel --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-5">
            <div class="flex items-center gap-3 rounded-xl border border-border/80 bg-slate-50/70 px-3.5 py-2.5">
                <div class="size-8 rounded-lg bg-white border border-border/60 text-secondary flex items-center justify-center shrink-0 shadow-2xs">
                    <i data-lucide="user-check" class="size-4"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-[11px] font-medium uppercase tracking-wider text-secondary">Wali Kelas</p>
                    <p class="text-sm font-semibold text-foreground truncate">{{ $meta['wali_kelas']['nama'] }}</p>
                </div>
            </div>

            <div class="flex items-center gap-3 rounded-xl border border-border/80 bg-slate-50/70 px-3.5 py-2.5">
                <div class="size-8 rounded-lg bg-white border border-border/60 text-secondary flex items-center justify-center shrink-0 shadow-2xs">
                    <i data-lucide="award" class="size-4"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-[11px] font-medium uppercase tracking-wider text-secondary">Kepala Sekolah</p>
                    <p class="text-sm font-semibold truncate {{ ! $meta['setting'] ? 'text-amber-600 italic' : 'text-foreground' }}">
                        {{ $meta['setting'] ? $meta['kepala_sekolah']['nama'] : 'Belum ditetapkan' }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-3 rounded-xl border border-border/80 bg-slate-50/70 px-3.5 py-2.5">
                <div class="size-8 rounded-lg bg-white border border-border/60 text-secondary flex items-center justify-center shrink-0 shadow-2xs">
                    <i data-lucide="calendar" class="size-4"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-[11px] font-medium uppercase tracking-wider text-secondary">Tanggal Rapor</p>
                    <p class="text-sm font-semibold text-foreground truncate">{{ $meta['tanggal_rapor'] }}</p>
                </div>
            </div>
        </div>

        {{-- Tabel leger --}}
        @if (empty($students) || empty($subjects))
        <div class="rounded-xl border border-dashed border-border bg-slate-50/40 px-4 py-14 text-center text-secondary">
            <div class="flex flex-col items-center gap-2.5">
                <div class="size-11 rounded-full bg-slate-100 flex items-center justify-center">
                    <i data-lucide="inbox" class="size-5 text-secondary"></i>
                </div>
                <p class="font-medium text-sm text-foreground">Data Belum Tersedia</p>
                <p class="text-xs max-w-sm">
                    @if (empty($students))
                    Belum ada peserta didik aktif pada rombel ini.
                    @else
                    Belum ada penugasan guru mata pelajaran untuk rombel ini.
                    @if ($full)
                    <a href="{{ route('classes.classes.show', $group->id) }}" class="font-semibold text-primary underline underline-offset-2">Atur penugasan di Rombongan Belajar</a>
                    @endif
                    @endif
                </p>
            </div>
        </div>
        @else
        <div class="relative w-full overflow-x-auto overflow-y-auto max-h-[75vh] rounded-xl border border-border">
            <table class="w-full border-separate border-spacing-0 text-xs tabular-nums">
                <thead class="sticky top-0 z-20 bg-slate-100 text-foreground">
                    <tr>
                        <th rowspan="2" class="sticky left-0 z-30 bg-slate-100 border-b border-r border-border px-2 py-2.5 w-9 text-center font-semibold">NO</th>
                        <th rowspan="2" class="sticky left-9 z-30 bg-slate-100 border-b border-r border-border px-3 py-2.5 min-w-[180px] max-w-[210px] text-left font-semibold shadow-[2px_0_5px_-2px_rgba(0,0,0,0.06)]">
                            PESERTA DIDIK
                        </th>
                        <th rowspan="2" class="border-b border-r border-border px-2 py-2.5 w-9 text-center font-semibold">JK</th>
                        <th rowspan="2" class="border-b border-r border-border px-2 py-2.5 w-10 text-center font-semibold" title="Agama">AGM</th>
                        <th colspan="{{ count($subjects) }}" class="border-b border-r border-border px-2 py-2 text-center font-semibold tracking-wide bg-slate-100">
                            MATA PELAJARAN
                        </th>
                        @if ($full)
                        <th rowspan="2" class="border-b border-r border-border px-2.5 py-2.5 font-semibold bg-primary/5 text-primary" title="Kokurikuler">KK</th>
                        <th rowspan="2" class="border-b border-r border-border px-2.5 py-2.5 font-semibold bg-primary/5 text-primary" title="Jumlah Nilai">JML</th>
                        <th rowspan="2" class="border-b border-r border-border px-2.5 py-2.5 font-semibold bg-primary/5 text-primary" title="Rata-rata">RATA</th>
                        <th rowspan="2" class="border-b border-r border-border px-2.5 py-2.5 font-semibold bg-primary/5 text-primary" title="Peringkat">PRKT</th>
                        <th colspan="3" class="border-b border-border px-2 py-2 text-center font-semibold tracking-wide">KEHADIRAN</th>
                        @endif
                    </tr>
                    <tr>
                        @foreach ($subjects as $s)
                        <th class="border-b border-r border-border px-1.5 py-2 h-24 align-middle bg-slate-50 hover:bg-slate-200/60 transition-colors cursor-help" title="{{ $s['nama'] }}">
                            <span class="font-semibold text-[11px] tracking-tight" style="writing-mode: vertical-rl; transform: rotate(180deg); white-space: nowrap;">
                                {{ $s['kode'] }}
                            </span>
                        </th>
                        @endforeach
                        @if ($full)
                        <th class="border-b border-r border-border px-2 py-1.5 w-8 text-center font-semibold bg-slate-50 text-amber-700" title="Sakit">S</th>
                        <th class="border-b border-r border-border px-2 py-1.5 w-8 text-center font-semibold bg-slate-50 text-blue-700" title="Izin">I</th>
                        <th class="border-b border-border px-2 py-1.5 w-8 text-center font-semibold bg-slate-50 text-rose-700" title="Tanpa Keterangan">A</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="bg-white">
                    @foreach ($students as $row)
                    <tr class="group text-center hover:bg-slate-50 transition-colors">
                        <td class="sticky left-0 z-10 bg-white group-hover:bg-slate-50 border-b border-r border-border/70 px-2 py-2 text-secondary font-medium">
                            {{ $row['no'] }}
                        </td>

                        <td class="sticky left-9 z-10 bg-white group-hover:bg-slate-50 border-b border-r border-border/70 px-3 py-2 text-left min-w-[180px] max-w-[210px] shadow-[2px_0_5px_-2px_rgba(0,0,0,0.06)]">
                            <div class="font-semibold text-foreground leading-snug truncate" title="{{ $row['nama'] }}">
                                {{ $row['nama'] }}
                            </div>
                            <div class="flex items-center gap-1.5 text-[11px] text-secondary mt-0.5 leading-none whitespace-nowrap">
                                <span>NIS: <strong class="font-medium text-foreground/80">{{ $row['nis'] ?: '-' }}</strong></span>
                                <span class="text-border">&bull;</span>
                                <span>NISN: <strong class="font-medium text-foreground/80">{{ $row['nisn'] ?: '-' }}</strong></span>
                            </div>
                        </td>

                        <td class="border-b border-r border-border/70 px-2 py-2">
                            <span class="inline-flex items-center justify-center size-5 rounded text-[10px] font-semibold {{ $row['jenis_kelamin'] === 'L' ? 'bg-sky-50 text-sky-700' : 'bg-pink-50 text-pink-700' }}">
                                {{ $row['jenis_kelamin'] }}
                            </span>
                        </td>

                        <td class="border-b border-r border-border/70 px-2 py-2">
                            @php $agama = $row['agama'] ?? null; @endphp
                            @if (filled($agama))
                            <span class="inline-flex items-center justify-center min-w-5 h-5 px-1 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 cursor-help" title="{{ $agama }}">
                                {{ L::religionInitial($agama) }}
                            </span>
                            @else
                            <span class="text-secondary/60">-</span>
                            @endif
                        </td>

                        @foreach ($subjects as $s)
                        @php
                        $rawNilai = $row['nilai'][$s['id']] ?? null;
                        $isLow = is_numeric($rawNilai) && $rawNilai < $lowScoreLimit;
                            @endphp
                            <td class="border-b border-r border-border/70 px-1.5 py-2 {{ $isLow ? 'bg-rose-50/50 text-rose-600 font-semibold' : 'text-foreground' }}">
                            {{ L::fmt($rawNilai) }}
                            </td>
                            @endforeach

                            @if ($full)
                            <td class="border-b border-r border-border/70 px-2.5 py-2 font-medium bg-primary/[0.02]">
                                {{ $row['kokurikuler'] }}
                            </td>
                            <td class="border-b border-r border-border/70 px-2.5 py-2 font-semibold text-foreground bg-primary/[0.02]">
                                {{ L::fmt($row['jumlah']) }}
                            </td>
                            <td class="border-b border-r border-border/70 px-2.5 py-2 font-semibold text-primary bg-primary/[0.03]">
                                {{ $row['rata_rata'] === null ? '-' : number_format($row['rata_rata'], 1, ',', '.') }}
                            </td>
                            <td class="border-b border-r border-border/70 px-2.5 py-2 bg-primary/[0.02]">
                                @php $rank = $row['peringkat'] ?? null; @endphp
                                @if ($rank === 1)
                                <span class="inline-flex items-center justify-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200">1</span>
                                @elseif ($rank === 2)
                                <span class="inline-flex items-center justify-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-200 text-slate-700 border border-slate-300">2</span>
                                @elseif ($rank === 3)
                                <span class="inline-flex items-center justify-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-orange-100 text-orange-800 border border-orange-200">3</span>
                                @else
                                <span class="font-semibold text-secondary">{{ $rank ?? '-' }}</span>
                                @endif
                            </td>
                            <td class="border-b border-r border-border/70 px-2 py-2 {{ ($row['sakit'] ?? 0) > 0 ? 'text-amber-700 font-medium' : 'text-secondary/60' }}">
                                {{ $row['sakit'] }}
                            </td>
                            <td class="border-b border-r border-border/70 px-2 py-2 {{ ($row['izin'] ?? 0) > 0 ? 'text-blue-700 font-medium' : 'text-secondary/60' }}">
                                {{ $row['izin'] }}
                            </td>
                            <td class="border-b border-border/70 px-2 py-2 {{ ($row['tanpa_keterangan'] ?? 0) > 0 ? 'text-rose-600 font-semibold bg-rose-50/40' : 'text-secondary/60' }}">
                                {{ $row['tanpa_keterangan'] }}
                            </td>
                            @endif
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Keterangan & Legenda Kode Mapel --}}
        <div class="mt-4 rounded-xl border border-border/80 bg-slate-50/60 p-4 text-xs text-secondary space-y-3">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 pb-3 border-b border-border/60">
                <span class="font-semibold text-foreground inline-flex items-center gap-1.5">
                    <i data-lucide="info" class="size-3.5 text-primary"></i>
                    Keterangan Kolom:
                </span>
                <span><strong class="text-emerald-700">AGM</strong> = Agama (I = Islam, KR = Kristen, KT = Katolik, H = Hindu, B = Buddha, KH = Konghucu)</span>
                @if ($full)
                <span><strong class="text-foreground">KK</strong> = Kokurikuler</span>
                <span><strong class="text-foreground">JML</strong> = Jumlah Nilai</span>
                <span><strong class="text-foreground">RATA</strong> = Rata-rata Nilai</span>
                <span><strong class="text-foreground">PRKT</strong> = Peringkat</span>
                <span><strong class="text-amber-700">S</strong> = Sakit</span>
                <span><strong class="text-blue-700">I</strong> = Izin</span>
                <span><strong class="text-rose-700">A</strong> = Tanpa Keterangan</span>
                @endif
            </div>

            <div>
                <p class="font-semibold text-foreground mb-2">Daftar Kode Mata Pelajaran:</p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($subjects as $s)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-white border border-border/80 text-[11px] shadow-2xs">
                        <strong class="text-primary font-semibold">{{ $s['kode'] }}</strong>
                        <span class="text-border">&bull;</span>
                        <span class="text-foreground">{{ $s['nama'] }}</span>
                    </span>
                    @endforeach
                </div>
            </div>
        </div>
        @endif
    </div>
    @endif

    <script>
        if (typeof lucide !== 'undefined') lucide.createIcons();
    </script>
</div>
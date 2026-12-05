@php
$total = count($students);
$url = fn(?string $studentId, string $v) => route('reports.printing.index', [
'class_group_id' => $group?->id,
'student_id' => $studentId,
'view' => $v,
]);
$prev = $index > 0 ? $students[$index - 1]['id'] : null;
$next = $index < $total - 1 ? $students[$index + 1]['id'] : null;
    $studentOptions=collect($students)->map(fn($s) => ['value' => $s['id'], 'label' => $s['nama']])->all();
    @endphp

    <div id="rapor-container" class="w-full min-w-0">
        @if (! $group)
        <div class="rounded-2xl border border-dashed border-border bg-slate-50/60 px-6 py-20 text-center">
            <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-white text-secondary ring-1 ring-border">
                <i data-lucide="file-text" class="size-5"></i>
            </div>
            @if (empty($options))
            <p class="mt-4 text-sm font-semibold text-foreground">Belum ada rombongan belajar yang dapat Anda akses</p>
            <p class="mx-auto mt-1 max-w-md text-xs text-secondary leading-relaxed">
                Rapor hanya dapat dicetak oleh admin atau wali kelas rombel yang bersangkutan pada semester yang sedang dilihat.
            </p>
            @else
            <p class="mt-4 text-sm font-semibold text-foreground">Pilih rombongan belajar</p>
            <p class="mx-auto mt-1 max-w-md text-xs text-secondary leading-relaxed">
                Pratinjau rapor akan tampil setelah Anda memilih rombel dari daftar di kanan atas.
            </p>
            @endif
        </div>

        @elseif ($total === 0)
        <div class="rounded-2xl border border-dashed border-border bg-slate-50/60 px-6 py-16 text-center">
            <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-white text-secondary ring-1 ring-border">
                <i data-lucide="inbox" class="size-5"></i>
            </div>
            <p class="mt-4 text-sm font-semibold text-foreground">Belum ada peserta didik aktif</p>
            <p class="mx-auto mt-1 max-w-md text-xs text-secondary leading-relaxed">Rombel {{ $group->display_name }} belum memiliki anggota pada semester ini.</p>
        </div>

        @else

        @if (! $hasSetting)
        <div class="mb-4 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <i data-lucide="triangle-alert" class="mt-0.5 size-4 shrink-0 text-amber-600"></i>
            <p class="leading-relaxed">
                Pengaturan rapor semester ini belum dibuat, jadi rapor belum bisa ditampilkan.
                @can('manage-rapor')
                <a href="{{ route('reports.settings.index') }}" class="font-semibold underline underline-offset-2">Buat di Konfigurasi Rapor</a>
                @else
                Silakan hubungi admin untuk membuat pengaturan rapor.
                @endcan
            </p>
        </div>
        @endif

        <section class="rounded-2xl border border-border bg-white shadow-2xs">
            {{-- Judul dan navigasi siswa --}}
            <div class="flex flex-col gap-4 border-b border-border p-4 sm:p-5 xl:flex-row xl:items-center xl:justify-between">
                <div class="min-w-0">
                    <h2 class="truncate text-lg font-bold tracking-tight text-foreground">{{ $current['nama'] }}</h2>
                    <p class="mt-0.5 text-sm text-secondary">
                        Kelas {{ $group->display_name }}, NIS {{ $current['nis'] }}, siswa ke-{{ $index + 1 }} dari {{ $total }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    {{-- Pilih halaman --}}
                    <div class="inline-flex rounded-xl border border-border bg-slate-50 p-0.5" role="group" aria-label="Halaman rapor">
                        @foreach (['cover' => 'Biodata', 'content' => 'Nilai'] as $key => $label)
                        <button type="button"
                            hx-get="{{ $url($current['id'], $key) }}"
                            hx-target="#rapor-container" hx-select="#rapor-container" hx-swap="outerHTML" hx-push-url="true"
                            aria-pressed="{{ $view === $key ? 'true' : 'false' }}"
                            class="h-9 rounded-[10px] px-4 text-sm font-semibold transition-colors cursor-pointer {{ $view === $key ? 'bg-white text-primary shadow-2xs ring-1 ring-border' : 'text-secondary hover:text-foreground' }}">
                            {{ $label }}
                        </button>
                        @endforeach
                    </div>

                    {{-- Pilih siswa --}}
                    <form hx-get="{{ route('reports.printing.index') }}"
                        hx-trigger="change"
                        hx-target="#rapor-container" hx-select="#rapor-container" hx-swap="outerHTML" hx-push-url="true"
                        class="w-64">
                        <input type="hidden" name="class_group_id" value="{{ $group->id }}">
                        <input type="hidden" name="view" value="{{ $view }}">
                        <x-ui.select
                            name="student_id"
                            :options="$studentOptions"
                            :value="$current['id']"
                            placeholder="Pilih peserta didik" />
                    </form>

                    {{-- Sebelumnya / berikutnya --}}
                    <div class="flex items-center gap-1.5">
                        <button type="button" title="Peserta didik sebelumnya" aria-label="Peserta didik sebelumnya"
                            @if ($prev) hx-get="{{ $url($prev, $view) }}" hx-target="#rapor-container" hx-select="#rapor-container" hx-swap="outerHTML" hx-push-url="true" @else disabled @endif
                            class="inline-flex size-10 items-center justify-center rounded-xl border border-border bg-white text-secondary transition-colors hover:border-primary hover:text-primary disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:border-border disabled:hover:text-secondary cursor-pointer">
                            <i data-lucide="arrow-big-left" class="size-4"></i>
                        </button>
                        <button type="button" title="Peserta didik berikutnya" aria-label="Peserta didik berikutnya"
                            @if ($next) hx-get="{{ $url($next, $view) }}" hx-target="#rapor-container" hx-select="#rapor-container" hx-swap="outerHTML" hx-push-url="true" @else disabled @endif
                            class="inline-flex size-10 items-center justify-center rounded-xl border border-border bg-white text-secondary transition-colors hover:border-primary hover:text-primary disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:border-border disabled:hover:text-secondary cursor-pointer">
                            <i data-lucide="arrow-big-right" class="size-4"></i>
                        </button>
                    </div>

                    @if ($pdfUrl)
                    <div class="flex items-center gap-1.5">
                        <a href="{{ $pdfUrl }}&download=1"
                            class="inline-flex h-10 items-center justify-center gap-2 rounded-xl border border-border bg-white px-4 text-sm font-semibold text-foreground transition-colors hover:border-primary hover:text-primary">
                            <i data-lucide="download" class="size-4"></i>
                            <span>Unduh PDF</span>
                        </a>
                        <a href="{{ $pdfUrl }}" target="_blank" rel="noopener"
                            class="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-primary px-4 text-sm font-semibold text-white shadow-sm shadow-primary/25 transition-colors hover:bg-primary/90">
                            <i data-lucide="printer" class="size-4"></i>
                            <span>Cetak</span>
                        </a>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Pratinjau PDF --}}
            <div class="bg-slate-100 p-3 sm:p-4 md:rounded-b-2xl">
                @if ($pdfUrl)
                <iframe src="{{ $pdfUrl }}"
                    title="Pratinjau {{ $view === 'content' ? 'rapor' : 'biodata' }} {{ $current['nama'] }}"
                    class="w-full rounded-xl border border-border bg-white"
                    style="height: 78vh; min-height: 520px;"></iframe>
                <p class="mt-2 text-center text-xs text-secondary md:hidden">
                    Pratinjau tidak tampil di perangkat Anda? Gunakan tombol Unduh PDF atau Cetak.
                </p>
                @else
                <div class="flex h-64 items-center justify-center rounded-xl border border-dashed border-border bg-white text-sm text-secondary">
                    Pratinjau akan tampil setelah pengaturan rapor dibuat.
                </div>
                @endif
            </div>
        </section>
        @endif

        <script>
            if (typeof lucide !== 'undefined') lucide.createIcons();
        </script>
    </div>
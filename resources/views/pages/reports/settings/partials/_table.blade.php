<div id="report-settings-container"
    hx-get="{{ $listUrl ?? request()->fullUrl() }}"
    hx-trigger="refreshReportSettingsList from:body"
    hx-select="#report-settings-container"
    hx-swap="outerHTML"
    hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}'>

    {{-- ============ 1. DESKTOP TABLE ============ --}}
    <x-ui.table>
        <thead>
            <tr class="border-b border-border text-left">
                <x-ui.table.th width="w-[30%]" sub="Tahun Ajaran | Semester" class="text-left">Tahun Ajaran</x-ui.table.th>
                <x-ui.table.th width="w-[30%]" sub="Nama Kepala Sekolah" class="text-left">Kepala Sekolah</x-ui.table.th>
                <x-ui.table.th width="w-[30%]" sub="Tanggal Pengesahan" class="text-left">Tanggal Rapor</x-ui.table.th>
                <x-ui.table.th width="w-[10%]" sub="Kelola" class="text-left">Aksi</x-ui.table.th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border border-b border-border text-left">
            @forelse ($settings as $s)
            <tr id="row-report-setting-{{ $s->id }}" class="group transition-colors hover:bg-muted/40">
                {{-- Kolom 1: Tahun Ajaran & Semester --}}
                <x-ui.table.td class="text-left">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="size-10 rounded-xl bg-primary/10 flex items-center justify-center shrink-0">
                            <i data-lucide="calendar-range" class="size-5 text-primary"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <x-ui.table.text :text="$s->semester?->academicYear?->name ?? '-'" class="font-semibold text-foreground text-sm" />
                            <p class="text-xs text-secondary mt-0.5">Semester {{ $s->semester_type_label }}</p>
                        </div>
                    </div>
                </x-ui.table.td>

                {{-- Kolom 2: Kepala Sekolah --}}
                <x-ui.table.td class="text-left">
                    @if ($s->headmaster)
                    <div class="text-sm font-medium text-foreground truncate" title="{{ $s->headmaster->name_with_title }}">
                        {{ $s->headmaster->name_with_title }}
                    </div>
                    @else
                    <span class="text-sm text-secondary">Belum ditetapkan</span>
                    @endif
                </x-ui.table.td>

                {{-- Kolom 3: Tanggal Rapor --}}
                <x-ui.table.td class="text-left">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 px-2.5 py-1 text-xs font-semibold">
                        <i data-lucide="calendar-check" class="size-3.5"></i>{{ $s->report_date?->format('d-m-Y') ?? '-' }}
                    </span>
                </x-ui.table.td>

                {{-- Kolom 4: Aksi --}}
                <x-ui.table.td class="text-left">
                    <div class="inline-flex items-center justify-start gap-1.5">
                        <button type="button"
                            title="Edit Pengaturan"
                            hx-get="{{ route('reports.settings.edit', $s->id) }}"
                            hx-target="#modal-container"
                            hx-select="unset"
                            hx-swap="innerHTML"
                            class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-primary/5 hover:text-primary hover:border-primary/30 transition-colors cursor-pointer">
                            <i data-lucide="square-pen" class="size-4 pointer-events-none"></i>
                        </button>

                        <button type="button"
                            title="Hapus Pengaturan"
                            hx-get="{{ route('reports.settings.confirm-delete', $s->id) }}"
                            hx-target="#modal-container"
                            hx-select="unset"
                            hx-swap="innerHTML"
                            class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-error/10 hover:text-error hover:border-error/30 transition-colors cursor-pointer">
                            <i data-lucide="trash-2" class="size-4 pointer-events-none"></i>
                        </button>
                    </div>
                </x-ui.table.td>
            </tr>
            @empty
            <tr>
                <td colspan="4" class="px-4 py-16 text-center text-secondary">
                    <div class="flex flex-col items-center gap-3">
                        <i data-lucide="inbox" class="size-10 text-border"></i>
                        <p class="font-medium text-sm">Belum ada pengaturan rapor.</p>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </x-ui.table>

    {{-- ============ 2. MOBILE CARDS ============ --}}
    <div class="lg:hidden divide-y divide-border border-y border-border -mx-5 mt-2 mb-4 text-left">
        @forelse ($settings as $s)
        <div id="card-report-setting-{{ $s->id }}" class="px-5 py-4">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="size-10 rounded-xl bg-primary/10 flex items-center justify-center shrink-0">
                        <i data-lucide="calendar-range" class="size-5 text-primary"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="font-semibold text-foreground text-sm truncate">{{ $s->semester?->academicYear?->name ?? '-' }}</div>
                        <div class="text-xs text-secondary mt-0.5">Semester {{ $s->semester_type_label }}</div>
                    </div>
                </div>
                <span class="shrink-0 rounded-full bg-amber-50 text-amber-700 border border-amber-200 px-2.5 py-1 text-xs font-semibold">
                    {{ $s->report_date?->format('d-m-Y') ?? '-' }}
                </span>
            </div>

            <div class="mt-3 border-y border-border divide-y divide-border text-xs">
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <p class="text-secondary flex items-center gap-1.5"><i data-lucide="user-round-check" class="size-3.5 text-secondary/50"></i>Kepala Sekolah</p>
                    <p class="font-medium text-foreground text-right">{{ $s->headmaster?->name_with_title ?? 'Belum ditetapkan' }}</p>
                </div>
            </div>

            <div class="mt-3 flex items-center justify-start gap-1.5">
                <button type="button"
                    title="Edit Pengaturan"
                    hx-get="{{ route('reports.settings.edit', $s->id) }}"
                    hx-target="#modal-container"
                    hx-select="unset"
                    hx-swap="innerHTML"
                    class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-primary/5 hover:text-primary hover:border-primary/30 transition-colors cursor-pointer">
                    <i data-lucide="square-pen" class="size-4 pointer-events-none"></i>
                </button>

                <button type="button"
                    title="Hapus Pengaturan"
                    hx-get="{{ route('reports.settings.confirm-delete', $s->id) }}"
                    hx-target="#modal-container"
                    hx-select="unset"
                    hx-swap="innerHTML"
                    class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-error/10 hover:text-error hover:border-error/30 transition-colors cursor-pointer">
                    <i data-lucide="trash-2" class="size-4 pointer-events-none"></i>
                </button>
            </div>
        </div>
        @empty
        <div class="px-4 py-16 text-center text-secondary">
            <div class="flex flex-col items-center gap-3">
                <i data-lucide="inbox" class="size-10 text-border"></i>
                <p class="font-medium text-sm">Belum ada pengaturan rapor.</p>
            </div>
        </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    <x-ui.pagination :paginator="$settings" hxTarget="#report-settings-container" />

    <script>
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    </script>
</div>
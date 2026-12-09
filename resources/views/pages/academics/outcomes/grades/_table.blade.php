@php
$emptyMessage = ($gradeIsFiltered ?? false)
? 'Tidak ada template capaian nilai yang cocok dengan pencarian atau filter.'
: 'Belum ada template capaian nilai.';

$predicateBadges = [
'A' => 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100 hover:border-emerald-300',
'B' => 'bg-blue-50 text-blue-700 border-blue-200 hover:bg-blue-100 hover:border-blue-300',
'C' => 'bg-amber-50 text-amber-700 border-amber-200 hover:bg-amber-100 hover:border-amber-300',
'D' => 'bg-red-50 text-red-700 border-red-200 hover:bg-red-100 hover:border-red-300',
];

$predicateTitles = [
'A' => 'Sangat Baik',
'B' => 'Baik',
'C' => 'Cukup',
'D' => 'Perlu Bimbingan',
];
@endphp

<div id="grade-outcomes-container"
    hx-get="{{ $listUrl ?? request()->fullUrl() }}"
    hx-trigger="refreshGradeOutcomesList from:body"
    hx-select="#grade-outcomes-container"
    hx-swap="outerHTML"
    hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}'>

    {{-- ============ 1. DESKTOP TABLE (4 KOLOM RINGKAS) ============ --}}
    <x-ui.table>
        <thead>
            <tr class="border-b border-border text-left">
                <x-ui.table.th width="w-[30%]" sub="Nama | Kode" class="text-left">Mata Pelajaran</x-ui.table.th>
                <x-ui.table.th width="w-[30%]" sub="Kelas" class="text-left">Tingkat</x-ui.table.th>
                <x-ui.table.th width="w-[30%]" sub="Arahkan kursor untuk detail" class="text-left">Predikat &amp; Capaian</x-ui.table.th>
                <x-ui.table.th width="w-[10%]" sub="Kelola" class="text-left">Aksi</x-ui.table.th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border border-b border-border text-left">
            @forelse ($gradeOutcomes as $group)
            @php
            $items = $group['items'];
            $subject = $group['subject'];
            $anchorId = $group['anchor_id'];
            @endphp

            <tr class="group transition-colors hover:bg-muted/40">
                {{-- Kolom 1 (42%): Mata Pelajaran --}}
                <x-ui.table.td class="text-left">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                            <i data-lucide="award" class="size-5"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <x-ui.table.text :text="$subject?->name ?? '-'" class="font-semibold text-foreground text-sm" />
                            <div class="text-xs font-semibold text-secondary mt-1 truncate">
                                {{ $subject?->code ?? '-' }}
                            </div>
                        </div>
                    </div>
                </x-ui.table.td>

                {{-- Kolom 2 (18%): Tingkat --}}
                <x-ui.table.td class="text-left whitespace-nowrap">
                    @if ($group['grade_level'])
                    <span class="inline-flex items-center rounded-md bg-sky-50 text-sky-700 border border-sky-200 px-2.5 py-1 text-xs font-semibold">
                        Kelas {{ $group['grade_level'] }}
                    </span>
                    @else
                    <span class="text-xs text-secondary">-</span>
                    @endif
                </x-ui.table.td>

                {{-- Kolom 3 (28%): Predikat Saja + Popover Hover --}}
                <x-ui.table.td class="text-left">
                    <div class="inline-flex flex-wrap items-center gap-2">
                        @foreach ($items as $row)
                        @php
                        $badgeStyle = $predicateBadges[$row->predicate] ?? 'bg-slate-100 text-slate-700 border-slate-200 hover:bg-slate-200';
                        $predTitle = $predicateTitles[$row->predicate] ?? 'Predikat ' . $row->predicate;
                        @endphp
                        <div class="inline-flex"
                            x-data="{
                                        open: false,
                                        posStyle: '',
                                        show() {
                                            const rect = this.$refs.trigger.getBoundingClientRect();
                                            const popoverWidth = 320;
                                            const margin = 12;

                                            let left = rect.left;
                                            if (left + popoverWidth > window.innerWidth - margin) {
                                                left = Math.max(margin, rect.right - popoverWidth);
                                            }

                                            const placeAbove = rect.top > 220;
                                            if (placeAbove) {
                                                const bottom = window.innerHeight - rect.top + 8;
                                                this.posStyle = `position: fixed; left: ${left}px; bottom: ${bottom}px; width: ${popoverWidth}px; z-index: 9999;`;
                                            } else {
                                                const top = rect.bottom + 8;
                                                this.posStyle = `position: fixed; left: ${left}px; top: ${top}px; width: ${popoverWidth}px; z-index: 9999;`;
                                            }

                                            this.open = true;
                                        },
                                        hide() {
                                            this.open = false;
                                        }
                                    }"
                            @mouseenter="show()"
                            @mouseleave="hide()"
                            @scroll.window="hide()">

                            <button type="button"
                                x-ref="trigger"
                                @focus="show()"
                                @blur="hide()"
                                class="inline-flex items-center justify-center size-8 rounded-lg border text-xs font-bold transition-colors cursor-default focus:outline-none {{ $badgeStyle }}">
                                {{ $row->predicate }}
                            </button>

                            {{-- Popover di-teleport ke body agar bebas dari overflow tabel --}}
                            <template x-teleport="body">
                                <div x-show="open"
                                    x-cloak
                                    x-transition:enter="transition ease-out duration-150"
                                    x-transition:enter-start="opacity-0 scale-95"
                                    x-transition:enter-end="opacity-100 scale-100"
                                    x-transition:leave="transition ease-in duration-100"
                                    x-transition:leave-start="opacity-100 scale-100"
                                    x-transition:leave-end="opacity-0 scale-95"
                                    :style="posStyle"
                                    class="pointer-events-none rounded-xl border border-border bg-white p-3.5 shadow-xl shadow-slate-900/15 text-left">

                                    <div class="flex items-center justify-between gap-2 pb-2 mb-2 border-b border-border/70">
                                        <div class="flex items-center gap-1.5">
                                            <span class="inline-flex items-center justify-center size-5 rounded border text-[11px] font-bold {{ $predicateBadges[$row->predicate] ?? 'bg-slate-100 text-slate-700 border-slate-200' }}">
                                                {{ $row->predicate }}
                                            </span>
                                            <span class="text-xs font-bold text-foreground">{{ $predTitle }}</span>
                                        </div>
                                        <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-foreground tabular-nums">
                                            Nilai: {{ $row->min_range }} &ndash; {{ $row->max_range }}
                                        </span>
                                    </div>

                                    <p class="text-xs text-secondary leading-relaxed whitespace-normal break-words">
                                        {{ $row->description }}
                                    </p>
                                </div>
                            </template>
                        </div>
                        @endforeach
                    </div>
                </x-ui.table.td>

                {{-- Kolom 4 (12%): Aksi --}}
                <x-ui.table.td class="text-left">
                    <div class="inline-flex items-center justify-start gap-1.5">
                        <button type="button"
                            title="Edit Template Nilai"
                            hx-get="{{ route('academics.outcomes.grades.edit', $anchorId) }}"
                            hx-target="#modal-container"
                            hx-select="unset"
                            hx-swap="innerHTML"
                            class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-primary/5 hover:text-primary hover:border-primary/30 transition-colors cursor-pointer">
                            <i data-lucide="square-pen" class="size-4 pointer-events-none"></i>
                        </button>

                        <button type="button"
                            title="Hapus Template Nilai"
                            hx-get="{{ route('academics.outcomes.grades.confirm-delete', $anchorId) }}"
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
                        <p class="font-medium text-sm">{{ $emptyMessage }}</p>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </x-ui.table>

    {{-- ============ 2. MOBILE CARDS (RINGKAS + TAP POPOVER) ============ --}}
    <div class="lg:hidden divide-y divide-border border-y border-border -mx-5 mt-2 mb-4 text-left">
        @forelse ($gradeOutcomes as $group)
        @php
        $subject = $group['subject'];
        $anchorId = $group['anchor_id'];
        @endphp
        <div class="px-5 py-4" x-data="{ selectedPredicate: null }">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                        <i data-lucide="award" class="size-5"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="font-semibold text-foreground text-sm truncate">{{ $subject?->name ?? '-' }}</div>
                        <p class="text-xs font-semibold text-secondary mt-1 truncate">{{ $subject?->code ?? '-' }}</p>
                    </div>
                </div>

                @if ($group['grade_level'])
                <span class="shrink-0 rounded-md bg-sky-50 text-sky-700 border border-sky-200 px-2.5 py-1 text-xs font-semibold">
                    Kelas {{ $group['grade_level'] }}
                </span>
                @endif
            </div>

            <div class="mt-3 pt-3 border-t border-border">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[11px] font-medium text-secondary">Predikat (ketuk untuk detail):</span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @foreach ($group['items'] as $row)
                    @php
                    $badgeStyle = $predicateBadges[$row->predicate] ?? 'bg-slate-100 text-slate-700 border-slate-200';
                    @endphp
                    <button type="button"
                        @click="selectedPredicate = (selectedPredicate === '{{ $row->predicate }}' ? null : '{{ $row->predicate }}')"
                        :class="selectedPredicate === '{{ $row->predicate }}' ? 'ring-2 ring-primary/40' : ''"
                        class="inline-flex items-center justify-center size-8 rounded-lg border text-xs font-bold transition-all cursor-pointer {{ $badgeStyle }}">
                        {{ $row->predicate }}
                    </button>
                    @endforeach
                </div>

                @foreach ($group['items'] as $row)
                <div x-show="selectedPredicate === '{{ $row->predicate }}'"
                    x-cloak
                    x-transition
                    class="mt-2.5 rounded-xl border border-border bg-slate-50/70 p-3 text-xs space-y-1">
                    <div class="flex items-center justify-between font-bold text-foreground">
                        <span>Predikat {{ $row->predicate }} &mdash; {{ $predicateTitles[$row->predicate] ?? '' }}</span>
                        <span class="text-secondary tabular-nums">Nilai: {{ $row->min_range }} &ndash; {{ $row->max_range }}</span>
                    </div>
                    <p class="text-secondary leading-relaxed">{{ $row->description }}</p>
                </div>
                @endforeach
            </div>

            <div class="mt-3 flex items-center justify-start gap-1.5">
                <button type="button"
                    title="Edit Template Nilai"
                    hx-get="{{ route('academics.outcomes.grades.edit', $anchorId) }}"
                    hx-target="#modal-container"
                    hx-select="unset"
                    hx-swap="innerHTML"
                    class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-primary/5 hover:text-primary hover:border-primary/30 transition-colors cursor-pointer">
                    <i data-lucide="square-pen" class="size-4 pointer-events-none"></i>
                </button>

                <button type="button"
                    title="Hapus Template Nilai"
                    hx-get="{{ route('academics.outcomes.grades.confirm-delete', $anchorId) }}"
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
                <p class="font-medium text-sm">{{ $emptyMessage }}</p>
            </div>
        </div>
        @endforelse
    </div>

    <x-ui.pagination :paginator="$gradeOutcomes" hxTarget="#grade-outcomes-container" hxPageName="grade_page" />

    <script>
        if (typeof lucide !== 'undefined') lucide.createIcons();
    </script>
</div>
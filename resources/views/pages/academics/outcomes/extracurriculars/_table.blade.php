@php
$predicateBadges = [
'A' => 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100 hover:border-emerald-300',
'B' => 'bg-blue-50 text-blue-700 border-blue-200 hover:bg-blue-100 hover:border-blue-300',
'C' => 'bg-amber-50 text-amber-700 border-amber-200 hover:bg-amber-100 hover:border-amber-300',
];

$predicateTitles = \App\Models\Rapor\ExtracurricularOutcome::PREDICATE_LABELS;
@endphp

<div id="extracurricular-outcomes-container"
    hx-get="{{ $listUrl ?? request()->fullUrl() }}"
    hx-trigger="refreshExtracurricularOutcomesList from:body"
    hx-select="#extracurricular-outcomes-container"
    hx-swap="outerHTML"
    hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}'>

    {{-- ============ 1. DESKTOP TABLE ============ --}}
    <x-ui.table>
        <thead>
            <tr class="border-b border-border text-left">
                <x-ui.table.th width="w-[45%]" sub="Kegiatan | Pembina Semester Ini" class="text-left">Ekstrakurikuler</x-ui.table.th>
                <x-ui.table.th width="w-[45%]" sub="Arahkan kursor untuk detail" class="text-left">Predikat &amp; Capaian</x-ui.table.th>
                <x-ui.table.th width="w-[10%]" sub="Kelola" class="text-left">Aksi</x-ui.table.th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border border-b border-border text-left">
            @forelse ($extracurricularOutcomes as $group)
            @php
            $items = $group['items'];
            $anchorId = $group['anchor_id'];
            $extra = $group['extracurricular'];
            $supervisor = $group['supervisor'];
            $supervisorName = $supervisor?->staff?->name_with_title
            ?: ($supervisor?->staff?->name ?? 'Belum ditetapkan');
            @endphp

            <tr class="group transition-colors hover:bg-muted/40">
                {{-- Kolom 1 (46%): Ekstrakurikuler & Pembina --}}
                <x-ui.table.td class="text-left">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                            <i data-lucide="trophy" class="size-5"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <x-ui.table.text :text="$extra?->name ?? '-'" class="font-semibold text-foreground text-sm" />
                            <div class="text-xs text-secondary mt-0.5 truncate">
                                Pembina: <span class="font-medium {{ $supervisor ? 'text-foreground/85' : 'text-secondary italic' }}">{{ $supervisorName }}</span>
                            </div>
                        </div>
                    </div>
                </x-ui.table.td>

                {{-- Kolom 2 (42%): Predikat A, B, C + Popover Hover --}}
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

                {{-- Kolom 3 (12%): Aksi --}}
                <x-ui.table.td class="text-left">
                    <div class="inline-flex items-center justify-start gap-1.5">
                        <button type="button"
                            title="Edit Capaian & Pembina"
                            hx-get="{{ route('academics.outcomes.extracurriculars.edit', $anchorId) }}"
                            hx-target="#modal-container"
                            hx-select="unset"
                            hx-swap="innerHTML"
                            class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-primary/5 hover:text-primary hover:border-primary/30 transition-colors cursor-pointer">
                            <i data-lucide="square-pen" class="size-4 pointer-events-none"></i>
                        </button>

                        <button type="button"
                            title="Hapus Capaian & Pembina"
                            hx-get="{{ route('academics.outcomes.extracurriculars.confirm-delete', $anchorId) }}"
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
                <td colspan="3" class="px-4 py-16 text-center text-secondary">
                    <div class="flex flex-col items-center gap-3">
                        <i data-lucide="inbox" class="size-10 text-border"></i>
                        <p class="font-medium text-sm">Belum ada capaian &amp; pembina ekstrakurikuler pada semester ini.</p>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </x-ui.table>

    {{-- ============ 2. MOBILE CARDS ============ --}}
    <div class="lg:hidden divide-y divide-border border-y border-border -mx-5 mt-2 mb-4 text-left">
        @forelse ($extracurricularOutcomes as $group)
        @php
        $anchorId = $group['anchor_id'];
        $extra = $group['extracurricular'];
        $supervisor = $group['supervisor'];
        $supervisorName = $supervisor?->staff?->name_with_title
        ?: ($supervisor?->staff?->name ?? 'Belum ditetapkan');
        @endphp
        <div class="px-5 py-4" x-data="{ selectedPredicate: null }">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                        <i data-lucide="trophy" class="size-5"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="font-semibold text-foreground text-sm truncate">{{ $extra?->name ?? '-' }}</div>
                        <p class="text-xs text-secondary mt-0.5 truncate">Pembina: {{ $supervisorName }}</p>
                    </div>
                </div>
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
                    <div class="font-bold text-foreground">
                        Predikat {{ $row->predicate }} &mdash; {{ $predicateTitles[$row->predicate] ?? '' }}
                    </div>
                    <p class="text-secondary leading-relaxed">{{ $row->description }}</p>
                </div>
                @endforeach
            </div>

            <div class="mt-3 flex items-center justify-start gap-1.5">
                <button type="button"
                    title="Edit Capaian & Pembina"
                    hx-get="{{ route('academics.outcomes.extracurriculars.edit', $anchorId) }}"
                    hx-target="#modal-container"
                    hx-select="unset"
                    hx-swap="innerHTML"
                    class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-primary/5 hover:text-primary hover:border-primary/30 transition-colors cursor-pointer">
                    <i data-lucide="square-pen" class="size-4 pointer-events-none"></i>
                </button>

                <button type="button"
                    title="Hapus Capaian & Pembina"
                    hx-get="{{ route('academics.outcomes.extracurriculars.confirm-delete', $anchorId) }}"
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
                <p class="font-medium text-sm">Belum ada capaian &amp; pembina ekstrakurikuler pada semester ini.</p>
            </div>
        </div>
        @endforelse
    </div>

    <x-ui.pagination :paginator="$extracurricularOutcomes" hxTarget="#extracurricular-outcomes-container" hxPageName="extracurricular_page" />

    <script>
        if (typeof lucide !== 'undefined') lucide.createIcons();
    </script>
</div>
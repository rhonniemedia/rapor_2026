<div id="subjects-container"
    hx-get="{{ $listUrl ?? request()->fullUrl() }}"
    hx-trigger="refreshSubjectsList from:body"
    hx-select="#subjects-container"
    hx-swap="outerHTML"
    hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}'>

    {{-- ============ 1. DESKTOP TABLE (4 KOLOM: 30% + 30% + 30% + 10%) ============ --}}
    <x-ui.table>
        <thead>
            <tr class="border-b border-border text-left">
                <x-ui.table.th width="w-[30%]" sub="Nama | Kode" class="text-left">Mata Pelajaran</x-ui.table.th>
                <x-ui.table.th width="w-[30%]" sub="Umum | Agama (Terkait)" class="text-left">Kategori</x-ui.table.th>
                <x-ui.table.th width="w-[30%]" sub="Aktif | Arsip" class="text-left">Status</x-ui.table.th>
                <x-ui.table.th width="w-[10%]" sub="Kelola" class="text-left">Aksi</x-ui.table.th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border border-b border-border text-left">
            @forelse ($subjects as $s)
            <tr id="row-subject-{{ $s->id }}" class="group transition-colors hover:bg-muted/40">
                {{-- Kolom 1 (30%): Mata Pelajaran (Nama | Kode) --}}
                <x-ui.table.td class="text-left">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="size-10 rounded-xl {{ $s->isActive() ? 'bg-primary/10 text-primary' : 'bg-slate-100 text-slate-400' }} flex items-center justify-center shrink-0">
                            <i data-lucide="book-open" class="size-5"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <x-ui.table.text :text="$s->name" class="font-semibold text-foreground text-sm" />
                            <div class="text-xs font-semibold text-secondary mt-1 truncate">
                                {{ $s->code }}
                            </div>
                        </div>
                    </div>
                </x-ui.table.td>

                {{-- Kolom 2 (30%): Kategori (Umum | Agama (Terkait)) --}}
                <x-ui.table.td class="text-left">
                    @if ($s->is_religion_subject)
                    <div class="inline-flex items-center rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 px-2.5 py-1 text-xs font-semibold">
                        Agama
                    </div>
                    @if ($s->religion_label)
                    <div class="text-xs text-secondary mt-1 truncate">
                        Terkait: <span class="font-medium text-foreground">{{ $s->religion_label }}</span>
                    </div>
                    @endif
                    @else
                    <span class="inline-flex items-center rounded-full bg-slate-100 text-slate-700 border border-slate-200 px-2.5 py-1 text-xs font-semibold">
                        Umum
                    </span>
                    @endif
                </x-ui.table.td>

                {{-- Kolom 3 (30%): Status --}}
                <x-ui.table.td class="text-left">
                    @if ($s->isActive())
                    <span class="inline-flex items-center rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-1 text-xs font-semibold">
                        Aktif
                    </span>
                    @else
                    <span class="inline-flex items-center rounded-md bg-slate-100 text-slate-600 border border-slate-200 px-2.5 py-1 text-xs font-semibold">
                        Arsip
                    </span>
                    @endif
                </x-ui.table.td>

                {{-- Kolom 4 (10%): Aksi (Edit & Hapus). hx-select="unset" membatalkan pewarisan
                     hx-select dari #subjects-container agar respons modal tidak tersaring kosong. --}}
                <x-ui.table.td class="text-left">
                    <div class="inline-flex items-center justify-start gap-1.5">
                        <button type="button"
                            title="Edit Mata Pelajaran"
                            hx-get="{{ route('academics.subjects.edit', $s->id) }}"
                            hx-target="#modal-container"
                            hx-select="unset"
                            hx-swap="innerHTML"
                            class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-primary/5 hover:text-primary hover:border-primary/30 transition-colors cursor-pointer">
                            <i data-lucide="square-pen" class="size-4 pointer-events-none"></i>
                        </button>

                        <button type="button"
                            title="Hapus Mata Pelajaran"
                            hx-get="{{ route('academics.subjects.confirm-delete', $s->id) }}"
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
                        <p class="font-medium text-sm">Tidak ada mata pelajaran yang cocok.</p>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </x-ui.table>

    {{-- ============ 2. MOBILE CARDS ============ --}}
    <div class="lg:hidden divide-y divide-border border-y border-border -mx-5 mt-2 mb-4 text-left">
        @forelse ($subjects as $s)
        <div id="card-subject-{{ $s->id }}" class="px-5 py-4">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="size-10 rounded-xl {{ $s->isActive() ? 'bg-primary/10 text-primary' : 'bg-slate-100 text-slate-400' }} flex items-center justify-center shrink-0">
                        <i data-lucide="book-open" class="size-5"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="font-semibold text-foreground text-sm truncate">{{ $s->name }}</div>
                        <p class="text-xs font-semibold text-secondary mt-1 truncate">{{ $s->code }}</p>
                    </div>
                </div>
                @if ($s->isActive())
                <span class="shrink-0 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-1 text-xs font-semibold">Aktif</span>
                @else
                <span class="shrink-0 rounded-md bg-slate-100 text-slate-600 border border-slate-200 px-2.5 py-1 text-xs font-semibold">Arsip</span>
                @endif
            </div>

            <div class="mt-3 border-y border-border text-xs">
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <p class="text-secondary flex items-center gap-1.5"><i data-lucide="tag" class="size-3.5 text-secondary/50"></i>Kategori</p>
                    <p class="font-medium text-foreground text-left">
                        @if ($s->is_religion_subject)
                        Agama (Terkait){{ $s->religion_label ? ' — ' . $s->religion_label : '' }}
                        @else
                        Umum
                        @endif
                    </p>
                </div>
            </div>

            <div class="mt-3 flex items-center justify-start gap-1.5">
                <button type="button"
                    title="Edit Mata Pelajaran"
                    hx-get="{{ route('academics.subjects.edit', $s->id) }}"
                    hx-target="#modal-container"
                    hx-select="unset"
                    hx-swap="innerHTML"
                    class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-primary/5 hover:text-primary hover:border-primary/30 transition-colors cursor-pointer">
                    <i data-lucide="square-pen" class="size-4 pointer-events-none"></i>
                </button>

                <button type="button"
                    title="Hapus Mata Pelajaran"
                    hx-get="{{ route('academics.subjects.confirm-delete', $s->id) }}"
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
                <p class="font-medium text-sm">Tidak ada mata pelajaran yang cocok.</p>
            </div>
        </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    <x-ui.pagination :paginator="$subjects" hxTarget="#subjects-container" />

    <script>
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    </script>
</div>
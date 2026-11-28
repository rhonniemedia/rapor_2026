<div id="cocurricular-outcomes-container"
    hx-get="{{ $listUrl ?? request()->fullUrl() }}"
    hx-trigger="refreshCocurricularOutcomesList from:body"
    hx-select="#cocurricular-outcomes-container"
    hx-swap="outerHTML"
    hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}'>

    <x-ui.table>
        <thead>
            <tr class="border-b border-border">
                <x-ui.table.th width="w-[30%]" sub="Kegiatan / Aspek">Kokurikuler</x-ui.table.th>
                <x-ui.table.th width="w-[60%]" sub="Catatan Capaian">Deskripsi Capaian</x-ui.table.th>
                <x-ui.table.th width="w-[10%]" sub="Kelola">Aksi</x-ui.table.th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border border-b border-border">
            @forelse ($cocurricularOutcomes as $row)
            <tr id="row-cocurricular-outcome-{{ $row->id }}" class="group transition-colors hover:bg-muted/40">
                <x-ui.table.td>
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="size-10 rounded-xl bg-primary/10 flex items-center justify-center shrink-0">
                            <i data-lucide="sparkles" class="size-5 text-primary"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <x-ui.table.text :text="$row->name" class="font-semibold text-foreground text-sm" />
                        </div>
                    </div>
                </x-ui.table.td>

                <x-ui.table.td>
                    <div class="text-sm text-foreground line-clamp-2">{{ $row->description }}</div>
                </x-ui.table.td>

                <x-ui.table.td>
                    @include('pages.academics.outcomes.cocurriculars._actions', ['row' => $row])
                </x-ui.table.td>
            </tr>
            @empty
            <tr>
                <td colspan="3" class="px-4 py-16 text-center text-secondary">
                    <div class="flex flex-col items-center gap-3">
                        <i data-lucide="inbox" class="size-10 text-border"></i>
                        <p class="font-medium text-sm">Belum ada capaian kokurikuler.</p>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </x-ui.table>

    <div class="lg:hidden divide-y divide-border border-y border-border -mx-5 mt-2 mb-4">
        @forelse ($cocurricularOutcomes as $row)
        <div id="card-cocurricular-outcome-{{ $row->id }}" class="px-5 py-4">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="size-10 rounded-xl bg-primary/10 flex items-center justify-center shrink-0">
                        <i data-lucide="sparkles" class="size-5 text-primary"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="font-semibold text-foreground text-sm truncate">{{ $row->name }}</div>
                    </div>
                </div>
            </div>

            <div class="mt-3 border-y border-border py-2.5 text-xs text-foreground">
                {{ $row->description }}
            </div>

            <div class="mt-3 flex items-center justify-end">
                @include('pages.academics.outcomes.cocurriculars._actions', ['row' => $row])
            </div>
        </div>
        @empty
        <div class="px-4 py-16 text-center text-secondary">
            <div class="flex flex-col items-center gap-3">
                <i data-lucide="inbox" class="size-10 text-border"></i>
                <p class="font-medium text-sm">Belum ada capaian kokurikuler.</p>
            </div>
        </div>
        @endforelse
    </div>

    <x-ui.pagination :paginator="$cocurricularOutcomes" hxTarget="#cocurricular-outcomes-container" hxPageName="cocurricular_page" />

    <script>
        if (typeof lucide !== 'undefined') lucide.createIcons();
    </script>
</div>
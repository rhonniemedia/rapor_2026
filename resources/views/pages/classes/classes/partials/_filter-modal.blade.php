<x-ui.modal show="filterModalOpen" maxWidth="md">
    {{-- Header --}}
    <div class="flex items-start sm:items-center justify-between gap-3 px-4 sm:px-6 py-4 border-b border-border bg-slate-50/50 shrink-0">
        <div class="flex items-center gap-3 sm:gap-4 min-w-0">
            <div class="size-10 sm:size-11 rounded-full bg-primary/10 text-primary flex items-center justify-center shrink-0 shadow-sm">
                <i data-lucide="filter" class="size-5"></i>
            </div>
            <div class="min-w-0">
                <h3 class="font-bold text-foreground text-base sm:text-lg leading-tight truncate">Filter Rombongan Belajar</h3>
                <p class="text-xs sm:text-sm text-secondary mt-0.5 truncate">Saring berdasarkan tingkat kelas atau konsentrasi</p>
            </div>
        </div>

        <button type="button" @click="filterModalOpen = false"
            class="size-8 sm:size-9 flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-error/10 hover:text-error hover:border-error/30 transition-colors cursor-pointer shrink-0">
            <i data-lucide="x" class="size-4 pointer-events-none"></i>
        </button>
    </div>

    {{-- Form --}}
    <form id="class-groups-filter-form"
        hx-get="{{ route('classes.classes.index') }}"
        hx-target="#class-groups-container"
        hx-select="#class-groups-container"
        hx-swap="outerHTML"
        hx-include="[name=search]"
        hx-push-url="true"
        @submit="filterModalOpen = false"
        class="flex flex-col flex-1 min-h-0">

        <div class="block p-4 sm:p-6 overflow-y-auto max-h-[calc(100vh-10rem)] sm:max-h-[70vh] space-y-4">
            <div>
                <label class="block text-sm font-medium text-foreground mb-1.5">Tingkat Kelas</label>
                <x-ui.select
                    name="grade_level"
                    :options="$gradeLevelOptions ?? []"
                    :value="(string) ($filterGradeLevel ?? '')"
                    placeholder="Semua Tingkat" />
            </div>

            <div>
                <label class="block text-sm font-medium text-foreground mb-1.5">Konsentrasi Keahlian</label>
                <x-ui.select
                    name="concentration_id"
                    :options="$concentrationOptions ?? []"
                    :value="(string) ($filterConcentration ?? '')"
                    placeholder="Semua Konsentrasi Keahlian" />
            </div>
        </div>

        {{-- Footer --}}
        <div class="px-4 sm:px-6 py-4 border-t border-border bg-slate-50/50 flex flex-col-reverse sm:flex-row items-center justify-between gap-2.5 sm:gap-2 shrink-0">
            <a href="{{ route('classes.classes.index') }}"
                class="w-full sm:w-auto flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl border border-border bg-white text-secondary text-sm font-semibold hover:bg-muted transition-all">
                <i data-lucide="rotate-ccw" class="size-4"></i>
                <span>Reset</span>
            </a>

            <button type="submit"
                class="w-full sm:w-auto flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl bg-primary text-white text-sm font-semibold hover:bg-primary/90 shadow-sm shadow-primary/30 transition-all cursor-pointer">
                <i data-lucide="check" class="size-4"></i>
                <span>Terapkan Filter</span>
            </button>
        </div>
    </form>
</x-ui.modal>
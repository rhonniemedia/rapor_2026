@php
$authUser = auth()->user();
$authStaff = $authUser?->staff;
$authName = $authStaff?->name_with_title ?? $authStaff?->name ?? $authUser?->username ?? 'Pengguna';
$authInitials = collect(preg_split('/\s+/', trim($authStaff?->name ?? $authUser?->username ?? 'Pengguna')))
->filter()->take(2)
->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
$authPhoto = $authStaff?->photo ? asset('storage/' . $authStaff->photo) : null;
// Label semester ringkas untuk mobile, contoh: "2026/2027:01" (01 = Ganjil, 02 = Genap). Bila polanya tidak dikenali, pakai label aslinya.
$periodLabel = $currentAcademicPeriod?->label;
$periodShort = $periodLabel;
if ($periodLabel && preg_match('/\d{4}\/\d{4}/', $periodLabel, $yearMatch)) {
$semesterCode = stripos($periodLabel, 'ganjil') !== false ? '01' : (stripos($periodLabel, 'genap') !== false ? '02' : null);
$periodShort = $semesterCode ? $yearMatch[0] . ':' . $semesterCode : $periodLabel;
}
$authRoleLabel = ['superadmin' => 'Super Admin', 'admin' => 'Admin', 'user' => 'Guru'][$raporRole ?? ''] ?? '-';
@endphp
<header class="sticky top-0 z-30 flex h-16 shrink-0 items-center justify-between gap-3 border-b border-border bg-white px-4 sm:h-[90px] sm:gap-4 sm:px-6 md:px-8">

    <div class="flex min-w-0 items-center gap-3">
        <button @click="sidebarOpen = true"
            class="flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-xl ring-1 ring-border transition-all hover:ring-primary sm:size-11 lg:hidden">
            <i data-lucide="menu" class="size-5 text-secondary"></i>
        </button>
        <div class="min-w-0">
            <h2 class="truncate text-lg font-bold leading-tight text-foreground md:text-2xl">@yield('page_title', 'Beranda')</h2>
            @hasSection('page_subtitle')
            <p class="hidden truncate text-xs leading-tight text-secondary md:block">@yield('page_subtitle')</p>
            @endif
        </div>
    </div>

    <div class="flex shrink-0 items-center gap-2 sm:gap-3">

        {{-- Semester being viewed (a per-session preference; the active semester of the master data is not changed) --}}
        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
            <button type="button" @click="open = !open" aria-label="Pilih semester"
                class="flex h-10 cursor-pointer items-center gap-2 rounded-xl px-3 text-xs font-semibold ring-1 sm:h-auto sm:px-4 sm:py-3 sm:text-sm ring-border transition-all hover:ring-primary">
                <i data-lucide="calendar-days" class="size-4 text-secondary"></i>
                <span class="whitespace-nowrap sm:hidden">{{ $periodShort ?? 'Belum ada semester' }}</span>
                <span class="hidden whitespace-nowrap sm:inline">{{ $periodLabel ?? 'Belum ada semester' }}</span>
                @if ($isAcademicPeriodOverridden ?? false)
                <span class="size-2 rounded-full bg-warning" title="Sedang melihat semester lain dari semester aktif"></span>
                @endif
                <i data-lucide="chevron-down" class="size-4 text-secondary"></i>
            </button>

            <div x-show="open" x-cloak x-transition
                class="absolute right-0 mt-2 max-h-[70vh] w-72 max-w-[calc(100vw-2rem)] overflow-y-auto rounded-2xl border border-border bg-white p-2 shadow-xl">
                @if ($isAcademicPeriodOverridden ?? false)
                <div class="mb-2 rounded-xl bg-warning-light px-3 py-2 text-xs text-warning-dark">
                    Anda sedang melihat semester lain, bukan semester aktif.
                </div>
                @endif

                @forelse ($academicPeriodOptions ?? [] as $option)
                <form method="POST" action="{{ route('academic-period.update') }}"
                    @submit="const r = $el.querySelector('[name=redirect_to]'); if (r && window.location.hash) r.value = r.value.split('#')[0] + window.location.hash;"
                    class="m-0 p-0">
                    @csrf
                    <input type="hidden" name="semester_id" value="{{ $option->id }}">
                    <input type="hidden" name="redirect_to" value="{{ url()->full() }}">
                    <button type="submit"
                        class="flex w-full cursor-pointer items-center justify-between rounded-xl px-3 py-2 text-left text-sm {{ ($currentAcademicPeriod?->id === $option->id) ? 'bg-primary/10 font-bold text-primary' : 'text-secondary hover:bg-muted hover:text-primary' }}">
                        <span>{{ $option->label }}</span>
                        @if ($option->status === 'active')
                        <span class="rounded-full bg-success-light px-2 py-0.5 text-[10px] font-semibold text-success-dark">Aktif</span>
                        @endif
                    </button>
                </form>
                @empty
                <p class="px-2 py-2 text-sm text-secondary">Belum ada data semester.</p>
                @endforelse

                @if ($isAcademicPeriodOverridden ?? false)
                <form method="POST" action="{{ route('academic-period.reset') }}"
                    @submit="const r = $el.querySelector('[name=redirect_to]'); if (r && window.location.hash) r.value = r.value.split('#')[0] + window.location.hash;"
                    class="m-0 mt-2 border-t border-border p-0 pt-2">
                    @csrf
                    <input type="hidden" name="redirect_to" value="{{ url()->full() }}">
                    <button type="submit" class="w-full cursor-pointer rounded-xl px-3 py-2 text-left text-sm font-semibold text-primary hover:bg-primary/10">
                        Kembali ke semester aktif
                    </button>
                </form>
                @endif
            </div>
        </div>

        {{-- Avatar profil + dropdown (di mobile, profil & keluar tersedia di sidebar) --}}
        <div class="relative hidden items-center gap-3 border-l border-border pl-3 md:flex"
            x-data="{ openProfile: false }"
            @click.outside="openProfile = false">

            <button type="button" @click="openProfile = !openProfile" aria-label="Menu profil"
                :aria-expanded="openProfile"
                class="flex size-11 shrink-0 cursor-pointer items-center justify-center overflow-hidden rounded-full bg-primary ring-2 ring-border transition-all hover:ring-primary">
                @if ($authPhoto)
                <img src="{{ $authPhoto }}" alt="{{ $authName }}" class="size-full object-cover">
                @else
                <span class="text-sm font-black text-white">{{ $authInitials }}</span>
                @endif
            </button>

            <div x-show="openProfile" x-cloak
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-75"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="absolute right-0 top-full z-[100] mt-2 w-60 rounded-2xl border border-border bg-white shadow-2xl"
                style="display: none">
                <div class="p-2">

                    {{-- Info pengguna --}}
                    <div class="mb-1 flex items-center gap-3 px-2 py-2">
                        <div class="flex size-9 shrink-0 items-center justify-center overflow-hidden rounded-full bg-primary">
                            @if ($authPhoto)
                            <img src="{{ $authPhoto }}" alt="{{ $authName }}" class="size-full object-cover">
                            @else
                            <span class="text-xs font-black text-white">{{ $authInitials }}</span>
                            @endif
                        </div>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-foreground" title="{{ $authName }}">{{ $authName }}</p>
                            <p class="text-xs text-secondary">{{ $authRoleLabel }}</p>
                        </div>
                    </div>

                    <hr class="my-1 border-border" />

                    <a href="{{ route('users.profile.index') }}"
                        class="flex items-center gap-2 rounded-md px-2 py-2 text-sm text-secondary transition-colors hover:bg-muted hover:text-primary">
                        <i data-lucide="user-round-pen" class="size-4"></i> Profil Saya
                    </a>

                    <hr class="my-1 border-border" />

                    <form action="{{ route('logout') }}" method="POST" class="m-0 p-0">
                        @csrf
                        <button type="submit"
                            class="flex w-full cursor-pointer items-center gap-2 rounded-md px-2 py-2 text-sm text-error transition-colors hover:bg-error/10">
                            <i data-lucide="log-out" class="size-4"></i>
                            <span>Keluar</span>
                        </button>
                    </form>

                </div>
            </div>
        </div>
    </div>
</header>
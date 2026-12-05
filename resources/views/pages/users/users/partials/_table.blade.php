<div id="users-container"
    hx-get="{{ $listUrl ?? request()->fullUrl() }}"
    hx-trigger="refreshUsersList from:body"
    hx-select="#users-container"
    hx-swap="outerHTML"
    hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}'>

    {{-- ============ 1. DESKTOP TABLE ============ --}}
    <x-ui.table>
        <thead>
            <tr class="border-b border-border text-left">
                <x-ui.table.th width="w-[28%]" sub="Nama | Username" class="text-left">Pengguna</x-ui.table.th>
                <x-ui.table.th width="w-[26%]" sub="Telepon | Email" class="text-left">Kontak</x-ui.table.th>
                <x-ui.table.th width="w-[26%]" sub="Status | Role" class="text-left">Status</x-ui.table.th>
                <x-ui.table.th width="w-[20%]" sub="Edit | Role | Sandi | Cabut" class="text-left">Aksi</x-ui.table.th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border border-b border-border text-left">
            @forelse ($users as $user)
            @php
            $staff = $user->staff;
            $displayName = $staff->name ?? $user->username;
            $email = $staff?->vault?->email;
            $phone = $staff?->vault?->phone_number;
            $userRoles = $user->roles ?? collect();
            $isSelf = (string) $user->id === (string) $currentUserId;
            $canManage = $isSuperadmin || ! $userRoles->contains(fn ($r) => strtolower($r->name) === 'superadmin');
            @endphp
            <tr id="row-user-{{ $user->id }}" class="group transition-colors hover:bg-muted/40">

                {{-- Kolom 1: Pengguna --}}
                <x-ui.table.td class="text-left">
                    <div class="flex items-center gap-3 min-w-0">
                        <x-ui.avatar :name="$displayName" :gender="$staff?->gender" :index="$loop->index" />
                        <div class="min-w-0 flex-1">
                            <x-ui.table.text :text="$displayName" class="font-semibold text-foreground text-sm" />
                            <div class="text-xs text-secondary mt-0.5 truncate">{{ $user->username }}</div>
                        </div>
                    </div>
                </x-ui.table.td>

                {{-- Kolom 2: Kontak --}}
                <x-ui.table.td class="text-left">
                    <div class="text-sm text-foreground font-medium truncate mb-1">{{ $phone ?: '-' }}</div>
                    <div class="flex items-center gap-1.5 text-xs text-secondary truncate" title="{{ $email }}">
                        <i data-lucide="mail" class="size-3.5 shrink-0"></i>
                        <span class="truncate">{{ $email ?: '-' }}</span>
                    </div>
                </x-ui.table.td>

                {{-- Kolom 3: Status & Role --}}
                <x-ui.table.td class="text-left">
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($user->status === 'active')
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-1 text-xs font-semibold">
                            <span class="size-1.5 rounded-full bg-emerald-500"></span>Aktif
                        </span>
                        @else
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200 px-2.5 py-1 text-xs font-semibold">
                            <span class="size-1.5 rounded-full bg-slate-400"></span>Nonaktif
                        </span>
                        @endif

                        @forelse ($userRoles as $role)
                        <span class="inline-flex items-center rounded-full bg-primary/10 text-primary border border-primary/20 px-2.5 py-1 text-xs font-semibold capitalize">{{ $role->name }}</span>
                        @empty
                        <span class="text-xs text-secondary">Belum ada role</span>
                        @endforelse
                    </div>
                </x-ui.table.td>

                {{-- Kolom 4: Aksi --}}
                <x-ui.table.td class="text-left">
                    @if ($canManage)
                    <div class="inline-flex items-center justify-start gap-1.5">
                        <button type="button" title="Ubah Username"
                            hx-get="{{ route('users.users.edit', $user->id) }}"
                            hx-target="#modal-container"
                            hx-select="unset"
                            hx-swap="innerHTML"
                            class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-primary/5 hover:text-primary hover:border-primary/30 transition-colors cursor-pointer">
                            <i data-lucide="square-pen" class="size-4 pointer-events-none"></i>
                        </button>

                        <button type="button" title="Ubah Hak Akses"
                            hx-get="{{ route('users.users.edit-role', $user->id) }}"
                            hx-target="#modal-container"
                            hx-select="unset"
                            hx-swap="innerHTML"
                            class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-primary/5 hover:text-primary hover:border-primary/30 transition-colors cursor-pointer">
                            <i data-lucide="shield-check" class="size-4 pointer-events-none"></i>
                        </button>

                        <button type="button" title="Reset Kata Sandi"
                            hx-get="{{ route('users.users.edit-password', $user->id) }}"
                            hx-target="#modal-container"
                            hx-select="unset"
                            hx-swap="innerHTML"
                            class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-primary/5 hover:text-primary hover:border-primary/30 transition-colors cursor-pointer">
                            <i data-lucide="key-round" class="size-4 pointer-events-none"></i>
                        </button>

                        @unless ($isSelf)
                        <button type="button" title="Cabut Akses Rapor"
                            hx-get="{{ route('users.users.confirm-revoke', $user->id) }}"
                            hx-target="#modal-container"
                            hx-select="unset"
                            hx-swap="innerHTML"
                            class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-error/10 hover:text-error hover:border-error/30 transition-colors cursor-pointer">
                            <i data-lucide="user-minus" class="size-4 pointer-events-none"></i>
                        </button>
                        @endunless
                    </div>
                    @else
                    <span title="Hanya superadmin yang dapat mengelola akun ini" class="inline-flex items-center gap-1.5 text-xs text-secondary">
                        <i data-lucide="lock" class="size-3.5"></i> Dikunci
                    </span>
                    @endif
                </x-ui.table.td>
            </tr>
            @empty
            <tr>
                <td colspan="4" class="px-4 py-16 text-center text-secondary">
                    <div class="flex flex-col items-center gap-3">
                        <i data-lucide="inbox" class="size-10 text-border"></i>
                        <p class="font-medium text-sm">Belum ada pengguna yang terdaftar.</p>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </x-ui.table>

    {{-- ============ 2. MOBILE CARDS ============ --}}
    <div class="lg:hidden divide-y divide-border border-y border-border -mx-5 mt-2 mb-4 text-left">
        @forelse ($users as $user)
        @php
        $staff = $user->staff;
        $displayName = $staff->name ?? $user->username;
        $email = $staff?->vault?->email;
        $phone = $staff?->vault?->phone_number;
        $userRoles = $user->roles ?? collect();
        $isSelf = (string) $user->id === (string) $currentUserId;
        $canManage = $isSuperadmin || ! $userRoles->contains(fn ($r) => strtolower($r->name) === 'superadmin');
        @endphp
        <div id="card-user-{{ $user->id }}" class="px-5 py-4">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <x-ui.avatar :name="$displayName" :gender="$staff?->gender" :index="$loop->index" />
                    <div class="min-w-0">
                        <div class="font-semibold text-foreground text-sm truncate">{{ $displayName }}</div>
                        <div class="text-xs text-secondary mt-0.5 truncate">{{ $user->username }}</div>
                    </div>
                </div>
                @if ($user->status === 'active')
                <span class="shrink-0 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-1 text-xs font-semibold">Aktif</span>
                @else
                <span class="shrink-0 rounded-full bg-slate-100 text-slate-600 border border-slate-200 px-2.5 py-1 text-xs font-semibold">Nonaktif</span>
                @endif
            </div>

            <div class="mt-3 border-y border-border divide-y divide-border text-xs">
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <p class="text-secondary flex items-center gap-1.5 shrink-0"><i data-lucide="shield" class="size-3.5 text-secondary/50"></i>Role</p>
                    <div class="flex flex-wrap items-center justify-end gap-1">
                        @forelse ($userRoles as $role)
                        <span class="rounded-full bg-primary/10 text-primary border border-primary/20 px-2 py-0.5 text-[11px] font-semibold capitalize">{{ $role->name }}</span>
                        @empty
                        <span class="text-secondary">Belum ada role</span>
                        @endforelse
                    </div>
                </div>
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <p class="text-secondary flex items-center gap-1.5 shrink-0"><i data-lucide="phone" class="size-3.5 text-secondary/50"></i>Telepon</p>
                    <p class="font-medium text-foreground text-right truncate">{{ $phone ?: '-' }}</p>
                </div>
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <p class="text-secondary flex items-center gap-1.5 shrink-0"><i data-lucide="mail" class="size-3.5 text-secondary/50"></i>Email</p>
                    <p class="font-medium text-foreground text-right truncate">{{ $email ?: '-' }}</p>
                </div>
            </div>

            <div class="mt-3 flex items-center justify-start gap-1.5">
                @if ($canManage)
                <button type="button" title="Ubah Username"
                    hx-get="{{ route('users.users.edit', $user->id) }}"
                    hx-target="#modal-container"
                    hx-select="unset"
                    hx-swap="innerHTML"
                    class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-primary/5 hover:text-primary hover:border-primary/30 transition-colors cursor-pointer">
                    <i data-lucide="square-pen" class="size-4 pointer-events-none"></i>
                </button>
                <button type="button" title="Ubah Hak Akses"
                    hx-get="{{ route('users.users.edit-role', $user->id) }}"
                    hx-target="#modal-container"
                    hx-select="unset"
                    hx-swap="innerHTML"
                    class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-primary/5 hover:text-primary hover:border-primary/30 transition-colors cursor-pointer">
                    <i data-lucide="shield-check" class="size-4 pointer-events-none"></i>
                </button>
                <button type="button" title="Reset Kata Sandi"
                    hx-get="{{ route('users.users.edit-password', $user->id) }}"
                    hx-target="#modal-container"
                    hx-select="unset"
                    hx-swap="innerHTML"
                    class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-primary/5 hover:text-primary hover:border-primary/30 transition-colors cursor-pointer">
                    <i data-lucide="key-round" class="size-4 pointer-events-none"></i>
                </button>
                @unless ($isSelf)
                <button type="button" title="Cabut Akses Rapor"
                    hx-get="{{ route('users.users.confirm-revoke', $user->id) }}"
                    hx-target="#modal-container"
                    hx-select="unset"
                    hx-swap="innerHTML"
                    class="size-8 inline-flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-error/10 hover:text-error hover:border-error/30 transition-colors cursor-pointer">
                    <i data-lucide="user-minus" class="size-4 pointer-events-none"></i>
                </button>
                @endunless
                @else
                <span class="inline-flex items-center gap-1.5 text-xs text-secondary">
                    <i data-lucide="lock" class="size-3.5"></i> Hanya superadmin yang dapat mengelola akun ini
                </span>
                @endif
            </div>
        </div>
        @empty
        <div class="px-4 py-16 text-center text-secondary">
            <div class="flex flex-col items-center gap-3">
                <i data-lucide="inbox" class="size-10 text-border"></i>
                <p class="font-medium text-sm">Belum ada pengguna yang terdaftar.</p>
            </div>
        </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    <x-ui.pagination :paginator="$users" hxTarget="#users-container" />

    <script>
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    </script>
</div>

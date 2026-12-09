{{--
    Dropdown "Aksi" satu baris pengguna.
    Variabel: $user, $isSelf, $isBlocked
    Menu memakai posisi fixed agar tidak terpotong oleh container tabel (overflow),
    dan menutup lewat event 'close-action-menus' (dikirim index.blade.php sebelum swap HTMX).
--}}
<div x-data="{
        open: false,
        top: 0,
        left: 0,
        toggle() {
            if (this.open) { this.open = false; return; }
            window.dispatchEvent(new CustomEvent('close-action-menus'));
            const r = this.$refs.btn.getBoundingClientRect();
            this.left = Math.max(8, Math.min(r.right - 224, window.innerWidth - 232));
            this.top = r.bottom + 6;
            this.open = true;
            this.$nextTick(() => {
                const h = this.$refs.menu.offsetHeight;
                if (r.bottom + 6 + h > window.innerHeight - 8) {
                    this.top = Math.max(8, r.top - h - 6);
                }
            });
        }
    }"
    @close-action-menus.window="open = false"
    @keydown.escape.window="open = false"
    @scroll.window.passive="open = false"
    @resize.window="open = false"
    class="inline-block text-left">

    {{-- Tombol pemicu --}}
    <button type="button" x-ref="btn" @click="toggle()"
        aria-haspopup="true" :aria-expanded="open"
        class="relative inline-flex items-center justify-center gap-2 h-9 px-3.5 rounded-lg border border-border bg-white text-secondary text-sm font-semibold hover:bg-muted hover:border-gray-300 transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
        :class="open ? 'bg-muted border-gray-300' : ''">
        <span>Aksi</span>
        <span class="transition-transform duration-200" :class="open ? 'rotate-180' : ''">
            <i data-lucide="chevron-down" class="size-4 pointer-events-none"></i>
        </span>

        @if ($isBlocked)
        <span title="Akun sedang diblokir" class="absolute -top-1 -right-1 size-2.5 rounded-full bg-amber-500 border-2 border-white"></span>
        @endif
    </button>

    {{-- Menu --}}
    <div x-ref="menu" x-show="open" x-cloak
        @click.outside="open = false"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        :style="`top:${top}px; left:${left}px`"
        class="fixed z-50 w-56 origin-top-right rounded-xl border border-border bg-white p-2 shadow-lg text-left">

        {{-- Grup 1: Edit akun --}}
        <p class="px-4 pt-1.5 pb-1 text-[10px] font-bold uppercase tracking-[0.16em] text-secondary/70">Edit Akun</p>

        <button type="button" @click="open = false"
            hx-get="{{ route('users.users.edit', $user->id) }}"
            hx-target="#modal-container"
            hx-select="unset"
            hx-swap="innerHTML"
            class="group flex w-full items-center gap-3 px-4 py-2.5 text-sm text-foreground hover:bg-primary/5 hover:text-primary rounded-lg transition-colors cursor-pointer text-left">
            <i data-lucide="square-pen" class="size-4 text-secondary group-hover:text-primary shrink-0 pointer-events-none"></i>
            <span>Ubah Username</span>
        </button>

        <button type="button" @click="open = false"
            hx-get="{{ route('users.users.edit-role', $user->id) }}"
            hx-target="#modal-container"
            hx-select="unset"
            hx-swap="innerHTML"
            class="group flex w-full items-center gap-3 px-4 py-2.5 text-sm text-foreground hover:bg-primary/5 hover:text-primary rounded-lg transition-colors cursor-pointer text-left">
            <i data-lucide="shield-check" class="size-4 text-secondary group-hover:text-primary shrink-0 pointer-events-none"></i>
            <span>Ubah Hak Akses</span>
        </button>

        <button type="button" @click="open = false"
            hx-get="{{ route('users.users.edit-password', $user->id) }}"
            hx-target="#modal-container"
            hx-select="unset"
            hx-swap="innerHTML"
            class="group flex w-full items-center gap-3 px-4 py-2.5 text-sm text-foreground hover:bg-primary/5 hover:text-primary rounded-lg transition-colors cursor-pointer text-left">
            <i data-lucide="key-round" class="size-4 text-secondary group-hover:text-primary shrink-0 pointer-events-none"></i>
            <span>Reset Kata Sandi</span>
        </button>

        {{-- Grup 2: Keamanan & hapus (hanya tampil bila ada isinya) --}}
        @if ($isBlocked || ! $isSelf)
        <div class="my-1.5 border-t border-border"></div>
        <p class="px-4 pt-1.5 pb-1 text-[10px] font-bold uppercase tracking-[0.16em] text-secondary/70">
            {{ $isBlocked ? 'Keamanan & Akses' : 'Akses' }}
        </p>

        @if ($isBlocked)
        <button type="button" @click="open = false"
            hx-get="{{ route('users.users.confirm-unblock', $user->id) }}"
            hx-target="#modal-container"
            hx-select="unset"
            hx-swap="innerHTML"
            class="flex w-full items-center gap-3 px-4 py-2.5 text-sm font-medium text-amber-700 hover:bg-amber-50 rounded-lg transition-colors cursor-pointer text-left">
            <i data-lucide="lock-open" class="size-4 shrink-0 pointer-events-none"></i>
            <span>Buka Blokir Login</span>
        </button>
        @endif

        @unless ($isSelf)
        <button type="button" @click="open = false"
            hx-get="{{ route('users.users.confirm-revoke', $user->id) }}"
            hx-target="#modal-container"
            hx-select="unset"
            hx-swap="innerHTML"
            class="flex w-full items-center gap-3 px-4 py-2.5 text-sm font-medium text-error hover:bg-error/10 rounded-lg transition-colors cursor-pointer text-left">
            <i data-lucide="user-minus" class="size-4 shrink-0 pointer-events-none"></i>
            <span>Cabut Akses Rapor</span>
        </button>
        @endunless
        @endif
    </div>
</div>
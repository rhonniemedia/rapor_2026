@php
$school = \App\Models\CoreSchool::current();
$user = auth()->user();
$roleLabel = ['superadmin' => 'Super Admin', 'admin' => 'Admin', 'user' => 'Guru'][$raporRole ?? ''] ?? '';
$displayName = $user->staff?->name_with_title ?? $user->username;
$initial = mb_strtoupper(mb_substr(trim($displayName), 0, 1));

// Hak tampilan menu (pengaman sebenarnya tetap di route middleware dan policy).
$isAdmin = in_array($raporRole ?? '', ['superadmin', 'admin'], true);

// Wali kelas = punya kelas perwalian pada semester yang sedang dipilih.
$periodId = $currentAcademicPeriod->id ?? null;
$isHomeroom = $periodId
&& app(\App\Services\Rapor\RaporAccess::class)->homeroomClassGroups($user, (string) $periodId)->isNotEmpty();

// Guru = punya penugasan mengajar (rombel x mapel) pada semester yang sedang dipilih (wali kelas juga bisa).
$isTeacher = $periodId
&& app(\App\Services\Rapor\RaporAccess::class)->teachingAssignments($user, (string) $periodId)->isNotEmpty();
$canFillReport = $isAdmin || $isHomeroom; // guru mapel akan punya halaman sendiri

/*
| Definisi menu. Tambah / ubah menu cukup di sini.
| 'match' = pola route untuk membuka grup otomatis
| 'open' = paksa terbuka saat pertama dimuat
| 'can' = (opsional) tampilkan item hanya jika true
| Grup yang semua itemnya disembunyikan ('can' false) otomatis tidak tampil.
*/
$menus = [
[
'label' => 'Dashboard', 'icon' => 'layout-dashboard', 'match' => ['home'],
'items' => [
['label' => 'Beranda', 'icon' => 'house', 'href' => route('home'), 'match' => 'home'],
],
],
[
'label' => 'Master Akademik', 'icon' => 'graduation-cap',
'match' => ['rapor.curricula.*', 'academics.subjects.*', 'academics.outcomes.*', 'academics.extracurriculars.*'],
'items' => [
['label' => 'Relasi Akademik', 'icon' => 'git-branch', 'href' => route('rapor.curricula.index'), 'match' => 'rapor.curricula.*', 'can' => $isAdmin],
['label' => 'Mata Pelajaran', 'icon' => 'book-open', 'href' => route('academics.subjects.index'), 'match' => 'academics.subjects.*', 'can' => $isAdmin],
['label' => 'Ekstrakurikuler', 'icon' => 'trophy', 'href' => route('academics.extracurriculars.index'), 'match' => 'academics.extracurriculars.*', 'can' => $isAdmin],
['label' => 'Capaian', 'icon' => 'target', 'href' => route('academics.outcomes.index'), 'match' => 'academics.outcomes.*', 'can' => $isAdmin],
],
],
[
// Khusus admin: kelola rombel dan penugasan guru.
'label' => 'Rombongan Belajar', 'icon' => 'users-round', 'match' => ['classes.*'],
'items' => [
['label' => 'Daftar Pendidik', 'icon' => 'user-round-check', 'href' => route('classes.teachers.index'), 'match' => 'classes.teachers.*', 'can' => $isAdmin],
['label' => 'Daftar Rombel', 'icon' => 'users', 'href' => route('classes.classes.index'), 'match' => 'classes.classes.*', 'can' => $isAdmin],
],
],
[
// Khusus wali kelas: hanya muncul bila punya kelas perwalian di semester terpilih.
'label' => 'Kelas Binaan', 'icon' => 'school', 'match' => ['homeroom.*'],
'items' => [
['label' => 'Data Pelajar', 'icon' => 'users', 'href' => route('homeroom.students.index'), 'match' => 'homeroom.students.*', 'can' => $isHomeroom],
],
],
[
'label' => 'Pengisian Rapor', 'icon' => 'pencil-line', 'match' => ['assessment.*'],
'items' => [
['label' => 'Nilai Akhir', 'icon' => 'clipboard-list', 'href' => route('assessment.grades.index'), 'match' => 'assessment.grades.*', 'can' => $canFillReport],
['label' => 'Kokurikuler', 'icon' => 'notebook-pen', 'href' => route('assessment.cocurricular.index'), 'match' => 'assessment.cocurricular.*', 'can' => $canFillReport],
['label' => 'Kehadiran', 'icon' => 'calendar-check', 'href' => route('assessment.attendance.index'), 'match' => 'assessment.attendance.*', 'can' => $canFillReport],
['label' => 'Catatan Wali Kelas', 'icon' => 'message-square-text', 'href' => route('assessment.remarks.index'), 'match' => 'assessment.remarks.*', 'can' => $canFillReport],
['label' => 'Ekstrakurikuler', 'icon' => 'medal', 'href' => route('assessment.activities.index'), 'match' => 'assessment.activities.*', 'can' => $canFillReport],
],
],
[
// Untuk semua guru yang punya penugasan mengajar di semester terpilih (termasuk wali kelas).
'label' => 'Kelas Ajar', 'icon' => 'presentation', 'match' => ['teaching.*'],
'items' => [
['label' => 'Rombongan Belajar', 'icon' => 'users-round', 'href' => route('teaching.classes.index'), 'match' => 'teaching.classes.*', 'can' => $isTeacher],
],
],
[
'label' => 'Finalisasi', 'icon' => 'badge-check', 'match' => ['reports.*'],
'items' => [
['label' => 'Konfigurasi', 'icon' => 'settings-2', 'href' => route('reports.settings.index'), 'match' => 'reports.settings.*', 'can' => $isAdmin],
['label' => 'Daftar Nilai', 'icon' => 'list-checks', 'href' => route('reports.results.index'), 'match' => 'reports.results.*', 'can' => $canFillReport],
['label' => 'Cetak Rapor', 'icon' => 'printer', 'href' => route('reports.printing.index'), 'match' => 'reports.printing.*', 'can' => $canFillReport],
],
],
[
'label' => 'Pengguna', 'icon' => 'user-cog', 'match' => ['users.*'],
'items' => [
['label' => 'Daftar Pengguna', 'icon' => 'layout-list', 'href' => route('users.users.index'), 'match' => 'users.users.*', 'can' => ($raporRole ?? '') === 'superadmin'],
['label' => 'Profil Saya', 'icon' => 'user-round-pen', 'href' => route('users.profile.index'), 'match' => 'users.profile.*'],
],
],
];

// 1) Saring item per 'can', 2) tandai grup aktif, 3) buang grup yang kosong.
foreach ($menus as $k => $m) {
$menus[$k]['items'] = array_values(array_filter($m['items'], fn ($i) => $i['can'] ?? true));
$menus[$k]['active'] = request()->routeIs(...$m['match']);
}
$menus = array_values(array_filter($menus, fn ($m) => ! empty($m['items'])));
@endphp
<aside
    class="fixed inset-y-0 left-0 z-50 flex h-dvh w-[85vw] max-w-[280px] shrink-0 sm:w-[280px] flex-col overflow-hidden border-r border-border bg-stone-50 transition-transform duration-300 ease-in-out"
    :class="sidebarOpen ? 'translate-x-0 shadow-2xl' : '-translate-x-full lg:translate-x-0 lg:shadow-none'">

    {{-- Logo --}}
    <div class="flex h-16 shrink-0 items-center justify-between gap-3 border-b border-border px-4 sm:h-[90px] sm:px-5">
        <div class="flex items-center gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-red-500 to-purple-700 shadow-sm">
                <i data-lucide="book-open-check" class="size-5 text-white"></i>
            </div>
            <div class="min-w-0">
                <h1 class="text-base font-bold leading-tight text-foreground">E-Rapor</h1>
                <p class="truncate text-xs text-secondary">{{ $school->name ?? 'Aplikasi Rapor Digital' }}</p>
            </div>
        </div>
        <button @click="sidebarOpen = false"
            class="flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-xl bg-white ring-1 ring-border transition-all duration-300 hover:ring-primary sm:size-11 lg:hidden">
            <i data-lucide="x" class="size-5 text-secondary"></i>
        </button>
    </div>

    {{-- Navigasi --}}
    <nav class="flex flex-1 flex-col overflow-y-auto px-4 pb-28 pt-2 sm:px-5 scrollbar-hide">
        @foreach ($menus as $menu)
        <div x-data="{ open: {{ ($menu['open'] ?? false) || $menu['active'] ? 'true' : 'false' }} }" class="flex flex-col py-3 {{ $loop->first ? '' : 'border-t border-border/80' }}">
            <button @click="open = !open" type="button" class="group/head flex w-full cursor-pointer items-center gap-3 py-1 text-left focus:outline-none">
                <span class="w-5 text-[11px] font-medium tabular-nums {{ $menu['active'] ? 'text-primary' : 'text-secondary/60' }}">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                <span class="flex-1 text-sm font-semibold tracking-tight transition-colors {{ $menu['active'] ? 'text-foreground' : 'text-foreground/80 group-hover/head:text-foreground' }}">{{ $menu['label'] }}</span>
                <i data-lucide="plus" class="size-4 text-secondary transition-transform duration-300" :class="open ? 'rotate-45' : ''"></i>
            </button>
            <div x-show="open" x-collapse>
                <div class="flex flex-col pt-2">
                    @foreach ($menu['items'] as $item)
                    @php $on = request()->routeIs($item['match']); @endphp
                    <a href="{{ $item['href'] }}" class="group flex cursor-pointer items-center gap-3 py-2.5 pl-8 lg:py-2">
                        <i data-lucide="{{ $item['icon'] }}" class="size-[18px] shrink-0 transition-colors duration-300 {{ $on ? 'text-primary' : 'text-secondary/70 group-hover:text-foreground' }}"></i>
                        <span class="flex-1 truncate text-sm transition-colors duration-300 {{ $on ? 'font-semibold text-primary' : 'font-medium text-secondary group-hover:text-foreground' }}">{{ $item['label'] }}</span>
                    </a>
                    @endforeach
                </div>
            </div>
        </div>
        @endforeach
    </nav>

    {{-- Profil (sama seperti aslinya, hanya ikon logout diganti) --}}
    <div class="absolute inset-x-0 bottom-0 border-t border-border bg-white px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] sm:px-5 sm:pt-4 sm:pb-[max(1rem,env(safe-area-inset-bottom))]">
        <div class="flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-foreground" title="{{ $displayName }}">{{ $displayName }}</p>
                <p class="mt-0.5 truncate text-xs text-secondary">{{ $roleLabel }}</p>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="m-0 p-0">
                @csrf
                <button type="submit" title="Keluar"
                    class="flex size-10 cursor-pointer items-center justify-center rounded-xl ring-1 ring-border transition-all hover:ring-primary">
                    <i data-lucide="door-open" class="size-5 text-secondary"></i>
                </button>
            </form>
        </div>
    </div>
</aside>
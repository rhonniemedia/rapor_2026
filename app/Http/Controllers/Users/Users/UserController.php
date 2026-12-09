<?php

namespace App\Http\Controllers\Users\Users;

use App\Http\Controllers\Controller;
use App\Models\Data;
use App\Models\User;
use App\Models\UserRole;
use App\Services\Rapor\LoginThrottle;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\Rule;

/**
 * Daftar Pengguna Rapor.
 *
 * Tabel `users` dipakai bersama aplikasi lain (mis. SIMKA, Pintar), sedangkan hak akses
 * per aplikasi disimpan di `user_app_roles`. Karena itu:
 *  - "Tambah"  : membuat akun baru ATAU memberi akses Rapor ke akun yang sudah ada.
 *  - "Cabut"   : hanya mencabut akses Rapor (akun & akses di aplikasi lain tidak disentuh).
 *  - users.status bersifat global dan tidak diubah dari sini.
 *
 * Model User di Rapor read-only, jadi penulisan ke `users` memakai query builder.
 */
class UserController extends Controller
{
    private const VIEW = 'pages.users.users';
    private const PER_PAGE = 10;

    /** Role yang bisa diberikan. 'user' mencakup guru mapel dan wali kelas (dibatasi lewat gate/policy). */
    private const ASSIGNABLE_ROLES = ['superadmin', 'admin', 'user'];

    /** Role yang boleh diberikan oleh admin biasa (superadmin hanya oleh superadmin). */
    private const ADMIN_ASSIGNABLE_ROLES = ['admin', 'user'];

    /** Role yang ditampilkan di filter daftar. */
    private const LISTED_ROLES = ['superadmin', 'admin', 'user'];

    // ========================================================================
    // READ
    // ========================================================================

    public function index(Request $request)
    {
        $filters = $this->filters($request->query());

        $users = $this->paginate($filters);

        return view(self::VIEW . '.index', [
            'users'         => $users,
            'search'        => $filters['search'],
            'filterRole'    => $filters['role'],
            'roleOptions'   => $this->roleOptions(),
            'isSuperadmin'  => $this->isSuperadmin($request),
            'currentUserId' => (string) $request->user()->getKey(),
            'blockedUserIds' => $this->blockedUserIds($users),
        ] + $this->stats($this->appId()));
    }

    // ========================================================================
    // CREATE (buat akun baru ATAU beri akses Rapor ke akun yang sudah ada)
    // ========================================================================

    public function create(Request $request)
    {
        return view(self::VIEW . '.partials._modal-create', $this->createFormData($request));
    }

    public function store(Request $request)
    {
        $request->merge(['username' => trim((string) $request->input('username'))]);
        // Staf yang sudah punya akun (mis. dari SIMKA): akun dipakai apa adanya.
        $existing = User::where('staff_id', (string) $request->input('staff_id'))->first();
        
        // Tambahkan PHPDoc di sini agar Intelephense tahu tipe datanya
        /** @var \App\Models\Data|null $staff */
        $staff = null;

        $validator = Validator::make($request->all(), [
            'staff_id' => ['required', 'string'],
            'username' => $existing ? ['nullable'] : $this->usernameRules(),
            'role_id'  => ['required', $this->assignableRoleRule($request)],
        ], $this->messages(), $this->attributes());

        $validator->after(function ($v) use ($request, $existing, &$staff) {
            if ($v->errors()->has('staff_id')) {
                return;
            }
            $staff = $this->availableStaff()->find($request->input('staff_id'));
            if (! $staff) {
                $v->errors()->add('staff_id', 'Staf tidak ditemukan, belum lengkap, tidak aktif, atau sudah memiliki akses Rapor.');
                return;
            }
            if ($existing && $existing->status !== 'active') {
                $v->errors()->add('staff_id', 'Akun staf ini berstatus nonaktif sehingga tidak dapat diberi akses.');
            }
            if (! $existing && blank($staff->vault?->phone_number)) {
                $v->errors()->add('staff_id', 'Nomor telepon staf belum terdata, kata sandi awal tidak bisa dibuat.');
            }
        });

        if ($validator->fails()) {
            return $this->modalWithErrors(
                '_modal-create',
                $this->createFormData($request) + ['input' => $request->only(['staff_id', 'username', 'role_id'])],
                $validator
            );
        }

        $validated = $validator->validated();
        $appId     = $this->appId();
        $password  = null;
        $username  = $existing?->username ?? $validated['username'];

        DB::transaction(function () use ($existing, $staff, $validated, $appId, &$password) {
            if ($existing) {
                $userId = $existing->id;
            } else {
                // Tambahkan PHPDoc di dalam blok else untuk menimpa inferensi tipe 'null'
                /** @var \App\Models\Data $staff */

                // Jika model Vault juga nullable, gunakan null-safe operator: $staff->vault?->phone_number ?? ''
                $password = $this->defaultPassword($staff->vault->phone_number);
                $userId   = (string) Str::uuid();

                DB::table('users')->insert([
                    'id'         => $userId,
                    'staff_id'   => $staff->id,
                    'username'   => $validated['username'],
                    'password'   => Hash::make($password),
                    'status'     => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $this->assignRole($userId, $appId, $validated['role_id']);
        });

        // Kata sandi awal hanya ditampilkan sekali, di alert ini.
        $message = $existing
            ? "Akun {$username} diberi akses Rapor. Username dan kata sandi tidak diubah."
            : "Akun {$username} berhasil dibuat. Kata sandi awal: {$password}";

        return $this->tableResponse($request, $this->notify($message));
    }

    // ========================================================================
    // UPDATE (username)
    // ========================================================================

    public function edit(Request $request, User $user)
    {
        if ($denied = $this->denyIfNotManageable($request, $user)) {
            return $denied;
        }

        $user->load('staff');

        return view(self::VIEW . '.partials._modal-edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        if ($denied = $this->denyIfNotManageable($request, $user)) {
            return $denied;
        }

        $request->merge(['username' => trim((string) $request->input('username'))]);

        $validator = Validator::make($request->all(), [
            'username' => $this->usernameRules($user->id),
        ], $this->messages(), $this->attributes());

        if ($validator->fails()) {
            $user->load('staff');

            return $this->modalWithErrors(
                '_modal-edit',
                ['user' => $user, 'usernameValue' => $request->input('username')],
                $validator
            );
        }

        DB::table('users')->where('id', $user->id)->update([
            'username'   => $validator->validated()['username'],
            'updated_at' => now(),
        ]);

        return $this->tableResponse($request, $this->notify('Username berhasil diperbarui.'));
    }

    // ========================================================================
    // DELETE (cabut akses Rapor; akun tidak dihapus)
    // ========================================================================

    public function confirmRevoke(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return $this->deny('Anda tidak dapat mencabut akses akun Anda sendiri.');
        }

        if ($denied = $this->denyIfNotManageable($request, $user)) {
            return $denied;
        }

        $user->load('staff');

        return view(self::VIEW . '.partials._modal-revoke', compact('user'));
    }

    public function revokeAccess(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return $this->deny('Anda tidak dapat mencabut akses akun Anda sendiri.');
        }

        if ($denied = $this->denyIfNotManageable($request, $user)) {
            return $denied;
        }

        DB::table('user_app_roles')
            ->where('user_id', $user->id)
            ->where('app_id', $this->appId())
            ->delete();

        return $this->tableResponse(
            $request,
            $this->notify("Akses Rapor untuk {$user->username} dicabut. Akunnya tidak dihapus.")
        );
    }

    // ========================================================================
    // BUKA BLOKIR LOGIN (akun terkunci karena terlalu banyak percobaan gagal)
    // ========================================================================

    public function confirmUnblock(Request $request, User $user)
    {
        if ($denied = $this->denyIfNotManageable($request, $user)) {
            return $denied;
        }

        $user->load('staff');
        $isBlocked = app(LoginThrottle::class)->blockedUserIds([(string) $user->id]) !== [];

        return view(self::VIEW . '.partials._modal-unblock', compact('user', 'isBlocked'));
    }

    public function unblock(Request $request, User $user)
    {
        if ($denied = $this->denyIfNotManageable($request, $user)) {
            return $denied;
        }

        $active = app(LoginThrottle::class)->unblock((string) $user->id);

        $message = $active > 0
            ? "Blokir login untuk {$user->username} dibuka. Pengguna dapat masuk kembali."
            : "Akun {$user->username} sedang tidak diblokir.";

        return $this->tableResponse($request, $this->notify($message));
    }

    // ========================================================================
    // ROLE
    // ========================================================================

    public function editRole(Request $request, User $user)
    {
        if ($denied = $this->denyIfNotManageable($request, $user)) {
            return $denied;
        }

        $roles = $this->assignableRoles($request);

        $selectedRoleId = $user->roles()
            ->wherePivot('app_id', $this->appId())
            ->value('user_roles.id');

        $user->load('staff');

        return view(self::VIEW . '.partials._modal-edit-role', compact('user', 'roles', 'selectedRoleId'));
    }

    public function updateRole(Request $request, User $user)
    {
        if ($denied = $this->denyIfNotManageable($request, $user)) {
            return $denied;
        }

        // Mencegah kehilangan akses sendiri (mis. superadmin terakhir menurunkan dirinya).
        if ($user->is($request->user())) {
            return $this->deny('Anda tidak dapat mengubah role Anda sendiri.');
        }

        $validator = Validator::make($request->all(), [
            'role_id' => ['required', $this->assignableRoleRule($request)],
        ], $this->messages(), $this->attributes());

        if ($validator->fails()) {
            $user->load('staff');

            return $this->modalWithErrors('_modal-edit-role', [
                'user'           => $user,
                'roles'          => $this->assignableRoles($request),
                'selectedRoleId' => $request->input('role_id'),
            ], $validator);
        }

        $roleId = $validator->validated()['role_id'];

        DB::transaction(fn() => $this->assignRole($user->id, $this->appId(), $roleId));

        return $this->tableResponse($request, $this->notify('Hak akses pengguna berhasil diperbarui.'));
    }

    // ========================================================================
    // RESET PASSWORD (default tetap: MySch{telepon}*)
    // ========================================================================

    public function editPassword(Request $request, User $user)
    {
        if ($denied = $this->denyIfNotManageable($request, $user)) {
            return $denied;
        }

        $user->load('staff.vault');
        $phone = $user->staff?->vault?->phone_number;

        return view(self::VIEW . '.partials._modal-edit-password', compact('user', 'phone'));
    }

    public function updatePassword(Request $request, User $user)
    {
        if ($denied = $this->denyIfNotManageable($request, $user)) {
            return $denied;
        }

        $user->load('staff.vault');
        $phone = $user->staff?->vault?->phone_number;

        if (! $phone) {
            return $this->deny('Nomor telepon pengguna belum terdata, kata sandi tidak bisa direset ke default.');
        }

        DB::table('users')->where('id', $user->id)->update([
            'password'   => Hash::make($this->defaultPassword($phone)),
            'updated_at' => now(),
        ]);

        return $this->tableResponse($request, $this->notify('Kata sandi pengguna berhasil direset ke default.'));
    }

    // ========================================================================
    // LIST: FILTER, PAGINASI, RESPONS TABEL
    // ========================================================================

    private function filters(array $query): array
    {
        $role = $query['filter_role'] ?? '';

        return [
            'search' => trim((string) ($query['search'] ?? '')),
            'role'   => in_array($role, self::LISTED_ROLES, true) ? $role : '',
            'page'   => max(1, (int) ($query['page'] ?? 1)),
        ];
    }

    private function listParams(array $filters): array
    {
        return array_filter([
            'search'      => $filters['search'],
            'filter_role' => $filters['role'],
        ]);
    }

    private function paginate(array $filters): LengthAwarePaginator
    {
        $appId  = $this->appId();
        $search = $filters['search'];
        $role   = $filters['role'];

        return User::query()
            ->whereHas('roles', fn($q) => $q->where('user_app_roles.app_id', $appId))
            ->with([
                'staff.vault',
                'roles' => fn($q) => $q->where('user_app_roles.app_id', $appId),
            ])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('users.username', 'like', '%' . $search . '%')
                        ->orWhereHas('staff', fn($s) => $s->where('name', 'like', '%' . $search . '%'));
                });
            })
            ->when($role !== '', function ($q) use ($role, $appId) {
                $q->whereHas('roles', fn($r) => $r->where('user_roles.name', $role)
                    ->where('user_app_roles.app_id', $appId));
            })
            ->latest()
            ->paginate(self::PER_PAGE, ['*'], 'page', $filters['page'])
            ->withPath(route('users.users.index'))
            ->appends($this->listParams($filters));
    }

    private function roleOptions(): array
    {
        return UserRole::whereIn('name', self::LISTED_ROLES)
            ->orderBy('name')
            ->get()
            ->map(fn($r) => ['value' => $r->name, 'label' => ucwords($r->name)])
            ->all();
    }

    /** ID pengguna di halaman ini yang sedang diblokir login (untuk tombol Buka Blokir). */
    private function blockedUserIds(LengthAwarePaginator $list): array
    {
        // Menggunakan collect($list->items()) untuk menghindari error Intelephense 
        // yang tidak mengenali method getCollection() pada LengthAwarePaginator.
        return app(LoginThrottle::class)->blockedUserIds(
            collect($list->items())->map(fn($u) => (string) $u->getKey())->all()
        );
    }

    /** Tabel + kartu statistik (out-of-band) dalam satu respons, memakai filter dari URL halaman. */
    private function tableResponse(Request $request, array $headers = [])
    {
        parse_str((string) parse_url((string) $request->header('HX-Current-URL'), PHP_URL_QUERY), $query);
        $filters = $this->filters($query);

        $list = $this->paginate($filters);

        if ($list->isEmpty() && $list->currentPage() > 1) {
            $filters['page'] = $list->lastPage();
            $list = $this->paginate($filters);
        }

        $html = view(self::VIEW . '.partials._table', [
            'users'         => $list,
            'listUrl'       => $list->url($list->currentPage()),
            'isSuperadmin'  => $this->isSuperadmin($request),
            'currentUserId' => (string) $request->user()->getKey(),
            'blockedUserIds' => $this->blockedUserIds($list),
        ])->render()
            . view(self::VIEW . '.partials._stats-cards', $this->stats($this->appId()) + ['isOob' => true])->render();

        return response($html)->withHeaders($headers);
    }

    // ========================================================================
    // HELPER: RESPONS
    // ========================================================================

    private function notify(string $message, string $type = 'success', bool $closeModal = true): array
    {
        $events = [
            'showAlert' => [
                'type'    => $type,
                'title'   => $type === 'success' ? 'Berhasil' : 'Gagal',
                'message' => $message,
            ],
        ];

        if ($closeModal) {
            $events['close-modal'] = true;
        }

        return ['HX-Trigger' => json_encode($events)];
    }

    /** Alert error tanpa mengganti isi halaman maupun menutup modal. */
    private function deny(string $message)
    {
        return response('', 200)->withHeaders(['HX-Reswap' => 'none'] + $this->notify($message, 'error', false));
    }

    /** Tampilkan ulang modal dengan pesan validasi (menggantikan isi #modal-container). */
    private function modalWithErrors(string $partial, array $data, $validator)
    {
        $errors = (new ViewErrorBag())->put('default', $validator->errors());

        return response()
            ->view(self::VIEW . '.partials.' . $partial, $data + ['errors' => $errors])
            ->withHeaders(['HX-Retarget' => '#modal-container', 'HX-Reswap' => 'innerHTML']);
    }

    // ========================================================================
    // HELPER: KONFIGURASI
    // ========================================================================

    /** ID aplikasi Rapor dari .env (CORE_APP_ID) lewat config('rapor.core_id'). */
    protected function appId(): string
    {
        $appId = config('rapor.core_id');

        abort_if(blank($appId), 500, 'CORE_APP_ID belum diatur di file .env');

        return (string) $appId;
    }

    protected function defaultPassword(string $phone): string
    {
        return 'MySch' . $phone . '*';
    }

    // ========================================================================
    // HELPER: OTORISASI (superadmin hanya boleh dikelola superadmin)
    // ========================================================================

    protected function hasRoleInApp(User $user, string $roleName): bool
    {
        return $user->roles()
            ->wherePivot('app_id', $this->appId())
            ->where('user_roles.name', $roleName)
            ->exists();
    }

    protected function isSuperadmin(Request $request): bool
    {
        return $this->hasRoleInApp($request->user(), 'superadmin');
    }

    /**
     * Admin biasa tidak boleh mengubah/mereset/mencabut akun superadmin
     * (kalau boleh, admin bisa menaikkan hak aksesnya lewat reset sandi).
     * Mengembalikan respons penolakan, atau null bila diizinkan.
     */
    protected function denyIfNotManageable(Request $request, User $user)
    {
        if (! $this->isSuperadmin($request) && $this->hasRoleInApp($user, 'superadmin')) {
            return $this->deny('Akun superadmin hanya dapat dikelola oleh superadmin.');
        }

        return null;
    }

    protected function assignableRoleNames(Request $request): array
    {
        return $this->isSuperadmin($request) ? self::ASSIGNABLE_ROLES : self::ADMIN_ASSIGNABLE_ROLES;
    }

    protected function assignableRoles(Request $request)
    {
        return UserRole::whereIn('name', $this->assignableRoleNames($request))->orderBy('name')->get();
    }

    protected function assignableRoleRule(Request $request)
    {
        $names = $this->assignableRoleNames($request);

        return Rule::exists('user_roles', 'id')->where(fn($q) => $q->whereIn('name', $names));
    }

    // ========================================================================
    // HELPER: DATA
    // ========================================================================

    /** Hapus role user di app ini, lalu simpan 1 role yang dipilih. */
    protected function assignRole(string $userId, string $appId, string $roleId): void
    {
        DB::table('user_app_roles')
            ->where('user_id', $userId)
            ->where('app_id', $appId)
            ->delete();

        DB::table('user_app_roles')->insert([
            'id'         => (string) Str::uuid(),
            'user_id'    => $userId,
            'app_id'     => $appId,
            'role_id'    => $roleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Staf yang bisa diberi akses Rapor: data lengkap (bukan draft), aktif,
     * punya data vault, dan belum punya role di Rapor. Boleh sudah punya akun
     * dari aplikasi lain (akun itu hanya diberi akses).
     */
    protected function availableStaff()
    {
        $appId = $this->appId();

        return Data::query()
            ->where('staff_data.is_draft', false)
            ->where('staff_data.status', 'active')
            ->whereHas('vault')
            ->whereNotIn('staff_data.id', User::query()
                ->whereNotNull('staff_id')
                ->whereHas('roles', fn($q) => $q->where('user_app_roles.app_id', $appId))
                ->select('staff_id'))
            ->orderBy('name');
    }

    protected function createFormData(Request $request): array
    {
        $staff = $this->availableStaff()->get(['staff_data.id', 'staff_data.name', 'staff_data.front_title', 'staff_data.back_title']);

        // staf_id => username, hanya untuk staf yang sudah punya akun (username bukan data rahasia).
        $accounts = User::whereIn('staff_id', $staff->pluck('id'))->pluck('username', 'staff_id')->all();

        $options = $staff->map(fn($s) => [
            'value' => $s->id,
            'label' => $s->name_with_title,
            'group' => isset($accounts[$s->id]) ? 'Sudah punya akun (aplikasi lain)' : 'Belum punya akun',
        ])->sortBy(fn($o) => $o['group'] === 'Belum punya akun' ? 0 : 1)->values()->all();

        $roles = $this->assignableRoles($request);

        return [
            'staffOptions'     => $options,
            'existingAccounts' => (object) $accounts,
            'roles'            => $roles,
            'defaultRoleId'    => $roles->firstWhere('name', 'user')?->id,
        ];
    }

    protected function usernameRules(?string $ignoreId = null): array
    {
        $unique = Rule::unique('users', 'username');
        if ($ignoreId) {
            $unique->ignore($ignoreId);
        }

        return [
            'required',
            'string',
            'min:3',
            'max:50',
            'regex:/^[A-Za-z0-9._-]+$/',
            // Login menganggap angka 10-20 digit sebagai NIP, bukan username.
            'not_regex:/^[0-9]{10,20}$/',
            $unique,
        ];
    }

    protected function messages(): array
    {
        return [
            'required'           => ':attribute wajib diisi.',
            'unique'             => ':attribute sudah digunakan.',
            'regex'              => ':attribute hanya boleh berisi huruf, angka, titik, garis bawah, dan strip.',
            'username.not_regex' => 'Username tidak boleh seluruhnya berupa angka 10-20 digit karena akan dikenali sebagai NIP saat login.',
            'min'                => ':attribute minimal :min karakter.',
            'max'                => ':attribute maksimal :max karakter.',
            'exists'             => ':attribute tidak valid atau tidak boleh Anda berikan.',
        ];
    }

    protected function attributes(): array
    {
        return [
            'staff_id' => 'Staf',
            'username' => 'Username',
            'role_id'  => 'Role',
        ];
    }

    /** Hitung user di app ini, opsional per nama role. */
    protected function countUsers(string $appId, ?array $roleNames = null): int
    {
        return User::query()
            ->whereHas('roles', function ($q) use ($appId, $roleNames) {
                $q->where('user_app_roles.app_id', $appId);
                if ($roleNames) {
                    $q->whereIn('user_roles.name', $roleNames);
                }
            })
            ->count();
    }

    protected function stats(string $appId): array
    {
        return [
            'totalUsers'      => $this->countUsers($appId),
            'superadminStats' => $this->countUsers($appId, ['superadmin']),
            'adminStats'      => $this->countUsers($appId, ['admin']),
            'userStats'       => $this->countUsers($appId, ['user']),
        ];
    }
}

<?php

namespace App\Http\Controllers\Users\Profile;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ViewErrorBag;

/**
 * Profil Saya (semua pengguna yang punya akses Rapor).
 *
 * Akun (`users`) dan data staf (`staff_data`, `staff_data_vault`) dipakai bersama aplikasi lain
 * dan modelnya read-only di Rapor. Karena itu halaman ini hanya menampilkan data pribadi,
 * sedangkan yang bisa diubah dari sini hanya kata sandi (ditulis lewat query builder).
 */
class ProfileController extends Controller
{
    private const VIEW = 'pages.users.profile';

    private const ROLE_LABELS = [
        'superadmin' => 'Super Admin',
        'admin'      => 'Admin',
        'user'       => 'Guru',
    ];

    public function index(Request $request)
    {
        $user  = $request->user()->load('staff.vault');
        $staff = $user->staff;
        $vault = $staff?->vault;

        $roleName = $user->roles()
            ->wherePivot('app_id', (string) config('rapor.core_id'))
            ->value('user_roles.name');

        $profile = [
            'name'     => $staff?->name_with_title ?? $user->username,
            'username' => $user->username,
            'email'    => $vault?->email,
            'phone'    => $vault?->phone_number,
            'nip'      => $vault?->nip,
            'role'     => self::ROLE_LABELS[$roleName] ?? ucfirst((string) $roleName),
            'active'   => $user->status === 'active',
            'photo'    => $staff?->photo ? asset('storage/' . $staff->photo) : null,
        ];

        return view(self::VIEW . '.index', compact('profile'));
    }

    public function editPassword()
    {
        return view(self::VIEW . '.partials._modal-edit-password');
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'current_password' => ['required', 'current_password'],
            'new_password'     => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'current_password.required'         => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak cocok.',
            'new_password.required'             => 'Kata sandi baru wajib diisi.',
            'new_password.min'                  => 'Kata sandi baru minimal 8 karakter.',
            'new_password.confirmed'            => 'Konfirmasi kata sandi tidak cocok.',
            'new_password.different'            => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
        ]);

        if ($validator->fails()) {
            $errors = (new ViewErrorBag())->put('default', $validator->errors());

            return response()
                ->view(self::VIEW . '.partials._modal-edit-password', ['errors' => $errors])
                ->withHeaders(['HX-Retarget' => '#modal-container', 'HX-Reswap' => 'innerHTML']);
        }

        // Model User read-only: tulis lewat query builder dan hash manual.
        DB::table('users')->where('id', $user->id)->update([
            'password'   => Hash::make($request->input('new_password')),
            'updated_at' => now(),
        ]);

        return response()->noContent()->withHeaders($this->notify('Kata sandi Anda berhasil diperbarui.'));
    }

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
}

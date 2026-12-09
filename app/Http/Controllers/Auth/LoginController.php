<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Rapor\LoginThrottle;
use App\Services\Rapor\RaporAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * Login with the shared accounts (same rules as PINTAR: e-mail, NIP or username).
 * Differences: every role of this app may log in (admin, superadmin AND user = teachers), failed
 * attempts are rate limited, and "remember me" does not exist (it would write to the shared users table).
 *
 * Rate limiting rules (5 per account, 60 per IP, 1 hour block) live in App\Services\Rapor\LoginThrottle,
 * which the admin also uses to unblock an account from the user list.
 */
class LoginController extends Controller
{
    public function showLoginForm()
    {
        return view('pages.auth.login');
    }

    public function authenticate(Request $request, RaporAccess $access, LoginThrottle $throttle)
    {
        $request->validate([
            'login_id' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $loginId = trim($request->input('login_id'));
        $keys = $throttle->keys($loginId, $request->ip());

        // 1. Already blocked? Reject before touching the database.
        if ($throttle->isBlocked($keys)) {
            $byIp = $throttle->isIpBlocked($keys);
            $throttle->extendBlock($keys);

            return $this->blockedResponse($request, $byIp);
        }

        $user = $this->findUser($loginId);

        if ($user && Hash::check($request->input('password'), $user->password)) {
            if (! $access->hasAccess($user)) {
                return back()->withErrors([
                    'login_id' => 'Akun Anda valid, tetapi tidak memiliki otoritas untuk mengakses aplikasi ini.',
                ])->withInput($request->only('login_id'));
            }

            $throttle->recordSuccess($keys);
            Auth::login($user); // no "remember me": nothing is written to the users table
            $request->session()->regenerate();

            return redirect()->intended(route('home'));
        }

        // 2. Failed attempt: count it (and start a block when a limit is reached).
        $blocked = $throttle->recordFailure($keys, $user ? (string) $user->getKey() : null);

        if ($blocked['user'] || $blocked['ip']) {
            return $this->blockedResponse($request, $blocked['ip']);
        }

        return back()->withErrors([
            'login_id' => 'Kredensial yang diberikan tidak cocok dengan data kami.',
        ])->withInput($request->only('login_id'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function blockedResponse(Request $request, bool $byIp)
    {
        $message = $byIp
            ? 'Terlalu banyak percobaan masuk dari jaringan Anda. Akses login diblokir selama 1 jam sejak percobaan terakhir.'
            : 'Terlalu banyak percobaan masuk untuk akun ini. Akun diblokir selama 1 jam sejak percobaan terakhir. Hubungi admin untuk membuka blokir.';

        return back()->withErrors(['login_id' => $message])
            ->withInput($request->only('login_id'));
    }

    /** E-mail and NIP are matched on their SHA-256 hashes in the staff vault; anything else is a username. */
    private function findUser(string $loginId): ?User
    {
        if (filter_var($loginId, FILTER_VALIDATE_EMAIL)) {
            $hash = hash('sha256', strtolower($loginId));

            return User::whereHas('staff.vault', fn($query) => $query->where('email_hash', $hash))->first();
        }

        if (preg_match('/^[0-9]{10,20}$/', $loginId)) {
            $hash = hash('sha256', $loginId);

            return User::whereHas('staff.vault', fn($query) => $query->where('nip_hash', $hash))->first();
        }

        return User::where('username', $loginId)->first();
    }
}

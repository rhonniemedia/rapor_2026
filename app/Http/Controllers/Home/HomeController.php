<?php

namespace App\Http\Controllers\Home;

use App\Http\Controllers\Controller;
use App\Services\AcademicPeriod;
use App\Services\Rapor\DashboardService;
use App\Services\Rapor\RaporAccess;
use Illuminate\Http\Request;

/**
 * Beranda. Isi mengikuti peran:
 *  - admin / superadmin : ringkasan seluruh sekolah
 *  - wali kelas         : progres rombel yang diwalikan
 *  - guru mapel         : progres tiap penugasan mapelnya
 * Seorang guru yang juga wali kelas melihat kedua bagian.
 */
class HomeController extends Controller
{
    public function index(Request $request, AcademicPeriod $period, RaporAccess $access, DashboardService $dashboard)
    {
        $user = $request->user();
        $semester = $period->current();
        $isAdmin = $access->isAdmin($user);

        $data = [
            'semester' => $semester,
            'role'     => $access->role($user),
            'isAdmin'  => $isAdmin,
            'hasStaff' => $user->staff_id !== null,
            'admin'    => null,
            'homeroom' => [],
            'teacher'  => [],
        ];

        if ($semester) {
            if ($isAdmin) {
                $data['admin'] = $dashboard->admin($semester->id);
            } elseif ($user->staff_id !== null) {
                $data['homeroom'] = $dashboard->homeroom($user, $semester->id);
                $data['teacher'] = $dashboard->teacher($user, $semester->id);
            }
        }

        return view('pages.home.index', $data);
    }
}

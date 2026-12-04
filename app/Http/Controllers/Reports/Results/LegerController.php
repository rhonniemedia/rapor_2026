<?php

namespace App\Http\Controllers\Reports\Results;

use App\Http\Controllers\Controller;
use App\Models\ClassGroup;
use App\Models\User;
use App\Services\AcademicPeriod;
use App\Services\Rapor\LegerService;
use App\Services\Rapor\RaporAccess;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LegerController extends Controller
{
    private const VIEW = 'pages.reports.results';

    public function __construct(
        private readonly RaporAccess $access,
        private readonly LegerService $leger,
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($this->access->canUse($user), 403);

        $semester = app(AcademicPeriod::class)->current();
        $options = $this->classGroupOptions($user, $semester?->id);

        $selectedId = trim((string) $request->query('class_group_id', ''));
        if (! collect($options)->contains('value', $selectedId)) {
            $selectedId = '';
        }

        $group = null;
        $data = null;
        $canPrint = false;

        if ($selectedId !== '') {
            $group = ClassGroup::findOrFail($selectedId);
            $grant = $this->grant($user, $group);
            abort_if($grant === null, 403);

            $data = $this->leger->build($group, $grant['subjects'], $grant['full']);
            $canPrint = $grant['full'] && $data['meta']['setting'] !== null;
        }

        return view(self::VIEW . '.index', [
            'options'    => $options,
            'selectedId' => $selectedId,
            'group'      => $group,
            'data'       => $data,
            'canPrint'   => $canPrint,
        ]);
    }

    public function pdf(Request $request, ClassGroup $classGroup)
    {
        $user = $request->user();
        abort_unless($this->access->canUse($user), 403);

        $grant = $this->grant($user, $classGroup);
        abort_if($grant === null || ! $grant['full'], 403);

        $data = $this->leger->build($classGroup);

        if ($data['meta']['setting'] === null) {
            return redirect()
                ->route('reports.settings.index')
                ->with('warning', 'Pengaturan rapor untuk semester ini belum dibuat.');
        }

        $pdf = Pdf::loadView(self::VIEW . '.pdf.leger', $data)->setPaper('a4', 'landscape');

        $name = Str::slug("leger {$data['meta']['kelas']} {$data['meta']['tahun_ajaran']} {$data['meta']['semester']}") . '.pdf';

        return $request->boolean('download') ? $pdf->download($name) : $pdf->stream($name);
    }

    /**
     * Hak akses pada satu rombel:
     *  - admin / superadmin / wali kelas rombel itu : leger lengkap
     *  - guru mapel                                  : hanya mapel yang ia ajar, tanpa JML/RATA/PRKT/KK/kehadiran
     *  - lainnya                                     : null (ditolak)
     *
     * @return array{full: bool, subjects: array<int,string>|null}|null
     */
    private function grant(User $user, ClassGroup $group): ?array
    {
        if ($this->access->isAdmin($user) || $this->access->isHomeroomOf($user, $group->id)) {
            return ['full' => true, 'subjects' => null];
        }

        $subjectIds = DB::table('rapor_teaching_assignments')
            ->where('staff_id', $user->staff_id)
            ->where('class_group_id', $group->id)
            ->pluck('subject_id')
            ->all();

        return $subjectIds === [] ? null : ['full' => false, 'subjects' => $subjectIds];
    }

    /** Rombel semester yang sedang dilihat, dibatasi sesuai hak akses pengguna. */
    private function classGroupOptions(User $user, ?string $semesterId): array
    {
        if (blank($semesterId)) {
            return [];
        }

        $query = ClassGroup::query()->with('concentration')->where('semester_id', $semesterId);

        if (! $this->access->isAdmin($user)) {
            $ids = $this->access->homeroomClassGroups($user, $semesterId)->pluck('id')
                ->merge($this->access->teachingAssignments($user, $semesterId)->pluck('class_group_id'))
                ->unique()
                ->values()
                ->all();

            $query->whereIn('id', $ids);
        }

        return $query
            ->orderByRaw('CAST(grade_level AS UNSIGNED) ASC')
            ->orderBy('name')
            ->orderBy('group_number')
            ->get()
            ->map(fn(ClassGroup $g) => ['value' => (string) $g->id, 'label' => $g->display_name])
            ->values()
            ->all();
    }
}

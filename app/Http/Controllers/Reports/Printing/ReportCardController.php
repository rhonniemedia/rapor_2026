<?php

namespace App\Http\Controllers\Reports\Printing;

use App\Http\Controllers\Controller;
use App\Models\ClassGroup;
use App\Models\Rapor\ReportSetting;
use App\Models\User;
use App\Services\AcademicPeriod;
use App\Services\Rapor\RaporAccess;
use App\Services\Rapor\ReportCardService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ReportCardController extends Controller
{
    private const VIEW = 'pages.reports.printing';

    public function __construct(
        private readonly RaporAccess $access,
        private readonly ReportCardService $cards,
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

        // Wali kelas dengan satu rombel langsung diarahkan ke rombelnya.
        if ($selectedId === '' && count($options) === 1 && ! $this->access->isAdmin($user)) {
            $selectedId = $options[0]['value'];
        }

        $view = $request->query('view') === 'content' ? 'content' : 'cover';

        $group = null;
        $students = [];
        $index = 0;
        $current = null;
        $hasSetting = false;
        $pdfUrl = null;

        if ($selectedId !== '') {
            $group = ClassGroup::findOrFail($selectedId);
            abort_unless($this->canAccess($user, $group), 403);

            $students = $this->cards->students($group);

            $wanted = trim((string) $request->query('student_id', ''));
            $found = array_search($wanted, array_column($students, 'id'), true);
            $index = $found === false ? 0 : (int) $found;
            $current = $students[$index] ?? null;

            $hasSetting = ReportSetting::where('semester_id', $group->semester_id)->exists();

            if ($current && $hasSetting) {
                $pdfUrl = route('reports.printing.pdf', [
                    'classGroup' => $group->id,
                    'studentId'  => $current['id'],
                    'view'       => $view,
                ]);
            }
        }

        return view(self::VIEW . '.index', [
            'options'    => $options,
            'selectedId' => $selectedId,
            'group'      => $group,
            'students'   => $students,
            'index'      => $index,
            'current'    => $current,
            'view'       => $view,
            'hasSetting' => $hasSetting,
            'pdfUrl'     => $pdfUrl,
        ]);
    }

    public function pdf(Request $request, ClassGroup $classGroup, string $studentId)
    {
        $user = $request->user();
        abort_unless($this->access->canUse($user), 403);
        abort_unless($this->canAccess($user, $classGroup), 403);

        $data = $this->cards->build($classGroup, $studentId);
        abort_if($data === null, 404);

        if (! $data['has_setting']) {
            return redirect()
                ->route($this->access->isAdmin($user) ? 'reports.settings.index' : 'reports.printing.index')
                ->with('warning', 'Pengaturan rapor untuk semester ini belum dibuat.');
        }

        $isContent = $request->query('view') === 'content';

        $pdf = Pdf::loadView(self::VIEW . '.pdf.' . ($isContent ? 'nilai' : 'biodata'), $data)
            ->setPaper('a4', 'portrait');

        $name = Str::slug(($isContent ? 'rapor ' : 'biodata ') . $data['nama'] . ' ' . $data['kelas']) . '.pdf';

        return $request->boolean('download') ? $pdf->download($name) : $pdf->stream($name);
    }

    /** Rapor siswa hanya untuk admin/superadmin dan wali kelas rombel itu. */
    private function canAccess(User $user, ClassGroup $group): bool
    {
        return $this->access->isAdmin($user) || $this->access->isHomeroomOf($user, $group->id);
    }

    private function classGroupOptions(User $user, ?string $semesterId): array
    {
        if (blank($semesterId)) {
            return [];
        }

        $query = ClassGroup::query()->with('concentration')->where('semester_id', $semesterId);

        if (! $this->access->isAdmin($user)) {
            $query->whereIn('id', $this->access->homeroomClassGroups($user, $semesterId)->pluck('id')->all());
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

<?php

namespace App\Http\Controllers\Academics\Outcomes;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rapor\GradeOutcomeRequest;
use App\Models\Rapor\CocurricularOutcome;
use App\Models\Rapor\ExtracurricularOutcome;
use App\Models\Rapor\GradeOutcome;
use App\Models\Rapor\Subject;
use App\Services\AcademicPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class OutcomeController extends Controller
{
    private const VIEW = 'pages.academics.outcomes';
    private const PER_PAGE = 10;

    public function index(Request $request)
    {
        $semesterId = app(AcademicPeriod::class)->currentId();
        $gradeFilters = self::gradeFilters($request->query());
        $cocurricularFilters = CocurricularOutcomeController::filters($request->query());
        $extracurricularFilters = ExtracurricularOutcomeController::filters($request->query());

        $baseAppends = array_filter([
            'grade_search' => $gradeFilters['search'],
            'cocurricular_search' => $cocurricularFilters['search'],
            'extracurricular_search' => $extracurricularFilters['search'],
        ], fn($v) => $v !== null && $v !== '');

        return view(self::VIEW . '.index', [
            'gradeOutcomes' => GradeOutcome::paginateForTab(
                $semesterId,
                $gradeFilters['search'],
                $gradeFilters['page'],
                self::PER_PAGE,
                route('academics.outcomes.index'),
                $baseAppends
            ),
            'cocurricularOutcomes' => CocurricularOutcome::paginateForTab(
                $semesterId,
                $cocurricularFilters['search'],
                $cocurricularFilters['page'],
                CocurricularOutcomeController::perPage(),
                route('academics.outcomes.index'),
                $baseAppends
            ),
            'extracurricularOutcomes' => ExtracurricularOutcome::paginateForTab(
                $semesterId,
                $extracurricularFilters['search'],
                $extracurricularFilters['page'],
                ExtracurricularOutcomeController::perPage(),
                route('academics.outcomes.index'),
                $baseAppends
            ),
            'gradeSearch' => $gradeFilters['search'],
            'cocurricularSearch' => $cocurricularFilters['search'],
            'extracurricularSearch' => $extracurricularFilters['search'],
        ]);
    }

    public function createGrade()
    {
        return view(self::VIEW . '.grades._modal-form', [
            'gradeOutcome' => new GradeOutcome(),
            'subjectOptions' => self::activeSubjectOptions(),
        ]);
    }

    public function editGrade(GradeOutcome $gradeOutcome)
    {
        return view(self::VIEW . '.grades._modal-form', [
            'gradeOutcome' => $gradeOutcome,
            'subjectOptions' => self::activeSubjectOptions(),
        ]);
    }

    public function confirmDeleteGrade(GradeOutcome $gradeOutcome)
    {
        $gradeOutcome->load('subject');

        return view(self::VIEW . '.grades._modal-delete', compact('gradeOutcome'));
    }

    public function storeGrade(GradeOutcomeRequest $request)
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()?->id;
        $data['updated_by'] = $request->user()?->id;

        GradeOutcome::create($data);

        return $this->gradeTableResponse($request, $this->notify('Capaian nilai berhasil ditambahkan.'));
    }

    public function updateGrade(GradeOutcomeRequest $request, GradeOutcome $gradeOutcome)
    {
        $data = Arr::except($request->validated(), ['semester_id']);
        $data['updated_by'] = $request->user()?->id;

        $gradeOutcome->update($data);

        return $this->gradeTableResponse($request, $this->notify('Capaian nilai berhasil diperbarui.'));
    }

    public function destroyGrade(Request $request, GradeOutcome $gradeOutcome)
    {
        $gradeOutcome->delete();

        return $this->gradeTableResponse($request, $this->notify('Capaian nilai berhasil dihapus.'));
    }

    public static function gradeFilters(array $query): array
    {
        return [
            'search' => trim((string) ($query['grade_search'] ?? '')),
            'page' => max(1, (int) ($query['grade_page'] ?? 1)),
        ];
    }

    private static function activeSubjectOptions(): array
    {
        return Subject::query()
            ->where('status', Subject::STATUS_ACTIVE)
            ->orderBy('name')
            ->get(['id', 'name', 'code'])
            ->map(fn($s) => ['value' => (string) $s->id, 'label' => "{$s->name} ({$s->code})"])
            ->values()
            ->all();
    }

    private function gradeTableResponse(Request $request, array $headers = [])
    {
        parse_str((string) parse_url((string) $request->header('HX-Current-URL'), PHP_URL_QUERY), $query);
        $filters = self::gradeFilters($query);
        $semesterId = app(AcademicPeriod::class)->currentId();

        $extraAppends = array_filter([
            'cocurricular_search' => trim((string) ($query['cocurricular_search'] ?? '')),
            'extracurricular_search' => trim((string) ($query['extracurricular_search'] ?? '')),
        ]);

        $list = GradeOutcome::paginateForTab(
            $semesterId,
            $filters['search'],
            $filters['page'],
            self::PER_PAGE,
            route('academics.outcomes.index'),
            $extraAppends
        );

        if ($list->isEmpty() && $list->currentPage() > 1) {
            $list = GradeOutcome::paginateForTab(
                $semesterId,
                $filters['search'],
                $list->lastPage(),
                self::PER_PAGE,
                route('academics.outcomes.index'),
                $extraAppends
            );
        }

        return response()
            ->view(self::VIEW . '.grades._table', [
                'gradeOutcomes' => $list,
                'listUrl' => $list->url($list->currentPage()),
            ])
            ->withHeaders($headers);
    }

    private function notify(string $message, string $type = 'success', bool $closeModal = true): array
    {
        $events = [
            'showAlert' => [
                'type' => $type,
                'title' => $type === 'success' ? 'Berhasil' : 'Gagal',
                'message' => $message,
            ],
        ];

        if ($closeModal) {
            $events['close-modal'] = true;
        }

        return ['HX-Trigger' => json_encode($events)];
    }
}

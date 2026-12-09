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
use Illuminate\Support\Facades\DB;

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
            'grade_search'           => $gradeFilters['search'],
            'cocurricular_search'    => $cocurricularFilters['search'],
            'extracurricular_search' => $extracurricularFilters['search'],
            'filter_subject'         => $gradeFilters['subject'],
            'filter_grade_level'     => $gradeFilters['grade_level'],
        ], fn($v) => $v !== null && $v !== '');

        return view(self::VIEW . '.index', [
            'gradeOutcomes' => GradeOutcome::paginateGroupedForTab(
                $semesterId,
                $gradeFilters['search'],
                $gradeFilters['page'],
                self::PER_PAGE,
                route('academics.outcomes.index'),
                $baseAppends,
                self::gradeQueryFilters($gradeFilters)
            ),
            'cocurricularOutcomes' => CocurricularOutcome::paginateGroupedForTab(
                $semesterId,
                $cocurricularFilters['search'],
                $cocurricularFilters['page'],
                CocurricularOutcomeController::perPage(),
                route('academics.outcomes.index'),
                $baseAppends
            ),
            'extracurricularOutcomes' => ExtracurricularOutcome::paginateGroupedForTab(
                $semesterId,
                $extracurricularFilters['search'],
                $extracurricularFilters['page'],
                ExtracurricularOutcomeController::perPage(),
                route('academics.outcomes.index'),
                $baseAppends
            ),
            'gradeSearch'           => $gradeFilters['search'],
            'cocurricularSearch'    => $cocurricularFilters['search'],
            'extracurricularSearch' => $extracurricularFilters['search'],
            'gradeFilterSubject'    => $gradeFilters['subject'],
            'gradeFilterLevel'      => $gradeFilters['grade_level'],
            'gradeSubjectOptions'   => self::activeSubjectOptions($gradeFilters['subject'] ?: null),
            'gradeLevelOptions'     => GradeOutcome::GRADE_LEVELS,
            'gradeIsFiltered'       => self::gradeIsFiltered($gradeFilters),
        ]);
    }

    public function createGrade()
    {
        return view(self::VIEW . '.grades._modal-form', [
            'gradeOutcome'     => new GradeOutcome(),
            'subjectOptions'   => self::activeSubjectOptions(),
            'gradeLevels'      => GradeOutcome::GRADE_LEVELS,
            'templatesPayload' => GradeOutcome::defaultTemplatesPayload(),
        ]);
    }

    public function editGrade(GradeOutcome $gradeOutcome)
    {
        $siblings = GradeOutcome::query()
            ->where('semester_id', $gradeOutcome->semester_id)
            ->where('subject_id', $gradeOutcome->subject_id)
            ->when(
                $gradeOutcome->grade_level === null,
                fn($q) => $q->whereNull('grade_level'),
                fn($q) => $q->where('grade_level', $gradeOutcome->grade_level)
            )
            ->get()
            ->keyBy('predicate');

        $payload = GradeOutcome::defaultTemplatesPayload();
        foreach (GradeOutcome::PREDICATES as $p) {
            if ($siblings->has($p)) {
                $row = $siblings->get($p);
                $payload[$p] = [
                    'min_range'   => $row->min_range,
                    'max_range'   => $row->max_range,
                    'description' => $row->description,
                ];
            }
        }

        return view(self::VIEW . '.grades._modal-form', [
            'gradeOutcome'     => $gradeOutcome,
            'subjectOptions'   => self::activeSubjectOptions($gradeOutcome->subject_id),
            'gradeLevels'      => GradeOutcome::GRADE_LEVELS,
            'templatesPayload' => $payload,
        ]);
    }

    public function confirmDeleteGrade(GradeOutcome $gradeOutcome)
    {
        $gradeOutcome->load('subject');

        return view(self::VIEW . '.grades._modal-delete', compact('gradeOutcome'));
    }

    public function storeGrade(GradeOutcomeRequest $request)
    {
        $validated = $request->validated();
        $userId = $request->user()?->id;

        DB::transaction(function () use ($validated, $userId) {
            foreach (GradeOutcome::PREDICATES as $predicate) {
                $tpl = $validated['templates'][$predicate];

                GradeOutcome::create([
                    'semester_id' => $validated['semester_id'],
                    'subject_id'  => $validated['subject_id'],
                    'grade_level' => $validated['grade_level'],
                    'predicate'   => $predicate,
                    'min_range'   => $tpl['min_range'],
                    'max_range'   => $tpl['max_range'],
                    'description' => $tpl['description'],
                    'is_active'   => true,
                    'created_by'  => $userId,
                    'updated_by'  => $userId,
                ]);
            }
        });

        return $this->gradeTableResponse($request, $this->notify('Template capaian nilai berhasil ditambahkan.'));
    }

    public function updateGrade(GradeOutcomeRequest $request, GradeOutcome $gradeOutcome)
    {
        $validated = $request->validated();
        $userId = $request->user()?->id;

        DB::transaction(function () use ($validated, $gradeOutcome, $userId) {
            foreach (GradeOutcome::PREDICATES as $predicate) {
                $tpl = $validated['templates'][$predicate];

                GradeOutcome::updateOrCreate(
                    [
                        'semester_id' => $gradeOutcome->semester_id,
                        'subject_id'  => $gradeOutcome->subject_id,
                        'grade_level' => $gradeOutcome->grade_level,
                        'predicate'   => $predicate,
                    ],
                    [
                        'min_range'   => $tpl['min_range'],
                        'max_range'   => $tpl['max_range'],
                        'description' => $tpl['description'],
                        'is_active'   => true,
                        'updated_by'  => $userId,
                    ]
                );
            }
        });

        return $this->gradeTableResponse($request, $this->notify('Template capaian nilai berhasil diperbarui.'));
    }

    public function destroyGrade(Request $request, GradeOutcome $gradeOutcome)
    {
        GradeOutcome::query()
            ->where('semester_id', $gradeOutcome->semester_id)
            ->where('subject_id', $gradeOutcome->subject_id)
            ->when(
                $gradeOutcome->grade_level === null,
                fn($q) => $q->whereNull('grade_level'),
                fn($q) => $q->where('grade_level', $gradeOutcome->grade_level)
            )
            ->delete();

        return $this->gradeTableResponse($request, $this->notify('Template capaian nilai berhasil dihapus.'));
    }

    public static function gradeFilters(array $query): array
    {
        $gradeLevel = trim((string) ($query['filter_grade_level'] ?? ''));
        $validLevels = array_column(GradeOutcome::GRADE_LEVELS, 'value');

        return [
            'search'      => trim((string) ($query['grade_search'] ?? '')),
            'page'        => max(1, (int) ($query['grade_page'] ?? 1)),
            'subject'     => trim((string) ($query['filter_subject'] ?? '')),
            // Hanya terima tingkat yang valid; nilai lain diabaikan.
            'grade_level' => in_array($gradeLevel, $validLevels, true) ? $gradeLevel : '',
        ];
    }

    private static function gradeQueryFilters(array $filters): array
    {
        return [
            'subject_id'  => $filters['subject'],
            'grade_level' => $filters['grade_level'],
        ];
    }

    private static function gradeIsFiltered(array $filters): bool
    {
        return $filters['search'] !== ''
            || $filters['subject'] !== ''
            || $filters['grade_level'] !== '';
    }

    private static function activeSubjectOptions(?string $includeSubjectId = null): array
    {
        return Subject::query()
            ->where(function ($q) use ($includeSubjectId) {
                $q->where('status', Subject::STATUS_ACTIVE)
                    ->when(filled($includeSubjectId), fn($sub) => $sub->orWhere('id', $includeSubjectId));
            })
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
            'cocurricular_search'    => trim((string) ($query['cocurricular_search'] ?? '')),
            'extracurricular_search' => trim((string) ($query['extracurricular_search'] ?? '')),
            'filter_subject'         => $filters['subject'],
            'filter_grade_level'     => $filters['grade_level'],
        ]);

        $queryFilters = self::gradeQueryFilters($filters);

        $list = GradeOutcome::paginateGroupedForTab(
            $semesterId,
            $filters['search'],
            $filters['page'],
            self::PER_PAGE,
            route('academics.outcomes.index'),
            $extraAppends,
            $queryFilters
        );

        if ($list->isEmpty() && $list->currentPage() > 1) {
            $list = GradeOutcome::paginateGroupedForTab(
                $semesterId,
                $filters['search'],
                $list->lastPage(),
                self::PER_PAGE,
                route('academics.outcomes.index'),
                $extraAppends,
                $queryFilters
            );
        }

        return response()
            ->view(self::VIEW . '.grades._table', [
                'gradeOutcomes'   => $list,
                'gradeIsFiltered' => self::gradeIsFiltered($filters),
                'listUrl'         => $list->url($list->currentPage()),
            ])
            ->withHeaders($headers);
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

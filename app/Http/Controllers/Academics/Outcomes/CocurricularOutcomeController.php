<?php

namespace App\Http\Controllers\Academics\Outcomes;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rapor\CocurricularOutcomeRequest;
use App\Models\Rapor\CocurricularOutcome;
use App\Services\AcademicPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CocurricularOutcomeController extends Controller
{
    private const VIEW = 'pages.academics.outcomes';
    private const PER_PAGE = 10;

    public function create()
    {
        return view(self::VIEW . '.cocurriculars._modal-form', [
            'cocurricularOutcome' => new CocurricularOutcome(),
            'gradeLevels'         => CocurricularOutcome::GRADE_LEVELS,
            'templatesPayload'    => CocurricularOutcome::defaultTemplatesPayload(),
        ]);
    }

    public function edit(CocurricularOutcome $cocurricularOutcome)
    {
        $siblings = CocurricularOutcome::query()
            ->where('semester_id', $cocurricularOutcome->semester_id)
            ->where('subdimension', $cocurricularOutcome->subdimension)
            ->when(
                $cocurricularOutcome->grade_level === null,
                fn($q) => $q->whereNull('grade_level'),
                fn($q) => $q->where('grade_level', $cocurricularOutcome->grade_level)
            )
            ->get()
            ->keyBy('predicate');

        $payload = CocurricularOutcome::defaultTemplatesPayload();
        foreach (CocurricularOutcome::PREDICATES as $p) {
            if ($siblings->has($p)) {
                $payload[$p] = [
                    'description' => $siblings->get($p)->description,
                ];
            }
        }

        return view(self::VIEW . '.cocurriculars._modal-form', [
            'cocurricularOutcome' => $cocurricularOutcome,
            'gradeLevels'         => CocurricularOutcome::GRADE_LEVELS,
            'templatesPayload'    => $payload,
        ]);
    }

    public function confirmDelete(CocurricularOutcome $cocurricularOutcome)
    {
        return view(self::VIEW . '.cocurriculars._modal-delete', compact('cocurricularOutcome'));
    }

    public function store(CocurricularOutcomeRequest $request)
    {
        $validated = $request->validated();
        $userId = $request->user()?->id;

        DB::transaction(function () use ($validated, $userId) {
            foreach (CocurricularOutcome::PREDICATES as $predicate) {
                $tpl = $validated['templates'][$predicate];

                CocurricularOutcome::create([
                    'semester_id'  => $validated['semester_id'],
                    'subdimension' => $validated['subdimension'],
                    'grade_level'  => $validated['grade_level'],
                    'predicate'    => $predicate,
                    'description'  => $tpl['description'],
                    'is_active'    => true,
                    'created_by'   => $userId,
                    'updated_by'   => $userId,
                ]);
            }
        });

        return $this->tableResponse($request, $this->notify('Template capaian kokurikuler berhasil ditambahkan.'));
    }

    public function update(CocurricularOutcomeRequest $request, CocurricularOutcome $cocurricularOutcome)
    {
        $validated = $request->validated();
        $userId = $request->user()?->id;

        DB::transaction(function () use ($validated, $cocurricularOutcome, $userId) {
            foreach (CocurricularOutcome::PREDICATES as $predicate) {
                $tpl = $validated['templates'][$predicate];

                CocurricularOutcome::updateOrCreate(
                    [
                        'semester_id'  => $cocurricularOutcome->semester_id,
                        'subdimension' => $cocurricularOutcome->subdimension,
                        'grade_level'  => $cocurricularOutcome->grade_level,
                        'predicate'    => $predicate,
                    ],
                    [
                        'description' => $tpl['description'],
                        'is_active'   => true,
                        'updated_by'  => $userId,
                    ]
                );
            }
        });

        return $this->tableResponse($request, $this->notify('Template capaian kokurikuler berhasil diperbarui.'));
    }

    public function destroy(Request $request, CocurricularOutcome $cocurricularOutcome)
    {
        CocurricularOutcome::query()
            ->where('semester_id', $cocurricularOutcome->semester_id)
            ->where('subdimension', $cocurricularOutcome->subdimension)
            ->when(
                $cocurricularOutcome->grade_level === null,
                fn($q) => $q->whereNull('grade_level'),
                fn($q) => $q->where('grade_level', $cocurricularOutcome->grade_level)
            )
            ->delete();

        return $this->tableResponse($request, $this->notify('Template capaian kokurikuler berhasil dihapus.'));
    }

    public static function filters(array $query): array
    {
        return [
            'search' => trim((string) ($query['cocurricular_search'] ?? '')),
            'page'   => max(1, (int) ($query['cocurricular_page'] ?? 1)),
        ];
    }

    public static function perPage(): int
    {
        return self::PER_PAGE;
    }

    private function tableResponse(Request $request, array $headers = [])
    {
        parse_str((string) parse_url((string) $request->header('HX-Current-URL'), PHP_URL_QUERY), $query);
        $filters = self::filters($query);
        $semesterId = app(AcademicPeriod::class)->currentId();

        $extraAppends = array_filter([
            'grade_search'           => trim((string) ($query['grade_search'] ?? '')),
            'extracurricular_search' => trim((string) ($query['extracurricular_search'] ?? '')),
        ]);

        $list = CocurricularOutcome::paginateGroupedForTab(
            $semesterId,
            $filters['search'],
            $filters['page'],
            self::PER_PAGE,
            route('academics.outcomes.index'),
            $extraAppends
        );

        if ($list->isEmpty() && $list->currentPage() > 1) {
            $list = CocurricularOutcome::paginateGroupedForTab(
                $semesterId,
                $filters['search'],
                $list->lastPage(),
                self::PER_PAGE,
                route('academics.outcomes.index'),
                $extraAppends
            );
        }

        return response()
            ->view(self::VIEW . '.cocurriculars._table', [
                'cocurricularOutcomes' => $list,
                'listUrl'              => $list->url($list->currentPage()),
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

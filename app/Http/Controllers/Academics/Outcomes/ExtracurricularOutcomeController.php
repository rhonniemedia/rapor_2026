<?php

namespace App\Http\Controllers\Academics\Outcomes;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rapor\ExtracurricularOutcomeRequest;
use App\Models\Data;
use App\Models\Rapor\Extracurricular;
use App\Models\Rapor\ExtracurricularOutcome;
use App\Models\Rapor\ExtracurricularSupervisor;
use App\Services\AcademicPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ExtracurricularOutcomeController extends Controller
{
    private const VIEW = 'pages.academics.outcomes';
    private const PER_PAGE = 10;

    public function create()
    {
        return view(self::VIEW . '.extracurriculars._modal-form', [
            'extracurricularOutcome' => new ExtracurricularOutcome(),
            'extracurricularOptions' => self::activeExtracurricularOptions(),
            'staffOptions'           => self::staffOptions(),
            'selectedStaffId'        => null,
            'templatesPayload'       => ExtracurricularOutcome::defaultTemplatesPayload(),
        ]);
    }

    public function edit(ExtracurricularOutcome $extracurricularOutcome)
    {
        $siblings = ExtracurricularOutcome::query()
            ->where('semester_id', $extracurricularOutcome->semester_id)
            ->where('extracurricular_id', $extracurricularOutcome->extracurricular_id)
            ->get()
            ->keyBy('predicate');

        $payload = ExtracurricularOutcome::defaultTemplatesPayload();
        foreach (ExtracurricularOutcome::PREDICATES as $p) {
            if ($siblings->has($p)) {
                $payload[$p] = [
                    'description' => $siblings->get($p)->description,
                ];
            }
        }

        $supervisor = ExtracurricularSupervisor::query()
            ->where('semester_id', $extracurricularOutcome->semester_id)
            ->where('extracurricular_id', $extracurricularOutcome->extracurricular_id)
            ->first();

        return view(self::VIEW . '.extracurriculars._modal-form', [
            'extracurricularOutcome' => $extracurricularOutcome,
            'extracurricularOptions' => self::activeExtracurricularOptions(),
            'staffOptions'           => self::staffOptions(),
            'selectedStaffId'        => $supervisor?->staff_id,
            'templatesPayload'       => $payload,
        ]);
    }

    public function confirmDelete(ExtracurricularOutcome $extracurricularOutcome)
    {
        $extracurricularOutcome->load('extracurricular');

        return view(self::VIEW . '.extracurriculars._modal-delete', compact('extracurricularOutcome'));
    }

    public function store(ExtracurricularOutcomeRequest $request)
    {
        $validated = $request->validated();
        $userId = $request->user()?->id;

        DB::transaction(function () use ($validated, $userId) {
            foreach (ExtracurricularOutcome::PREDICATES as $predicate) {
                $tpl = $validated['templates'][$predicate];

                ExtracurricularOutcome::create([
                    'semester_id'        => $validated['semester_id'],
                    'extracurricular_id' => $validated['extracurricular_id'],
                    'predicate'          => $predicate,
                    'description'        => $tpl['description'],
                    'use_placeholder'    => false,
                    'is_active'          => true,
                    'created_by'         => $userId,
                    'updated_by'         => $userId,
                ]);
            }

            $this->syncSupervisor(
                $validated['extracurricular_id'],
                $validated['semester_id'],
                $validated['staff_id'] ?? null
            );
        });

        return $this->tableResponse($request, $this->notify('Template capaian & pembina ekstrakurikuler berhasil ditambahkan.'));
    }

    public function update(ExtracurricularOutcomeRequest $request, ExtracurricularOutcome $extracurricularOutcome)
    {
        $validated = $request->validated();
        $userId = $request->user()?->id;

        DB::transaction(function () use ($validated, $extracurricularOutcome, $userId) {
            foreach (ExtracurricularOutcome::PREDICATES as $predicate) {
                $tpl = $validated['templates'][$predicate];

                ExtracurricularOutcome::updateOrCreate(
                    [
                        'semester_id'        => $extracurricularOutcome->semester_id,
                        'extracurricular_id' => $extracurricularOutcome->extracurricular_id,
                        'predicate'          => $predicate,
                    ],
                    [
                        'description'     => $tpl['description'],
                        'use_placeholder' => false,
                        'is_active'       => true,
                        'updated_by'      => $userId,
                    ]
                );
            }

            $this->syncSupervisor(
                $extracurricularOutcome->extracurricular_id,
                $extracurricularOutcome->semester_id,
                $validated['staff_id'] ?? null
            );
        });

        return $this->tableResponse($request, $this->notify('Template capaian & pembina ekstrakurikuler berhasil diperbarui.'));
    }

    public function destroy(Request $request, ExtracurricularOutcome $extracurricularOutcome)
    {
        DB::transaction(function () use ($extracurricularOutcome) {
            ExtracurricularOutcome::query()
                ->where('semester_id', $extracurricularOutcome->semester_id)
                ->where('extracurricular_id', $extracurricularOutcome->extracurricular_id)
                ->delete();

            ExtracurricularSupervisor::query()
                ->where('semester_id', $extracurricularOutcome->semester_id)
                ->where('extracurricular_id', $extracurricularOutcome->extracurricular_id)
                ->delete();
        });

        return $this->tableResponse($request, $this->notify('Template capaian & pembina ekstrakurikuler berhasil dihapus.'));
    }

    public static function filters(array $query): array
    {
        return [
            'search' => trim((string) ($query['extracurricular_search'] ?? '')),
            'page'   => max(1, (int) ($query['extracurricular_page'] ?? 1)),
        ];
    }

    public static function perPage(): int
    {
        return self::PER_PAGE;
    }

    public static function activeExtracurricularOptions(): array
    {
        return Extracurricular::query()
            ->where('status', Extracurricular::STATUS_ACTIVE)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn($e) => ['value' => (string) $e->id, 'label' => (string) $e->name])
            ->values()
            ->all();
    }

    public static function staffOptions(): array
    {
        $query = Data::query()->orderBy('name');

        if (Schema::hasColumn('staff_data', 'status')) {
            $query->where('status', 'active');
        }

        return $query->get()
            ->map(fn(Data $staff) => [
                'value' => (string) $staff->id,
                'label' => $staff->name_with_title ?: (string) $staff->name,
            ])
            ->values()
            ->all();
    }

    private function syncSupervisor(string $extracurricularId, string $semesterId, ?string $staffId): void
    {
        if ($staffId === null || $staffId === '') {
            ExtracurricularSupervisor::query()
                ->where('extracurricular_id', $extracurricularId)
                ->where('semester_id', $semesterId)
                ->delete();

            return;
        }

        ExtracurricularSupervisor::query()->updateOrCreate(
            [
                'extracurricular_id' => $extracurricularId,
                'semester_id'        => $semesterId,
            ],
            [
                'staff_id' => $staffId,
            ]
        );
    }

    private function tableResponse(Request $request, array $headers = [])
    {
        parse_str((string) parse_url((string) $request->header('HX-Current-URL'), PHP_URL_QUERY), $query);
        $filters = self::filters($query);
        $semesterId = app(AcademicPeriod::class)->currentId();

        $extraAppends = array_filter([
            'grade_search'        => trim((string) ($query['grade_search'] ?? '')),
            'cocurricular_search' => trim((string) ($query['cocurricular_search'] ?? '')),
        ]);

        $list = ExtracurricularOutcome::paginateGroupedForTab(
            $semesterId,
            $filters['search'],
            $filters['page'],
            self::PER_PAGE,
            route('academics.outcomes.index'),
            $extraAppends
        );

        if ($list->isEmpty() && $list->currentPage() > 1) {
            $list = ExtracurricularOutcome::paginateGroupedForTab(
                $semesterId,
                $filters['search'],
                $list->lastPage(),
                self::PER_PAGE,
                route('academics.outcomes.index'),
                $extraAppends
            );
        }

        return response()
            ->view(self::VIEW . '.extracurriculars._table', [
                'extracurricularOutcomes' => $list,
                'listUrl'                 => $list->url($list->currentPage()),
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

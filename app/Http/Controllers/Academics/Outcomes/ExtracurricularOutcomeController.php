<?php

namespace App\Http\Controllers\Academics\Outcomes;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rapor\ExtracurricularOutcomeRequest;
use App\Models\Rapor\Extracurricular;
use App\Models\Rapor\ExtracurricularOutcome;
use App\Services\AcademicPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class ExtracurricularOutcomeController extends Controller
{
    private const VIEW = 'pages.academics.outcomes';
    private const PER_PAGE = 10;

    public function create()
    {
        return view(self::VIEW . '.extracurriculars._modal-form', [
            'extracurricularOutcome' => new ExtracurricularOutcome(),
            'extracurricularOptions' => self::activeExtracurricularOptions(),
        ]);
    }

    public function edit(ExtracurricularOutcome $extracurricularOutcome)
    {
        return view(self::VIEW . '.extracurriculars._modal-form', [
            'extracurricularOutcome' => $extracurricularOutcome,
            'extracurricularOptions' => self::activeExtracurricularOptions(),
        ]);
    }

    public function confirmDelete(ExtracurricularOutcome $extracurricularOutcome)
    {
        $extracurricularOutcome->load('extracurricular');

        return view(self::VIEW . '.extracurriculars._modal-delete', compact('extracurricularOutcome'));
    }

    public function store(ExtracurricularOutcomeRequest $request)
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()?->id;
        $data['updated_by'] = $request->user()?->id;

        ExtracurricularOutcome::create($data);

        return $this->tableResponse($request, $this->notify('Capaian ekstrakurikuler berhasil ditambahkan.'));
    }

    public function update(ExtracurricularOutcomeRequest $request, ExtracurricularOutcome $extracurricularOutcome)
    {
        $data = Arr::except($request->validated(), ['semester_id']);
        $data['updated_by'] = $request->user()?->id;

        $extracurricularOutcome->update($data);

        return $this->tableResponse($request, $this->notify('Capaian ekstrakurikuler berhasil diperbarui.'));
    }

    public function destroy(Request $request, ExtracurricularOutcome $extracurricularOutcome)
    {
        $extracurricularOutcome->delete();

        return $this->tableResponse($request, $this->notify('Capaian ekstrakurikuler berhasil dihapus.'));
    }

    public static function filters(array $query): array
    {
        return [
            'search' => trim((string) ($query['extracurricular_search'] ?? '')),
            'page' => max(1, (int) ($query['extracurricular_page'] ?? 1)),
        ];
    }

    public static function perPage(): int
    {
        return self::PER_PAGE;
    }

    private static function activeExtracurricularOptions(): array
    {
        return Extracurricular::query()
            ->where('status', Extracurricular::STATUS_ACTIVE)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn($e) => ['value' => (string) $e->id, 'label' => (string) $e->name])
            ->values()
            ->all();
    }

    private function tableResponse(Request $request, array $headers = [])
    {
        parse_str((string) parse_url((string) $request->header('HX-Current-URL'), PHP_URL_QUERY), $query);
        $filters = self::filters($query);
        $semesterId = app(AcademicPeriod::class)->currentId();

        $extraAppends = array_filter([
            'grade_search' => trim((string) ($query['grade_search'] ?? '')),
            'cocurricular_search' => trim((string) ($query['cocurricular_search'] ?? '')),
        ]);

        $list = ExtracurricularOutcome::paginateForTab(
            $semesterId,
            $filters['search'],
            $filters['page'],
            self::PER_PAGE,
            route('academics.outcomes.index'),
            $extraAppends
        );

        if ($list->isEmpty() && $list->currentPage() > 1) {
            $list = ExtracurricularOutcome::paginateForTab(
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

<?php

namespace App\Http\Controllers\Academics\Outcomes;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rapor\CocurricularOutcomeRequest;
use App\Models\Rapor\CocurricularOutcome;
use Illuminate\Http\Request;

class CocurricularOutcomeController extends Controller
{
    private const VIEW = 'pages.academics.outcomes';
    private const PER_PAGE = 10;

    public function create()
    {
        return view(self::VIEW . '.cocurriculars._modal-form', [
            'cocurricularOutcome' => new CocurricularOutcome(),
        ]);
    }

    public function edit(CocurricularOutcome $cocurricularOutcome)
    {
        return view(self::VIEW . '.cocurriculars._modal-form', [
            'cocurricularOutcome' => $cocurricularOutcome,
        ]);
    }

    public function confirmDelete(CocurricularOutcome $cocurricularOutcome)
    {
        return view(self::VIEW . '.cocurriculars._modal-delete', compact('cocurricularOutcome'));
    }

    public function store(CocurricularOutcomeRequest $request)
    {
        CocurricularOutcome::create($request->validated());

        return $this->tableResponse($request, $this->notify('Capaian kokurikuler berhasil ditambahkan.'));
    }

    public function update(CocurricularOutcomeRequest $request, CocurricularOutcome $cocurricularOutcome)
    {
        $cocurricularOutcome->update($request->validated());

        return $this->tableResponse($request, $this->notify('Capaian kokurikuler berhasil diperbarui.'));
    }

    public function destroy(Request $request, CocurricularOutcome $cocurricularOutcome)
    {
        $cocurricularOutcome->delete();

        return $this->tableResponse($request, $this->notify('Capaian kokurikuler berhasil dihapus.'));
    }

    public static function filters(array $query): array
    {
        return [
            'search' => trim((string) ($query['cocurricular_search'] ?? '')),
            'page' => max(1, (int) ($query['cocurricular_page'] ?? 1)),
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

        $extraAppends = array_filter([
            'grade_search' => trim((string) ($query['grade_search'] ?? '')),
            'extracurricular_search' => trim((string) ($query['extracurricular_search'] ?? '')),
        ]);

        $list = CocurricularOutcome::paginateForTab(
            $filters['search'],
            $filters['page'],
            self::PER_PAGE,
            route('academics.outcomes.index'),
            $extraAppends
        );

        if ($list->isEmpty() && $list->currentPage() > 1) {
            $list = CocurricularOutcome::paginateForTab(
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

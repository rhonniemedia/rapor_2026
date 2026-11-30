<?php

namespace App\Http\Controllers\Academics\Extracurriculars;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rapor\ExtracurricularRequest;
use App\Models\Rapor\Extracurricular;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class ExtracurricularController extends Controller
{
    private const VIEW = 'pages.academics.extracurriculars';
    private const PER_PAGE = 10;

    public function index(Request $request)
    {
        $filters = $this->filters($request->query());

        return view(self::VIEW . '.index', [
            'extracurriculars' => $this->paginate($filters),
            'search'           => $filters['search'],
            'filterStatus'     => $filters['status'],
            'statusOptions'    => Extracurricular::statusOptions(),
        ]);
    }

    public function create()
    {
        return view(self::VIEW . '.partials._modal-form', [
            'extracurricular' => new Extracurricular([
                'status' => Extracurricular::STATUS_ACTIVE,
            ]),
            'statusOptions'   => Extracurricular::statusOptions(),
        ]);
    }

    public function edit(Extracurricular $extracurricular)
    {
        return view(self::VIEW . '.partials._modal-form', [
            'extracurricular' => $extracurricular,
            'statusOptions'   => Extracurricular::statusOptions(),
        ]);
    }

    public function confirmDelete(Extracurricular $extracurricular)
    {
        $extracurricular->loadCount('supervisors');

        return view(self::VIEW . '.partials._modal-delete', compact('extracurricular'));
    }

    public function store(ExtracurricularRequest $request)
    {
        Extracurricular::create($request->validated());

        return $this->tableResponse($request, $this->notify('Ekstrakurikuler berhasil ditambahkan.'));
    }

    public function update(ExtracurricularRequest $request, Extracurricular $extracurricular)
    {
        $extracurricular->update($request->validated());

        return $this->tableResponse($request, $this->notify('Ekstrakurikuler berhasil diperbarui.'));
    }

    public function toggleStatus(Request $request, Extracurricular $extracurricular)
    {
        $extracurricular->update([
            'status' => $extracurricular->isActive()
                ? Extracurricular::STATUS_ARCHIVED
                : Extracurricular::STATUS_ACTIVE,
        ]);

        $message = $extracurricular->isActive()
            ? 'Ekstrakurikuler diaktifkan.'
            : 'Ekstrakurikuler diarsipkan.';

        return $this->tableResponse($request, $this->notify($message, 'success', false));
    }

    public function destroy(Request $request, Extracurricular $extracurricular)
    {
        if ($extracurricular->isInUse()) {
            return response('', 200)->withHeaders(
                ['HX-Reswap' => 'none'] + $this->notify(
                    'Ekstrakurikuler sudah memiliki riwayat pembina. Arsipkan saja.',
                    'error'
                )
            );
        }

        $extracurricular->delete();

        return $this->tableResponse($request, $this->notify('Ekstrakurikuler berhasil dihapus.'));
    }

    private function filters(array $query): array
    {
        $status = $query['filter_status'] ?? '';

        return [
            'search' => trim((string) ($query['search'] ?? '')),
            'status' => in_array($status, [Extracurricular::STATUS_ACTIVE, Extracurricular::STATUS_ARCHIVED], true) ? $status : '',
            'page'   => max(1, (int) ($query['page'] ?? 1)),
        ];
    }

    private function listParams(array $filters): array
    {
        return array_filter([
            'search'        => $filters['search'],
            'filter_status' => $filters['status'],
        ]);
    }

    private function paginate(array $filters): LengthAwarePaginator
    {
        return Extracurricular::paginateForIndex(
            $filters['search'],
            $filters['status'],
            $filters['page'],
            self::PER_PAGE,
            route('academics.extracurriculars.index'),
            $this->listParams($filters)
        );
    }

    private function tableResponse(Request $request, array $headers = [])
    {
        parse_str((string) parse_url((string) $request->header('HX-Current-URL'), PHP_URL_QUERY), $query);
        $filters = $this->filters($query);

        $list = $this->paginate($filters);

        if ($list->isEmpty() && $list->currentPage() > 1) {
            $filters['page'] = $list->lastPage();
            $list = $this->paginate($filters);
        }

        return response()
            ->view(self::VIEW . '.partials._table', [
                'extracurriculars' => $list,
                'listUrl'          => $list->url($list->currentPage()),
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

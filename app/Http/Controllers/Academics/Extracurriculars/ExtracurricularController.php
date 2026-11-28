<?php

namespace App\Http\Controllers\Academics\Extracurriculars;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rapor\ExtracurricularRequest;
use App\Models\Data;
use App\Models\Rapor\Extracurricular;
use App\Models\Rapor\ExtracurricularSupervisor;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ExtracurricularController extends Controller
{
    private const VIEW = 'pages.academics.extracurriculars';
    private const PER_PAGE = 10;

    public function index(Request $request)
    {
        $filters = $this->filters($request->query());
        $semesterId = $this->activeSemesterId();

        return view(self::VIEW . '.index', [
            'extracurriculars' => $this->paginate($filters, $semesterId),
            'activeSemesterId' => $semesterId,
            'search' => $filters['search'],
            'filterStatus' => $filters['status'],
            'statusOptions' => Extracurricular::statusOptions(),
        ]);
    }

    public function create()
    {
        return view(self::VIEW . '.partials._modal-form', [
            'extracurricular' => new Extracurricular([
                'status' => Extracurricular::STATUS_ACTIVE,
            ]),
            'selectedStaffId' => null,
            'staffOptions' => self::staffOptions(),
            'statusOptions' => Extracurricular::statusOptions(),
        ]);
    }

    public function edit(Extracurricular $extracurricular)
    {
        $semesterId = $this->activeSemesterId();
        $supervisor = $extracurricular->supervisors()
            ->when($semesterId, fn($q) => $q->where('semester_id', $semesterId))
            ->first() ?? $extracurricular->supervisors()->first();

        return view(self::VIEW . '.partials._modal-form', [
            'extracurricular' => $extracurricular,
            'selectedStaffId' => $supervisor?->staff_id,
            'staffOptions' => self::staffOptions(),
            'statusOptions' => Extracurricular::statusOptions(),
        ]);
    }

    public function confirmDelete(Extracurricular $extracurricular)
    {
        $extracurricular->loadCount(['members', 'supervisors']);

        return view(self::VIEW . '.partials._modal-delete', compact('extracurricular'));
    }

    public function store(ExtracurricularRequest $request)
    {
        $data = $request->validated();
        $semesterId = $this->activeSemesterId();

        DB::transaction(function () use ($data, $semesterId) {
            $item = Extracurricular::create([
                'name' => $data['name'],
                'description' => $data['description'],
                'status' => $data['status'],
            ]);

            $this->syncSupervisor($item, $data['staff_id'] ?? null, $semesterId);
        });

        return $this->tableResponse($request, $this->notify('Ekstrakurikuler berhasil ditambahkan.'));
    }

    public function update(ExtracurricularRequest $request, Extracurricular $extracurricular)
    {
        $data = $request->validated();
        $semesterId = $this->activeSemesterId();

        DB::transaction(function () use ($extracurricular, $data, $semesterId) {
            $extracurricular->update([
                'name' => $data['name'],
                'description' => $data['description'],
                'status' => $data['status'],
            ]);

            $this->syncSupervisor($extracurricular, $data['staff_id'] ?? null, $semesterId);
        });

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
                    'Ekstrakurikuler sudah memiliki anggota atau pembina. Arsipkan saja.',
                    'error'
                )
            );
        }

        $extracurricular->delete();

        return $this->tableResponse($request, $this->notify('Ekstrakurikuler berhasil dihapus.'));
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

    private function syncSupervisor(Extracurricular $extracurricular, ?string $staffId, ?string $semesterId): void
    {
        if (! $semesterId) {
            return;
        }

        if ($staffId === null || $staffId === '') {
            ExtracurricularSupervisor::query()
                ->where('extracurricular_id', $extracurricular->id)
                ->where('semester_id', $semesterId)
                ->delete();

            return;
        }

        ExtracurricularSupervisor::query()->updateOrCreate(
            [
                'extracurricular_id' => $extracurricular->id,
                'semester_id' => $semesterId,
            ],
            [
                'staff_id' => $staffId,
            ]
        );
    }

    private function activeSemesterId(): ?string
    {
        foreach (['active_academic_period_id', 'academic_period_id', 'active_semester_id', 'semester_id'] as $key) {
            $val = session($key);
            if (is_string($val) && $val !== '') {
                return $val;
            }
            if (is_object($val) && isset($val->id)) {
                return (string) $val->id;
            }
            if (is_array($val) && isset($val['id'])) {
                return (string) $val['id'];
            }
        }

        if (Schema::hasTable('core_semesters')) {
            $query = DB::table('core_semesters');
            if (Schema::hasColumn('core_semesters', 'is_active')) {
                $row = (clone $query)->where('is_active', true)->first();
                if ($row) {
                    return (string) $row->id;
                }
            }
            if (Schema::hasColumn('core_semesters', 'status')) {
                $row = (clone $query)->where('status', 'active')->first();
                if ($row) {
                    return (string) $row->id;
                }
            }
            $latest = $query->orderByDesc('id')->first();
            if ($latest) {
                return (string) $latest->id;
            }
        }

        return null;
    }

    private function filters(array $query): array
    {
        $status = $query['filter_status'] ?? '';

        return [
            'search' => trim((string) ($query['search'] ?? '')),
            'status' => in_array($status, [Extracurricular::STATUS_ACTIVE, Extracurricular::STATUS_ARCHIVED], true) ? $status : '',
            'page' => max(1, (int) ($query['page'] ?? 1)),
        ];
    }

    private function listParams(array $filters): array
    {
        return array_filter([
            'search' => $filters['search'],
            'filter_status' => $filters['status'],
        ]);
    }

    private function paginate(array $filters, ?string $semesterId): LengthAwarePaginator
    {
        return Extracurricular::paginateForIndex(
            $filters['search'],
            $filters['status'],
            $semesterId,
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
        $semesterId = $this->activeSemesterId();

        $list = $this->paginate($filters, $semesterId);

        if ($list->isEmpty() && $list->currentPage() > 1) {
            $filters['page'] = $list->lastPage();
            $list = $this->paginate($filters, $semesterId);
        }

        return response()
            ->view(self::VIEW . '.partials._table', [
                'extracurriculars' => $list,
                'activeSemesterId' => $semesterId,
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

<?php

namespace App\Http\Controllers\Classes\Teachers;

use App\Http\Controllers\Controller;
use App\Models\Data;
use App\Models\Rapor\ReligionTeacher;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ReligionTeacherController extends Controller
{
    private const VIEW = 'pages.classes.teachers';
    private const PER_PAGE = 15;

    public function index(Request $request)
    {
        $filters = self::filters($request->query());
        $teachers = $this->paginateTeachers($filters, route('classes.teachers.index'));

        $data = [
            'teachers'       => $teachers,
            'search'         => $filters['search'],
            'filterRole'     => $filters['role'],
            'filterReligion' => $filters['religion'],
            'roleOptions'    => self::roleOptions(),
            'religionOptions' => self::religionOptions(),
            'listUrl'        => $teachers->url($teachers->currentPage()),
        ];

        if ($request->header('HX-Request')) {
            return view(self::VIEW . '.partials._table', $data);
        }

        return view(self::VIEW . '.index', $data);
    }

    public function create()
    {
        $assignedStaffIds = ReligionTeacher::query()
            ->where('is_religion_teacher', true)
            ->pluck('staff_id')
            ->all();

        $query = Data::query()
            ->with('vault')
            ->when(! empty($assignedStaffIds), fn($q) => $q->whereNotIn('id', $assignedStaffIds))
            ->orderBy('name');

        if (Schema::hasColumn('staff_data', 'status')) {
            $query->where('status', 'active');
        }

        $staffOptions = $query->get()
            ->map(function (Data $staff) {
                $name = $staff->name_with_title ?: (string) $staff->name;
                $religion = $staff->vault?->religion_encrypted;
                $label = filled($religion) ? "{$name} — Agama: {$religion}" : $name;

                return [
                    'value' => (string) $staff->id,
                    'label' => $label,
                ];
            })
            ->values()
            ->all();

        return view(self::VIEW . '.partials._modal-form', compact('staffOptions'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'staff_id' => ['required', 'string', Rule::exists('staff_data', 'id')],
        ], [
            'staff_id.required' => 'Pendidik wajib dipilih.',
            'staff_id.exists'   => 'Data pendidik tidak ditemukan.',
        ]);

        $staff = Data::with('vault')->findOrFail($validated['staff_id']);

        ReligionTeacher::updateOrCreate(
            ['staff_id' => $staff->id],
            [
                'is_religion_teacher'      => true,
                'specialization_encrypted' => $staff->vault?->religion_encrypted,
                'specialization_hash'      => $staff->vault?->religion_hash,
            ]
        );

        return $this->tableResponse($request, $this->notify('Pendidik berhasil ditetapkan sebagai Guru Agama.'));
    }

    public function toggleReligion(Request $request, Data $staff)
    {
        $existing = ReligionTeacher::where('staff_id', $staff->id)->first();
        $nextState = ! ($existing?->is_religion_teacher ?? false);

        if ($nextState) {
            $staff->load('vault');
            ReligionTeacher::updateOrCreate(
                ['staff_id' => $staff->id],
                [
                    'is_religion_teacher'      => true,
                    'specialization_encrypted' => $staff->vault?->religion_encrypted,
                    'specialization_hash'      => $staff->vault?->religion_hash,
                ]
            );
            $message = 'Status Guru Agama berhasil diaktifkan.';
        } else {
            if ($existing) {
                if ($existing->isInUse()) {
                    return $this->tableResponse($request, $this->notify(
                        'Pendidik ini masih mengampu mata pelajaran agama pada rombel aktif.',
                        'error',
                        false
                    ));
                }
                $existing->delete();
            }
            $message = 'Status Guru Agama berhasil dinonaktifkan.';
        }

        return $this->tableResponse($request, $this->notify($message, 'success', false));
    }

    public function confirmDelete(ReligionTeacher $religionTeacher)
    {
        $religionTeacher->load('staff.vault');

        return view(self::VIEW . '.partials._modal-delete', compact('religionTeacher'));
    }

    public function destroy(Request $request, ReligionTeacher $religionTeacher)
    {
        if ($religionTeacher->isInUse()) {
            return $this->tableResponse($request, $this->notify(
                'Pendidik ini tidak dapat dihapus dari daftar Guru Agama karena masih mengampu mapel agama di rombel.',
                'error'
            ));
        }

        $religionTeacher->delete();

        return $this->tableResponse($request, $this->notify('Penetapan Guru Agama berhasil dihapus.'));
    }

    public static function filters(array $query): array
    {
        return [
            'search'   => trim((string) ($query['search'] ?? '')),
            'role'     => trim((string) ($query['filter_role'] ?? '')),
            'religion' => trim((string) ($query['filter_religion'] ?? '')),
            'page'     => max(1, (int) ($query['page'] ?? 1)),
        ];
    }

    public static function roleOptions(): array
    {
        return [
            ['value' => 'religion', 'label' => 'Guru Pendidikan Agama'],
            ['value' => 'general', 'label' => 'Pendidik Umum'],
        ];
    }

    public static function religionOptions(): array
    {
        return [
            ['value' => 'Islam', 'label' => 'Islam'],
            ['value' => 'Kristen', 'label' => 'Kristen'],
            ['value' => 'Katolik', 'label' => 'Katolik'],
            ['value' => 'Hindu', 'label' => 'Hindu'],
            ['value' => 'Buddha', 'label' => 'Buddha'],
            ['value' => 'Konghucu', 'label' => 'Konghucu'],
        ];
    }

    private function paginateTeachers(array $filters, string $path): LengthAwarePaginator
    {
        $query = Data::query()
            ->with(['vault', 'religionTeacher'])
            ->orderBy('name');

        if (Schema::hasColumn('staff_data', 'status')) {
            $query->where('status', 'active');
        }

        if ($filters['search'] !== '') {
            $term = $filters['search'];
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('front_title', 'like', "%{$term}%")
                    ->orWhere('back_title', 'like', "%{$term}%");
            });
        }

        if ($filters['role'] === 'religion') {
            $query->whereHas('religionTeacher', fn($q) => $q->where('is_religion_teacher', true));
        } elseif ($filters['role'] === 'general') {
            $query->whereDoesntHave('religionTeacher', fn($q) => $q->where('is_religion_teacher', true));
        }

        if ($filters['religion'] !== '') {
            $targetReligion = mb_strtolower($filters['religion']);
            $matchingIds = Data::query()
                ->with('vault')
                ->when(Schema::hasColumn('staff_data', 'status'), fn($q) => $q->where('status', 'active'))
                ->get()
                ->filter(fn(Data $s) => mb_strtolower(trim((string) $s->vault?->religion_encrypted)) === $targetReligion)
                ->pluck('id')
                ->all();

            $query->whereIn('id', empty($matchingIds) ? ['00000000-0000-0000-0000-000000000000'] : $matchingIds);
        }

        $appends = array_filter([
            'search'          => $filters['search'],
            'filter_role'     => $filters['role'],
            'filter_religion' => $filters['religion'],
        ], fn($v) => $v !== null && $v !== '');

        return $query->paginate(self::PER_PAGE, ['*'], 'page', $filters['page'])
            ->withPath($path)
            ->appends($appends);
    }

    private function tableResponse(Request $request, array $headers = [])
    {
        parse_str((string) parse_url((string) $request->header('HX-Current-URL'), PHP_URL_QUERY), $query);
        $filters = self::filters($query);
        $teachers = $this->paginateTeachers($filters, route('classes.teachers.index'));

        if ($teachers->isEmpty() && $teachers->currentPage() > 1) {
            $filters['page'] = $teachers->lastPage();
            $teachers = $this->paginateTeachers($filters, route('classes.teachers.index'));
        }

        return response()
            ->view(self::VIEW . '.partials._table', [
                'teachers' => $teachers,
                'listUrl'  => $teachers->url($teachers->currentPage()),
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

<?php

namespace App\Http\Controllers\Academics\Subjects;

use App\Enums\Student\Religion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Rapor\SubjectRequest;
use App\Models\Rapor\CurriculumSubject;
use App\Models\Rapor\Subject;
use App\Models\Rapor\SubjectGroup;
use App\Services\AcademicPeriod;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    private const VIEW = 'pages.academics.subjects';
    private const PER_PAGE = 10;

    public function index(Request $request)
    {
        $filters = $this->filters($request->query());
        $groupFilters = SubjectGroupController::filters($request->query());
        $csFilters = CurriculumSubjectController::filters($request->query());

        $baseAppends = $this->baseAppends($filters, $groupFilters, $csFilters);

        return view(self::VIEW . '.index', [
            'subjects' => $this->paginate($filters, $baseAppends),
            'groups' => SubjectGroup::paginateForTab(
                $groupFilters['search'],
                $groupFilters['page'],
                SubjectGroupController::perPage(),
                route('academics.subjects.index'),
                $baseAppends
            ),
            'curriculumSubjects' => CurriculumSubject::paginateForTab(
                app(AcademicPeriod::class)->currentId(),
                $csFilters['search'],
                $csFilters['grade_level'],
                $csFilters['concentration_id'],
                $csFilters['page'],
                CurriculumSubjectController::perPage(),
                route('academics.subjects.index'),
                $baseAppends
            ),
            'search' => $filters['search'],
            'groupSearch' => $groupFilters['search'],
            'csSearch' => $csFilters['search'],
            'csGrade' => $csFilters['grade_level'],
            'csConcentration' => $csFilters['concentration_id'],
            'filterStatus' => $filters['status'],
            'filterCategory' => $filters['category'],
            'statusOptions' => Subject::statusOptions(),
        ]);
    }

    public function create()
    {
        return view(self::VIEW . '.subject._modal-form', [
            'subject' => new Subject([
                'status' => Subject::STATUS_ACTIVE,
                'is_religion_subject' => false,
            ]),
            'statusOptions' => Subject::statusOptions(),
        ]);
    }

    public function edit(Subject $subject)
    {
        return view(self::VIEW . '.subject._modal-form', [
            'subject' => $subject,
            'statusOptions' => Subject::statusOptions(),
        ]);
    }

    public function confirmDelete(Subject $subject)
    {
        // Hanya relasi yang class modelnya ada, supaya model yang belum dibuat tidak error.
        $subject->loadCount(Subject::usageRelations());

        return view(self::VIEW . '.subject._modal-delete', compact('subject'));
    }

    public function store(SubjectRequest $request)
    {
        Subject::create($this->subjectData($request));

        return $this->tableResponse($request, $this->notify('Mata pelajaran berhasil ditambahkan.'));
    }

    public function update(SubjectRequest $request, Subject $subject)
    {
        $subject->update($this->subjectData($request));

        return $this->tableResponse($request, $this->notify('Mata pelajaran berhasil diperbarui.'));
    }

    public function toggleStatus(Request $request, Subject $subject)
    {
        $subject->update([
            'status' => $subject->isActive() ? Subject::STATUS_ARCHIVED : Subject::STATUS_ACTIVE,
        ]);

        $message = $subject->isActive() ? 'Mata pelajaran diaktifkan.' : 'Mata pelajaran diarsipkan.';

        return $this->tableResponse($request, $this->notify($message, 'success', false));
    }

    public function destroy(Request $request, Subject $subject)
    {
        if ($subject->isInUse()) {
            return response('', 200)->withHeaders(
                ['HX-Reswap' => 'none'] + $this->notify(
                    'Mata pelajaran sudah dipakai pada data akademik/penilaian. Arsipkan saja.',
                    'error'
                )
            );
        }

        $subject->delete();

        return $this->tableResponse($request, $this->notify('Mata pelajaran berhasil dihapus.'));
    }

    /* ------------------------------------------------------------------ */
    /*  Helper                                                            */
    /* ------------------------------------------------------------------ */

    /** Hanya kolom master rapor_subjects. */
    private function subjectData(SubjectRequest $request): array
    {
        $data = $request->validated();

        if (empty($data['is_religion_subject'])) {
            $data['religion'] = null;
        }

        return $data;
    }

    private function filters(array $query): array
    {
        $status = $query['filter_status'] ?? '';
        $category = $query['filter_category'] ?? '';

        return [
            'search' => trim((string) ($query['search'] ?? '')),
            'status' => in_array($status, [Subject::STATUS_ACTIVE, Subject::STATUS_ARCHIVED], true) ? $status : '',
            'category' => in_array($category, ['general', 'religion'], true) ? $category : '',
            'page' => max(1, (int) ($query['page'] ?? 1)),
        ];
    }

    /** Parameter query semua tab, dipakai agar link paginasi tidak kehilangan filter tab lain. */
    private function baseAppends(array $filters, array $groupFilters, array $csFilters): array
    {
        return array_filter([
            'search' => $filters['search'],
            'filter_status' => $filters['status'],
            'filter_category' => $filters['category'],
            'group_search' => $groupFilters['search'],
            'cs_search' => $csFilters['search'],
            'cs_grade' => $csFilters['grade_level'],
            'cs_concentration' => $csFilters['concentration_id'],
        ], fn($v) => $v !== null && $v !== '');
    }

    private function listParams(array $filters, array $extraAppends = []): array
    {
        return array_filter(array_merge([
            'search' => $filters['search'],
            'filter_status' => $filters['status'],
            'filter_category' => $filters['category'],
        ], $extraAppends), fn($v) => $v !== null && $v !== '');
    }

    private function paginate(array $filters, array $extraAppends = []): LengthAwarePaginator
    {
        $list = Subject::query()
            ->search($filters['search'])
            ->ofStatus($filters['status'])
            ->when($filters['category'] === 'general', fn($q) => $q->where('is_religion_subject', false))
            ->when($filters['category'] === 'religion', fn($q) => $q->where('is_religion_subject', true))
            ->orderByRaw("status = 'active' desc")
            ->orderBy('name')
            ->paginate(self::PER_PAGE, ['*'], 'page', $filters['page'])
            ->withPath(route('academics.subjects.index'))
            ->appends($this->listParams($filters, $extraAppends));

        collect($list->items())->each(function ($subject) {
            $religionValue = $subject->religion instanceof Religion
                ? $subject->religion->value
                : strtolower(trim((string) $subject->religion));

            $subject->religion_label = Religion::tryFrom($religionValue)?->label()
                ?? ($subject->religion ? ucfirst((string) $subject->religion) : null);
        });

        return $list;
    }

    /**
     * Render ulang tabel memakai filter/halaman yang sedang dilihat user
     * (dibaca dari header HX-Current-URL), termasuk filter tab lain.
     */
    private function tableResponse(Request $request, array $headers = [])
    {
        parse_str((string) parse_url((string) $request->header('HX-Current-URL'), PHP_URL_QUERY), $query);

        $filters = $this->filters($query);
        $groupFilters = SubjectGroupController::filters($query);
        $csFilters = CurriculumSubjectController::filters($query);
        $appends = $this->baseAppends($filters, $groupFilters, $csFilters);

        $list = $this->paginate($filters, $appends);

        // Setelah hapus, halaman terakhir bisa kosong → mundur ke halaman terakhir yang ada.
        if ($list->isEmpty() && $list->currentPage() > 1) {
            $filters['page'] = $list->lastPage();
            $list = $this->paginate($filters, $appends);
        }

        return response()
            ->view(self::VIEW . '.subject._table', [
                'subjects' => $list,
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

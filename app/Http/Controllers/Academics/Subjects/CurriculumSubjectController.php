<?php

namespace App\Http\Controllers\Academics\Subjects;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rapor\CurriculumSubjectRequest;
use App\Models\Rapor\Curriculum;
use App\Models\Rapor\CurriculumSubject;
use App\Models\Rapor\Subject;
use App\Models\Rapor\SubjectGroup;
use Illuminate\Http\Request;

class CurriculumSubjectController extends Controller
{
    private const VIEW = 'pages.academics.subjects';
    private const PER_PAGE = 10;

    public function create()
    {
        return view(self::VIEW . '.curriculum._modal-form', [
            'curriculumSubject' => new CurriculumSubject([
                'grade_level' => CurriculumSubject::GRADE_10,
                'sort_order' => 1,
            ]),
            'curriculumOptions' => $this->activeCurriculumOptions(),
            'subjectOptions' => $this->activeSubjectOptions(),
            'groupOptions' => $this->groupOptions(),
            'gradeOptions' => CurriculumSubject::gradeOptions(),
        ]);
    }

    public function edit(CurriculumSubject $curriculumSubject)
    {
        return view(self::VIEW . '.curriculum._modal-form', [
            'curriculumSubject' => $curriculumSubject,
            'curriculumOptions' => $this->activeCurriculumOptions(),
            'subjectOptions' => $this->activeSubjectOptions(),
            'groupOptions' => $this->groupOptions(),
            'gradeOptions' => CurriculumSubject::gradeOptions(),
        ]);
    }

    public function confirmDelete(CurriculumSubject $curriculumSubject)
    {
        $curriculumSubject->load(['curriculum', 'subject', 'subjectGroup']);

        return view(self::VIEW . '.curriculum._modal-delete', compact('curriculumSubject'));
    }

    public function store(CurriculumSubjectRequest $request)
    {
        CurriculumSubject::create($request->validated());

        return $this->tableResponse($request, $this->notify('Relasi kurikulum berhasil ditambahkan.'));
    }

    public function update(CurriculumSubjectRequest $request, CurriculumSubject $curriculumSubject)
    {
        $curriculumSubject->update($request->validated());

        return $this->tableResponse($request, $this->notify('Relasi kurikulum berhasil diperbarui.'));
    }

    public function destroy(Request $request, CurriculumSubject $curriculumSubject)
    {
        $curriculumSubject->delete();

        return $this->tableResponse($request, $this->notify('Relasi kurikulum berhasil dihapus.'));
    }

    public static function filters(array $query): array
    {
        $grade = isset($query['cs_grade']) && is_numeric($query['cs_grade'])
            ? (int) $query['cs_grade']
            : null;

        return [
            'search' => trim((string) ($query['cs_search'] ?? '')),
            'grade_level' => in_array($grade, CurriculumSubject::gradeLevels(), true) ? $grade : null,
            'page' => max(1, (int) ($query['cs_page'] ?? 1)),
        ];
    }

    public static function perPage(): int
    {
        return self::PER_PAGE;
    }

    private function activeCurriculumOptions(): array
    {
        return Curriculum::query()
            ->where('status', Curriculum::STATUS_ACTIVE)
            ->orderBy('name')
            ->get(['id', 'name', 'code'])
            ->map(fn($c) => [
                'value' => (string) $c->id,
                'label' => "{$c->name} ({$c->code})",
            ])
            ->values()
            ->all();
    }

    private function activeSubjectOptions(): array
    {
        return Subject::query()
            ->where('status', Subject::STATUS_ACTIVE)
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'is_religion_subject', 'religion'])
            ->map(function ($s) {
                $suffix = ($s->is_religion_subject && $s->religion) ? " - {$s->religion}" : '';
                return [
                    'value' => (string) $s->id,
                    'label' => "{$s->name} ({$s->code}{$suffix})",
                ];
            })
            ->values()
            ->all();
    }

    private function groupOptions(): array
    {
        return SubjectGroup::query()
            ->orderBy('name')
            ->get(['id', 'name', 'code'])
            ->map(fn($g) => [
                'value' => (string) $g->id,
                'label' => "{$g->name} ({$g->code})",
            ])
            ->values()
            ->all();
    }

    private function tableResponse(Request $request, array $headers = [])
    {
        parse_str((string) parse_url((string) $request->header('HX-Current-URL'), PHP_URL_QUERY), $query);
        $filters = self::filters($query);

        $extraAppends = array_filter([
            'search' => trim((string) ($query['search'] ?? '')),
            'filter_status' => $query['filter_status'] ?? '',
            'filter_category' => $query['filter_category'] ?? '',
            'group_search' => trim((string) ($query['group_search'] ?? '')),
        ]);

        $list = CurriculumSubject::paginateForTab(
            $filters['search'],
            $filters['grade_level'],
            $filters['page'],
            self::PER_PAGE,
            route('academics.subjects.index'),
            $extraAppends
        );

        if ($list->isEmpty() && $list->currentPage() > 1) {
            $list = CurriculumSubject::paginateForTab(
                $filters['search'],
                $filters['grade_level'],
                $list->lastPage(),
                self::PER_PAGE,
                route('academics.subjects.index'),
                $extraAppends
            );
        }

        return response()
            ->view(self::VIEW . '.curriculum._table', [
                'curriculumSubjects' => $list,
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

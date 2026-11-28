<?php

namespace App\Http\Controllers\Academics\Subjects;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rapor\ConcentrationSubjectRequest;
use App\Models\CoreConcentration;
use App\Models\Rapor\ConcentrationSubject;
use App\Models\Rapor\Curriculum;
use App\Models\Rapor\Subject;
use Illuminate\Http\Request;

class ConcentrationSubjectController extends Controller
{
    private const VIEW = 'pages.academics.subjects';
    private const PER_PAGE = 10;

    public function create()
    {
        return view(self::VIEW . '.major._modal-form', [
            'concentrationSubject' => new ConcentrationSubject([
                'type' => ConcentrationSubject::TYPE_REQUIRED,
            ]),
            'concentrationOptions' => self::concentrationOptions(),
            'subjectOptions' => self::activeSubjectOptions(),
            'curriculumOptions' => self::activeCurriculumOptions(),
            'typeOptions' => ConcentrationSubject::typeOptions(),
        ]);
    }

    public function edit(ConcentrationSubject $concentrationSubject)
    {
        return view(self::VIEW . '.major._modal-form', [
            'concentrationSubject' => $concentrationSubject,
            'concentrationOptions' => self::concentrationOptions(),
            'subjectOptions' => self::activeSubjectOptions(),
            'curriculumOptions' => self::activeCurriculumOptions(),
            'typeOptions' => ConcentrationSubject::typeOptions(),
        ]);
    }

    public function confirmDelete(ConcentrationSubject $concentrationSubject)
    {
        $concentrationSubject->load(['concentration', 'subject', 'curriculum']);

        return view(self::VIEW . '.major._modal-delete', compact('concentrationSubject'));
    }

    public function store(ConcentrationSubjectRequest $request)
    {
        ConcentrationSubject::create($request->validated());

        return $this->tableResponse($request, $this->notify('Relasi jurusan berhasil ditambahkan.'));
    }

    public function update(ConcentrationSubjectRequest $request, ConcentrationSubject $concentrationSubject)
    {
        $concentrationSubject->update($request->validated());

        return $this->tableResponse($request, $this->notify('Relasi jurusan berhasil diperbarui.'));
    }

    public function destroy(Request $request, ConcentrationSubject $concentrationSubject)
    {
        $concentrationSubject->delete();

        return $this->tableResponse($request, $this->notify('Relasi jurusan berhasil dihapus.'));
    }

    public static function filters(array $query): array
    {
        return [
            'search' => trim((string) ($query['ms_search'] ?? '')),
            'page' => max(1, (int) ($query['ms_page'] ?? 1)),
        ];
    }

    public static function perPage(): int
    {
        return self::PER_PAGE;
    }

    public static function concentrationOptions(): array
    {
        return CoreConcentration::query()
            ->orderBy('name')
            ->get(['id', 'name', 'alias', 'code'])
            ->map(function ($c) {
                $labelCode = $c->alias ?: $c->code;
                return [
                    'value' => (string) $c->id,
                    'label' => $labelCode ? "{$c->name} ({$labelCode})" : (string) $c->name,
                ];
            })
            ->values()
            ->all();
    }

    public static function activeSubjectOptions(): array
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

    public static function activeCurriculumOptions(): array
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

    private function tableResponse(Request $request, array $headers = [])
    {
        parse_str((string) parse_url((string) $request->header('HX-Current-URL'), PHP_URL_QUERY), $query);
        $filters = self::filters($query);

        $extraAppends = array_filter([
            'search' => trim((string) ($query['search'] ?? '')),
            'filter_status' => $query['filter_status'] ?? '',
            'filter_category' => $query['filter_category'] ?? '',
            'group_search' => trim((string) ($query['group_search'] ?? '')),
            'cs_search' => trim((string) ($query['cs_search'] ?? '')),
            'cs_grade' => $query['cs_grade'] ?? '',
        ], fn($v) => $v !== null && $v !== '');

        $list = ConcentrationSubject::paginateForTab(
            $filters['search'],
            $filters['page'],
            self::PER_PAGE,
            route('academics.subjects.index'),
            $extraAppends
        );

        if ($list->isEmpty() && $list->currentPage() > 1) {
            $list = ConcentrationSubject::paginateForTab(
                $filters['search'],
                $list->lastPage(),
                self::PER_PAGE,
                route('academics.subjects.index'),
                $extraAppends
            );
        }

        return response()
            ->view(self::VIEW . '.major._table', [
                'majorSubjects' => $list,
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

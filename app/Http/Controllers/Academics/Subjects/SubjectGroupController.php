<?php

namespace App\Http\Controllers\Academics\Subjects;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rapor\SubjectGroupRequest;
use App\Models\Rapor\SubjectGroup;
use Illuminate\Http\Request;

class SubjectGroupController extends Controller
{
    private const VIEW = 'pages.academics.subjects';
    private const PER_PAGE = 10;

    public function create()
    {
        return view(self::VIEW . '.group._modal-form', [
            'group' => new SubjectGroup(),
        ]);
    }

    public function edit(SubjectGroup $group)
    {
        return view(self::VIEW . '.group._modal-form', [
            'group' => $group,
        ]);
    }

    public function confirmDelete(SubjectGroup $group)
    {
        $group->loadCount(['curriculumSubjects', 'classGroupSubjects']);

        return view(self::VIEW . '.group._modal-delete', compact('group'));
    }

    public function store(SubjectGroupRequest $request)
    {
        SubjectGroup::create($request->validated());

        return $this->tableResponse($request, $this->notify('Kelompok mata pelajaran berhasil ditambahkan.'));
    }

    public function update(SubjectGroupRequest $request, SubjectGroup $group)
    {
        $group->update($request->validated());

        return $this->tableResponse($request, $this->notify('Kelompok mata pelajaran berhasil diperbarui.'));
    }

    public function destroy(Request $request, SubjectGroup $group)
    {
        if ($group->isInUse()) {
            return response('', 200)->withHeaders(
                ['HX-Reswap' => 'none'] + $this->notify(
                    'Kelompok mata pelajaran sudah dipakai pada kurikulum atau kelas.',
                    'error'
                )
            );
        }

        $group->delete();

        return $this->tableResponse($request, $this->notify('Kelompok mata pelajaran berhasil dihapus.'));
    }

    public static function filters(array $query): array
    {
        return [
            'search' => trim((string) ($query['group_search'] ?? '')),
            'page' => max(1, (int) ($query['group_page'] ?? 1)),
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
            'search' => trim((string) ($query['search'] ?? '')),
            'filter_status' => $query['filter_status'] ?? '',
            'filter_category' => $query['filter_category'] ?? '',
        ]);

        $list = SubjectGroup::paginateForTab(
            $filters['search'],
            $filters['page'],
            self::PER_PAGE,
            route('academics.subjects.index'),
            $extraAppends
        );

        if ($list->isEmpty() && $list->currentPage() > 1) {
            $list = SubjectGroup::paginateForTab(
                $filters['search'],
                $list->lastPage(),
                self::PER_PAGE,
                route('academics.subjects.index'),
                $extraAppends
            );
        }

        return response()
            ->view(self::VIEW . '.group._table', [
                'groups' => $list,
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

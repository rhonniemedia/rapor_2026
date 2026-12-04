<?php

namespace App\Http\Controllers\Reports\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rapor\ReportSettingRequest;
use App\Models\CoreAcademicYear;
use App\Models\CoreSchool;
use App\Models\Rapor\ReportSetting;
use App\Services\AcademicPeriod;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class ReportSettingController extends Controller
{
    private const VIEW = 'pages.reports.settings';
    private const PER_PAGE = 10;

    public function index(Request $request)
    {
        $filters = $this->filters($request->query());

        return view(self::VIEW . '.index', [
            'settings'    => $this->paginate($filters),
            'search'      => $filters['search'],
            'filterYear'  => $filters['year'],
            'yearOptions' => ReportSetting::academicYearOptions(),
        ]);
    }

    public function create()
    {
        $semesterOptions = ReportSetting::semesterOptions();
        $currentSemesterId = app(AcademicPeriod::class)->currentId();

        // Default: semester yang sedang dilihat (jika belum punya pengaturan) + kepala sekolah dari data sekolah.
        $setting = new ReportSetting([
            'semester_id'         => collect($semesterOptions)->contains('value', $currentSemesterId) ? $currentSemesterId : null,
            'headmaster_staff_id' => CoreSchool::current()?->headmaster_staff_id,
        ]);

        return view(self::VIEW . '.partials._modal-form', [
            'setting'           => $setting,
            'semesterOptions'   => $semesterOptions,
            'headmasterOptions' => ReportSetting::headmasterOptions($setting->headmaster_staff_id),
        ]);
    }

    public function edit(ReportSetting $setting)
    {
        $setting->load('semester.academicYear');

        return view(self::VIEW . '.partials._modal-form', [
            'setting'           => $setting,
            'semesterOptions'   => [],
            'headmasterOptions' => ReportSetting::headmasterOptions($setting->headmaster_staff_id),
        ]);
    }

    public function confirmDelete(ReportSetting $setting)
    {
        $setting->load('semester.academicYear');

        return view(self::VIEW . '.partials._modal-delete', compact('setting'));
    }

    public function store(ReportSettingRequest $request)
    {
        ReportSetting::create($request->validated());

        return $this->tableResponse($request, $this->notify('Pengaturan rapor berhasil ditambahkan.'));
    }

    public function update(ReportSettingRequest $request, ReportSetting $setting)
    {
        $setting->update($request->validated());

        return $this->tableResponse($request, $this->notify('Pengaturan rapor berhasil diperbarui.'));
    }

    public function destroy(Request $request, ReportSetting $setting)
    {
        if ($setting->isInUse()) {
            return response('', 200)->withHeaders(
                ['HX-Reswap' => 'none'] + $this->notify(
                    'Semester ini sudah memiliki nilai rapor, pengaturannya tidak dapat dihapus.',
                    'error'
                )
            );
        }

        $setting->delete();

        return $this->tableResponse($request, $this->notify('Pengaturan rapor berhasil dihapus.'));
    }

    private function filters(array $query): array
    {
        $year = trim((string) ($query['filter_year'] ?? ''));

        return [
            'search' => trim((string) ($query['search'] ?? '')),
            'year'   => $year !== '' && CoreAcademicYear::whereKey($year)->exists() ? $year : '',
            'page'   => max(1, (int) ($query['page'] ?? 1)),
        ];
    }

    private function listParams(array $filters): array
    {
        return array_filter([
            'search'      => $filters['search'],
            'filter_year' => $filters['year'],
        ]);
    }

    private function paginate(array $filters): LengthAwarePaginator
    {
        return ReportSetting::paginateForIndex(
            $filters['search'],
            $filters['year'],
            $filters['page'],
            self::PER_PAGE,
            route('reports.settings.index'),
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
                'settings' => $list,
                'listUrl'  => $list->url($list->currentPage()),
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

<?php

namespace App\Http\Controllers\Academics\Subjects;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rapor\CurriculumSubjectRequest;
use App\Models\CoreConcentration;
use App\Models\Rapor\Curriculum;
use App\Models\Rapor\CurriculumSubject;
use App\Models\Rapor\Subject;
use App\Models\Rapor\SubjectGroup;
use App\Services\AcademicPeriod;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class CurriculumSubjectController extends Controller
{
    private const PER_PAGE = 10;

    public static function perPage(): int
    {
        return self::PER_PAGE;
    }

    public static function filters(array $query): array
    {
        $grade = $query['cs_grade'] ?? null;

        return [
            'search'           => trim((string) ($query['cs_search'] ?? '')),
            'grade_level'      => in_array((int) $grade, [10, 11, 12], true) ? (int) $grade : null,
            'concentration_id' => trim((string) ($query['cs_concentration'] ?? '')) ?: null,
            'page'             => max(1, (int) ($query['cs_page'] ?? 1)),
        ];
    }

    public function index(Request $request): View
    {
        $filters    = self::filters($request->query());
        $semesterId = app(AcademicPeriod::class)->currentId();

        $curriculumSubjects = CurriculumSubject::paginateForTab(
            $semesterId,
            $filters['search'],
            $filters['grade_level'],
            $filters['concentration_id'],
            $filters['page'],
            self::PER_PAGE,
            route('academics.subjects.index'),
            $request->query()
        );

        return view('pages.academics.subjects.curriculum._table', [
            'curriculumSubjects' => $curriculumSubjects,
            'listUrl'            => $curriculumSubjects->url($curriculumSubjects->currentPage()),
        ]);
    }

    public function create(): View
    {
        return view('pages.academics.subjects.curriculum._modal-form', array_merge([
            'curriculumSubject' => null,
        ], self::formOptions()));
    }

    public function store(CurriculumSubjectRequest $request): Response
    {
        $validated        = $request->validated();
        $baseData         = Arr::except($validated, ['concentration_ids', 'concentration_id', 'grade_level']);
        $concentrationIds = $validated['concentration_ids'] ?? [];

        // "Semua Tingkat" => satu baris per tingkat (10, 11, 12); selain itu satu tingkat saja.
        $gradeLevels = ($validated['grade_level'] ?? null) === CurriculumSubjectRequest::GRADE_ALL
            ? CurriculumSubjectRequest::allGrades()
            : [(int) $validated['grade_level']];

        // Struktur kurikulum terikat semester yang sedang dilihat. Diisi langsung ke properti
        // (bukan lewat mass assignment) supaya tidak terblokir $fillable/$guarded model.
        $hasSemesterColumn = Schema::hasColumn((new CurriculumSubject())->getTable(), 'semester_id');
        $semesterId        = $hasSemesterColumn ? app(AcademicPeriod::class)->currentId() : null;

        if ($hasSemesterColumn && blank($semesterId)) {
            return response('', 200)->withHeaders([
                'HX-Reswap'  => 'none',
                'HX-Trigger' => json_encode(['showAlert' => [
                    'type'    => 'error',
                    'title'   => 'Gagal',
                    'message' => 'Semester aktif belum dipilih. Pilih semester di bagian atas terlebih dahulu.',
                ]]),
            ]);
        }

        $targets = empty($concentrationIds) ? [null] : $concentrationIds;

        DB::transaction(function () use ($baseData, $targets, $gradeLevels, $semesterId) {
            foreach ($targets as $concentrationId) {
                foreach ($gradeLevels as $gradeLevel) {
                    $row = new CurriculumSubject($baseData + [
                        'concentration_id' => $concentrationId,
                        'grade_level'      => $gradeLevel,
                    ]);

                    if ($semesterId !== null) {
                        $row->semester_id = $semesterId;
                    }

                    $row->save();
                }
            }
        });

        $total   = count($targets) * count($gradeLevels);
        $message = $total > 1
            ? "Struktur kurikulum berhasil ditambahkan ({$total} data)."
            : 'Struktur kurikulum berhasil ditambahkan.';

        return $this->respondWithTable($request, $message);
    }

    public function edit(CurriculumSubject $curriculumSubject): View
    {
        return view('pages.academics.subjects.curriculum._modal-form', array_merge([
            'curriculumSubject' => $curriculumSubject,
        ], self::formOptions()));
    }

    public function update(CurriculumSubjectRequest $request, CurriculumSubject $curriculumSubject): Response
    {
        // Pertahankan semester_id asli milik record yang sedang diedit
        $data = Arr::except($request->validated(), ['semester_id', 'concentration_ids']);
        $curriculumSubject->update($data);

        return $this->respondWithTable($request, 'Struktur kurikulum berhasil diperbarui.');
    }

    public function confirmDelete(CurriculumSubject $curriculumSubject): View
    {
        $curriculumSubject->load(['curriculum', 'subject', 'concentration']);

        return view('pages.academics.subjects.curriculum._modal-delete', [
            'curriculumSubject' => $curriculumSubject,
        ]);
    }

    public function destroy(Request $request, CurriculumSubject $curriculumSubject): Response
    {
        $curriculumSubject->delete();

        return $this->respondWithTable($request, 'Struktur kurikulum berhasil dihapus.');
    }

    public static function formOptions(): array
    {
        $curriculumOptions = Curriculum::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get()
            ->map(fn($c) => [
                'value' => (string) $c->id,
                'label' => "{$c->name} ({$c->code})",
            ])
            ->values()
            ->all();

        $subjectOptions = Subject::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get()
            ->map(fn($s) => [
                'value' => (string) $s->id,
                'label' => "{$s->name} ({$s->code})",
            ])
            ->values()
            ->all();

        $groupOptions = SubjectGroup::query()
            ->orderBy('code')
            ->orderBy('name')
            ->get()
            ->map(fn($g) => [
                'value' => (string) $g->id,
                'label' => "{$g->code} - {$g->name}",
            ])
            ->values()
            ->all();

        $concentrationOptions = CoreConcentration::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get()
            ->map(fn($j) => [
                'value' => (string) $j->id,
                'label' => $j->alias ? "{$j->name} ({$j->alias})" : $j->name,
                'code'  => $j->alias ?: $j->code,
            ])
            ->values()
            ->all();

        $gradeOptions = collect(CurriculumSubject::gradeOptions())
            ->map(fn($label, $value) => [
                'value' => (string) $value,
                'label' => $label,
            ])
            ->values()
            ->all();

        $typeOptions = collect(CurriculumSubject::typeOptions())
            ->map(fn($label, $value) => [
                'value' => (string) $value,
                'label' => $label,
            ])
            ->values()
            ->all();

        return compact(
            'curriculumOptions',
            'subjectOptions',
            'groupOptions',
            'concentrationOptions',
            'gradeOptions',
            'typeOptions'
        );
    }

    protected function respondWithTable(Request $request, string $message): Response
    {
        parse_str((string) parse_url((string) $request->header('HX-Current-URL'), PHP_URL_QUERY), $query);
        $filters    = self::filters($query);
        $semesterId = app(AcademicPeriod::class)->currentId();

        $curriculumSubjects = CurriculumSubject::paginateForTab(
            $semesterId,
            $filters['search'],
            $filters['grade_level'],
            $filters['concentration_id'],
            $filters['page'],
            self::PER_PAGE,
            route('academics.subjects.index'),
            $query
        );

        if ($curriculumSubjects->isEmpty() && $curriculumSubjects->currentPage() > 1) {
            $filters['page'] = $curriculumSubjects->lastPage();
            $curriculumSubjects = CurriculumSubject::paginateForTab(
                $semesterId,
                $filters['search'],
                $filters['grade_level'],
                $filters['concentration_id'],
                $filters['page'],
                self::PER_PAGE,
                route('academics.subjects.index'),
                $query
            );
        }

        $html = view('pages.academics.subjects.curriculum._table', [
            'curriculumSubjects' => $curriculumSubjects,
            'listUrl'            => $curriculumSubjects->url($curriculumSubjects->currentPage()),
        ])->render();

        return response($html)->header('HX-Trigger', json_encode([
            'close-modal' => true,
            'showAlert'   => [
                'type'    => 'success',
                'title'   => 'Berhasil',
                'message' => $message,
            ],
        ]));
    }
}

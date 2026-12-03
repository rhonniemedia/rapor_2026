<?php

namespace App\Http\Controllers\Academics\Relations;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rapor\CurriculumRequest;
use App\Models\CoreAcademicYear;
use App\Models\Rapor\Curriculum;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CurriculumController extends Controller
{
    private const VIEW = 'pages.academics.relations';
    private const PER_PAGE = 10;

    /** Field form yang bukan kolom tabel rapor_curricula. */
    private const NON_COLUMN_FIELDS = ['academic_year_ids', 'year_grades'];

    /* ------------------------------------------------------------------ */
    /*  Halaman daftar                                                    */
    /* ------------------------------------------------------------------ */

    public function index(Request $request)
    {
        $query = $request->query();
        $filters = $this->filters($query);
        $ay = $this->academicYearFilters($query);

        // Kedua daftar selalu dimuat: pencarian HTMX memakai hx-select pada respons halaman penuh,
        // jadi #curricula-container dan #academic-years-container harus ada di setiap respons.
        return view(self::VIEW . '.index', [
            'curricula' => $this->paginate($filters, $ay),
            'academicYears' => $this->paginateAcademicYears($filters, $ay),
            'search' => $filters['search'],
            'filterStatus' => $filters['status'],
            'ayearSearch' => $ay['search'],
            'statusOptions' => Curriculum::statusOptions(),
        ]);
    }

    /* ------------------------------------------------------------------ */
    /*  Modal tambah / edit / hapus (dimuat lewat hx-get ke #modal-container) */
    /* ------------------------------------------------------------------ */

    public function create()
    {
        $choices = $this->academicYearChoices();

        return view(self::VIEW . '.curriculum._modal-form', [
            'curriculum' => new Curriculum(['status' => Curriculum::STATUS_ACTIVE]),
            'statusOptions' => Curriculum::statusOptions(),
            'academicYearChoices' => $choices,
            // Default: tahun ajaran yang sedang aktif sudah tercentang.
            'selectedYearIds' => $choices->where('status', 'active')->pluck('id')->all(),
            'selectedGrades' => [],
        ]);
    }

    public function edit(Curriculum $curriculum)
    {
        return view(self::VIEW . '.curriculum._modal-form', [
            'curriculum' => $curriculum,
            'statusOptions' => Curriculum::statusOptions(),
            'academicYearChoices' => $this->academicYearChoices(),
            'selectedYearIds' => $curriculum->academicYearCurricula()->pluck('academic_year_id')->all(),
            'selectedGrades' => $this->gradesOf($curriculum),
        ]);
    }

    public function confirmDelete(Curriculum $curriculum)
    {
        $curriculum->loadCount(['academicYearCurricula', 'curriculumSubjects']);

        return view(self::VIEW . '.curriculum._modal-delete', compact('curriculum'));
    }

    /* ------------------------------------------------------------------ */
    /*  Aksi tulis. Respons = fragmen tabel (#curricula-container)        */
    /*  Gagal validasi ditangani CurriculumRequest::failedValidation().   */
    /* ------------------------------------------------------------------ */

    public function store(CurriculumRequest $request)
    {
        DB::transaction(function () use ($request) {
            $curriculum = Curriculum::create($request->safe()->except(self::NON_COLUMN_FIELDS));
            $this->syncAcademicYears($curriculum, $request->validated('academic_year_ids'), $this->gradesFromRequest($request));
        });

        return $this->tableResponse($request, $this->notify('Kurikulum berhasil ditambahkan.'));
    }

    public function update(CurriculumRequest $request, Curriculum $curriculum)
    {
        $yearIds = $request->validated('academic_year_ids');

        // Tahun ajaran yang dilepas tidak boleh sudah dipakai kelas
        // (class_group_curricula akan ikut terhapus lewat ON DELETE CASCADE).
        $blocked = $this->blockedYearNames($curriculum, $yearIds);
        if ($blocked !== []) {
            return response('', 200)->withHeaders(
                ['HX-Reswap' => 'none'] + $this->notify(
                    'Tidak bisa melepas tahun ajaran yang sudah dipakai kelas: ' . implode(', ', $blocked) . '.',
                    'error',
                    false
                )
            );
        }

        DB::transaction(function () use ($request, $curriculum, $yearIds) {
            $curriculum->update($request->safe()->except(self::NON_COLUMN_FIELDS));
            $this->syncAcademicYears($curriculum, $yearIds, $this->gradesFromRequest($request));
        });

        return $this->tableResponse($request, $this->notify('Kurikulum berhasil diperbarui.'));
    }

    public function destroy(Request $request, Curriculum $curriculum)
    {
        // FK academic_year_curricula & curriculum_subjects = ON DELETE CASCADE,
        // jadi kurikulum yang sudah dipakai di tahun ajaran tidak boleh dihapus
        // (class_group_curricula ikut terhapus lewat cascade berantai).
        if ($curriculum->academicYearCurricula()->exists()) {
            return response('', 200)->withHeaders(
                ['HX-Reswap' => 'none'] + $this->notify('Kurikulum sudah dipakai di tahun ajaran. Arsipkan saja.', 'error')
            );
        }

        $curriculum->delete();

        return $this->tableResponse($request, $this->notify('Kurikulum berhasil dihapus.'));
    }

    /* ------------------------------------------------------------------ */
    /*  Helper                                                            */
    /* ------------------------------------------------------------------ */

    /** Daftar tahun ajaran untuk checkbox di form (terbaru dulu). */
    private function academicYearChoices()
    {
        return CoreAcademicYear::orderByDesc('start_date')->get(['id', 'name', 'status']);
    }

    /** [id tahun ajaran => [tingkat, ...]] yang sudah dipetakan untuk kurikulum ini. */
    private function gradesOf(Curriculum $curriculum): array
    {
        return DB::table('rapor_academic_year_curriculum_grades as g')
            ->join('rapor_academic_year_curricula as ayc', 'ayc.id', '=', 'g.academic_year_curriculum_id')
            ->where('ayc.curriculum_id', $curriculum->id)
            ->get(['g.academic_year_id', 'g.grade_level'])
            ->groupBy('academic_year_id')
            ->map(fn ($rows) => $rows->pluck('grade_level')->map(fn ($g) => (int) $g)->values()->all())
            ->all();
    }

    /** Pemetaan tingkat dari form, dibatasi pada tahun ajaran yang dipilih. */
    private function gradesFromRequest(CurriculumRequest $request): array
    {
        return collect($request->validated('year_grades') ?? [])
            ->only($request->validated('academic_year_ids'))
            ->map(fn ($g) => array_values(array_unique(array_map('intval', (array) $g))))
            ->all();
    }

    /**
     * Samakan pivot tahun ajaran + pemetaan tingkat dengan pilihan form.
     * (Penerapan otomatis pemetaan ke kelas ditunda; saat ini hanya pemetaan yang disimpan.)
     */
    private function syncAcademicYears(Curriculum $curriculum, array $yearIds, array $gradesByYear): void
    {
        $yearIds = array_values(array_unique($yearIds));

        // FK ON DELETE CASCADE ikut menghapus pemetaan tingkat milik tahun ajaran yang dilepas.
        $curriculum->academicYearCurricula()->whereNotIn('academic_year_id', $yearIds)->delete();

        $pivotIds = $curriculum->academicYearCurricula()->pluck('id', 'academic_year_id')->all();

        foreach (array_diff($yearIds, array_keys($pivotIds)) as $yearId) {
            $row = $curriculum->academicYearCurricula()->create([
                'academic_year_id' => $yearId,
                'status' => 'active',
            ]);
            $pivotIds[$yearId] = $row->id;
        }

        foreach ($yearIds as $yearId) {
            $this->syncGrades($pivotIds[$yearId], $yearId, $gradesByYear[$yearId] ?? []);
        }
    }

    private function syncGrades(string $pivotId, string $yearId, array $grades): void
    {
        DB::table('rapor_academic_year_curriculum_grades')
            ->where('academic_year_curriculum_id', $pivotId)
            ->whereNotIn('grade_level', $grades)
            ->delete();

        $have = DB::table('rapor_academic_year_curriculum_grades')
            ->where('academic_year_curriculum_id', $pivotId)
            ->pluck('grade_level')
            ->map(fn ($g) => (int) $g)
            ->all();

        $rows = collect(array_diff($grades, $have))
            ->map(fn ($grade) => [
                'id' => (string) Str::uuid(),
                'academic_year_curriculum_id' => $pivotId,
                'academic_year_id' => $yearId,
                'grade_level' => $grade,
                'created_at' => now(),
                'updated_at' => now(),
            ])
            ->values()
            ->all();

        if ($rows !== []) {
            DB::table('rapor_academic_year_curriculum_grades')->insert($rows);
        }
    }

    /** Nama tahun ajaran yang akan dilepas tetapi sudah dipakai oleh kelas. */
    private function blockedYearNames(Curriculum $curriculum, array $keepIds): array
    {
        $yearIds = $curriculum->academicYearCurricula()
            ->whereNotIn('academic_year_id', $keepIds)
            ->whereExists(fn ($q) => $q->select(DB::raw(1))
                ->from('rapor_class_group_curricula')
                ->whereColumn('rapor_class_group_curricula.academic_year_curriculum_id', 'rapor_academic_year_curricula.id'))
            ->pluck('academic_year_id');

        return CoreAcademicYear::whereIn('id', $yearIds)->orderBy('name')->pluck('name')->all();
    }

    /** Normalisasi query string kurikulum: search, filter_status, page. */
    private function filters(array $query): array
    {
        $status = $query['filter_status'] ?? '';

        return [
            'search' => trim((string) ($query['search'] ?? '')),
            'status' => in_array($status, [Curriculum::STATUS_ACTIVE, Curriculum::STATUS_ARCHIVED], true) ? $status : '',
            'page' => max(1, (int) ($query['page'] ?? 1)),
        ];
    }

    /** Normalisasi query string tahun ajaran: ay_search, ay_page. */
    private function academicYearFilters(array $query): array
    {
        return [
            'search' => trim((string) ($query['ay_search'] ?? '')),
            'page' => max(1, (int) ($query['ay_page'] ?? 1)),
        ];
    }

    /** Parameter yang dipertahankan di semua link paginasi. */
    private function listParams(array $filters, array $ay): array
    {
        return array_filter([
            'search' => $filters['search'],
            'filter_status' => $filters['status'],
            'ay_search' => $ay['search'],
        ]);
    }

    private function paginate(array $filters, array $ay = ['search' => '', 'page' => 1]): LengthAwarePaginator
    {
        return Curriculum::query()
            ->withCount(['academicYearCurricula', 'curriculumSubjects'])
            ->search($filters['search'])
            ->ofStatus($filters['status'])
            ->orderByRaw("status = 'active' desc")
            ->orderBy('name')
            ->paginate(self::PER_PAGE, ['*'], 'page', $filters['page'])
            ->withPath(route('rapor.curricula.index'))
            ->appends($this->listParams($filters, $ay));
    }

    private function paginateAcademicYears(array $filters, array $ay): LengthAwarePaginator
    {
        return CoreAcademicYear::forList()
            ->search($ay['search'])
            ->paginate(self::PER_PAGE, ['*'], 'ay_page', $ay['page'])
            ->withPath(route('rapor.curricula.index'))
            ->appends($this->listParams($filters, $ay));
    }

    /**
     * Render ulang tabel memakai filter/halaman yang sedang dilihat user
     * (dibaca dari header HX-Current-URL), supaya posisi list tidak reset.
     */
    private function tableResponse(Request $request, array $headers = [])
    {
        parse_str((string) parse_url((string) $request->header('HX-Current-URL'), PHP_URL_QUERY), $query);
        $filters = $this->filters($query);
        $ay = $this->academicYearFilters($query);

        $list = $this->paginate($filters, $ay);

        // Setelah hapus, halaman terakhir bisa kosong → mundur ke halaman terakhir yang ada.
        if ($list->isEmpty() && $list->currentPage() > 1) {
            $filters['page'] = $list->lastPage();
            $list = $this->paginate($filters, $ay);
        }

        return response()
            ->view(self::VIEW . '.curriculum._table', [
                'curricula' => $list,
                'listUrl' => $list->url($list->currentPage()),
            ])
            ->withHeaders($headers);
    }

    /**
     * Header HX-Trigger: event "showAlert" (dijembatani layout app.blade.php ke window.ShowAlert)
     * dan "close-modal" (didengar partial modal).
     */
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

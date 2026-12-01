<?php

namespace App\Http\Controllers\Classes\Classes;

use App\Http\Controllers\Controller;
use App\Models\ClassGroup;
use App\Models\CoreConcentration;
use App\Services\AcademicPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class ClassGroupController extends Controller
{
    private const VIEW = 'pages.classes.classes';
    private const PER_PAGE = 10;

    public function index(Request $request)
    {
        $semesterId = $this->selectedSemesterId($request);
        $filters = $this->filters($request->query());

        $classGroups = ClassGroup::paginateForIndex(
            $semesterId,
            $filters['search'],
            $filters['grade_level'],
            $filters['concentration_id'],
            $filters['page'],
            self::PER_PAGE,
            route('classes.classes.index'),
            array_filter([
                'search'           => $filters['search'],
                'grade_level'      => $filters['grade_level'],
                'concentration_id' => $filters['concentration_id'],
            ])
        );

        return view(self::VIEW . '.index', [
            'classGroups'          => $classGroups,
            'search'               => $filters['search'],
            'filterGradeLevel'     => $filters['grade_level'],
            'filterConcentration'  => $filters['concentration_id'],
            'gradeLevelOptions'    => [
                ['value' => '', 'label' => 'Semua Tingkat'],
                ['value' => '10', 'label' => 'Tingkat 10 (X)'],
                ['value' => '11', 'label' => 'Tingkat 11 (XI)'],
                ['value' => '12', 'label' => 'Tingkat 12 (XII)'],
            ],
            'concentrationOptions' => $this->concentrationOptions(),
        ]);
    }

    private function selectedSemesterId(Request $request): ?string
    {
        $shared = View::shared('currentAcademicPeriod');

        if (is_object($shared) && filled($shared->id ?? null)) {
            return (string) $shared->id;
        }

        $period = app(AcademicPeriod::class);

        if (method_exists($period, 'selectedId')) {
            return $period->selectedId();
        }

        if (method_exists($period, 'id')) {
            return $period->id();
        }

        return $period->currentId();
    }

    private function filters(array $query): array
    {
        $gradeLevel = (string) ($query['grade_level'] ?? '');

        return [
            'search'           => trim((string) ($query['search'] ?? '')),
            'grade_level'      => in_array($gradeLevel, ['10', '11', '12'], true) ? $gradeLevel : '',
            'concentration_id' => trim((string) ($query['concentration_id'] ?? '')),
            'page'             => max(1, (int) ($query['page'] ?? 1)),
        ];
    }

    private function concentrationOptions(): array
    {
        return CoreConcentration::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'alias'])
            ->map(fn($c) => [
                'value' => (string) $c->id,
                'label' => $c->alias ? "{$c->name} ({$c->alias})" : (string) $c->name,
            ])
            ->prepend(['value' => '', 'label' => 'Semua Konsentrasi Keahlian'])
            ->values()
            ->all();
    }
}

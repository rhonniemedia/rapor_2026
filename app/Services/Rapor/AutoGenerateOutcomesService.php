<?php

namespace App\Services\Rapor;

use App\Models\ClassGroup;
use App\Models\CoreSemester;
use App\Models\Rapor\Cocurricular;
use App\Models\Rapor\CocurricularOutcome;
use App\Models\Rapor\Extracurricular;
use App\Models\Rapor\ExtracurricularMember;
use App\Models\Rapor\ExtracurricularOutcome;
use App\Models\Rapor\GradeOutcome;
use App\Models\Rapor\Score;
use App\Models\Rapor\Subject;
use App\Models\Student;
use App\Services\AcademicPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AutoGenerateOutcomesService
{
    public function __construct(
        protected AcademicPeriod $academicPeriod,
    ) {}

    /**
     * Jalankan auto-generate capaian untuk seluruh modul pada semester aktif.
     *
     * @return array{semester: ?string, grades: int, cocurricular: int, extracurricular: int}
     */
    public function runForActiveSemester(): array
    {
        $semester = $this->academicPeriod->active();

        if (! $semester) {
            return [
                'semester'        => null,
                'grades'          => 0,
                'cocurricular'    => 0,
                'extracurricular' => 0,
            ];
        }

        return [
            'semester'        => $semester->name ?? $semester->code ?? $semester->id,
            'grades'          => $this->generateEmptyGradeOutcomes($semester),
            'cocurricular'    => $this->generateEmptyCocurricularOutcomes($semester),
            'extracurricular' => $this->generateEmptyExtracurricularDescriptions($semester),
        ];
    }

    /**
     * 1. Nilai Akhir (rapor_scores.competency_description)
     */
    public function generateEmptyGradeOutcomes(CoreSemester $semester): int
    {
        $classGroups = ClassGroup::query()
            ->where('semester_id', $semester->id)
            ->get();

        if ($classGroups->isEmpty()) {
            return 0;
        }

        // Ambil semua template nilai aktif pada semester ini, dikelompokkan per subject_id + grade_level
        $templatesByContext = GradeOutcome::query()
            ->where('semester_id', $semester->id)
            ->where('is_active', true)
            ->orderByRaw("FIELD(predicate, 'A', 'B', 'C', 'D')")
            ->get()
            ->groupBy(fn(GradeOutcome $t) => "{$t->subject_id}|{$t->grade_level}");

        if ($templatesByContext->isEmpty()) {
            return 0;
        }

        // Ambil seluruh score pada semester aktif yang nilainya ada, tapi competency_description kosong
        $emptyScores = Score::query()
            ->where('semester_id', $semester->id)
            ->whereNotNull('score')
            ->where(function (Builder $q) {
                $q->whereNull('competency_description')
                    ->orWhere('competency_description', '');
            })
            ->get();

        if ($emptyScores->isEmpty()) {
            return 0;
        }

        $subjectsById = Subject::query()
            ->whereIn('id', $emptyScores->pluck('subject_id')->unique())
            ->get()
            ->keyBy('id');

        $scoresByStudent = $emptyScores->groupBy('student_id');
        $updatedCount = 0;

        foreach ($classGroups as $classGroup) {
            $gradeLevel = (string) $classGroup->grade_level;

            // Anggota aktif rombel (mengikuti aturan tunggal ClassGroup::activeClassGroupStudents)
            $activeStudents = $classGroup->activeClassGroupStudents()
                ->with('student.vault')
                ->get()
                ->pluck('student')
                ->filter()
                ->values();

            if ($activeStudents->isEmpty()) {
                continue;
            }

            $studentScores = $activeStudents
                ->flatMap(fn(Student $s) => $scoresByStudent->get($s->id, collect()));

            if ($studentScores->isEmpty()) {
                continue;
            }

            $studentsById = $activeStudents->keyBy('id');

            DB::transaction(function () use ($studentScores, $studentsById, $subjectsById, $templatesByContext, $gradeLevel, &$updatedCount) {
                foreach ($studentScores as $scoreRecord) {
                    $subject = $subjectsById->get($scoreRecord->subject_id);
                    $student = $studentsById->get($scoreRecord->student_id);

                    if (! $subject || ! $student) {
                        continue;
                    }

                    // Validasi kesesuaian agama untuk mapel agama (sama seperti controller)
                    if ($subject->is_religion_subject && filled($subject->religion)) {
                        $targetReligion = mb_strtolower(trim((string) $subject->religion));
                        $vaultReligion = mb_strtolower(trim((string) ($student->vault?->religion_encrypted ?? '')));

                        if ($vaultReligion === '' || $vaultReligion !== $targetReligion) {
                            continue;
                        }
                    }

                    $templates = $templatesByContext->get("{$subject->id}|{$gradeLevel}");
                    if (! $templates || $templates->isEmpty()) {
                        continue;
                    }

                    $matched = $this->matchGradeTemplate((float) $scoreRecord->score, $templates);
                    if (! $matched || blank($matched->description)) {
                        continue;
                    }

                    $scoreRecord->update([
                        'predicate'              => $matched->predicate,
                        'competency_description' => $matched->description,
                    ]);

                    $updatedCount++;
                }
            });
        }

        return $updatedCount;
    }

    /**
     * 2. Kokurikuler (rapor_cocurriculars.achievement)
     */
    public function generateEmptyCocurricularOutcomes(CoreSemester $semester): int
    {
        $classGroups = ClassGroup::query()
            ->where('semester_id', $semester->id)
            ->get()
            ->keyBy('id');

        if ($classGroups->isEmpty()) {
            return 0;
        }

        // Gabungkan deskripsi subdimensi per grade_level + predicate
        $templatesByGradeAndPredicate = CocurricularOutcome::query()
            ->where('semester_id', $semester->id)
            ->where('is_active', true)
            ->orderBy('subdimension')
            ->orderByRaw("FIELD(predicate, 'A', 'B', 'C')")
            ->get()
            ->groupBy('grade_level')
            ->map(function (Collection $byGrade) {
                return $byGrade->groupBy('predicate')
                    ->map(fn(Collection $items) => $items->pluck('description')->filter()->unique()->implode(' '));
            });

        if ($templatesByGradeAndPredicate->isEmpty()) {
            return 0;
        }

        $emptyRecords = Cocurricular::query()
            ->whereIn('class_group_id', $classGroups->keys())
            ->whereNotNull('predicate')
            ->where(function (Builder $q) {
                $q->whereNull('achievement')
                    ->orWhere('achievement', '');
            })
            ->get();

        if ($emptyRecords->isEmpty()) {
            return 0;
        }

        $updatedCount = 0;

        foreach ($emptyRecords->groupBy('class_group_id') as $classGroupId => $records) {
            $classGroup = $classGroups->get($classGroupId);
            if (! $classGroup) {
                continue;
            }

            $descriptionsByPredicate = $templatesByGradeAndPredicate->get((string) $classGroup->grade_level);
            if (! $descriptionsByPredicate || $descriptionsByPredicate->isEmpty()) {
                continue;
            }

            $activeStudentIds = $classGroup->activeClassGroupStudents()
                ->pluck('student_id')
                ->flip();

            DB::transaction(function () use ($records, $activeStudentIds, $descriptionsByPredicate, &$updatedCount) {
                foreach ($records as $record) {
                    if (! $activeStudentIds->has($record->student_id)) {
                        continue;
                    }

                    $description = $descriptionsByPredicate->get($record->predicate);
                    if (blank($description)) {
                        continue;
                    }

                    $record->update([
                        'achievement' => $description,
                    ]);

                    $updatedCount++;
                }
            });
        }

        return $updatedCount;
    }

    /**
     * 3. Ekstrakurikuler (rapor_extracurricular_members.description)
     */
    public function generateEmptyExtracurricularDescriptions(CoreSemester $semester): int
    {
        $activeStudentIds = ClassGroup::query()
            ->where('semester_id', $semester->id)
            ->with('activeClassGroupStudents:id,class_group_id,student_id')
            ->get()
            ->flatMap(fn(ClassGroup $cg) => $cg->activeClassGroupStudents->pluck('student_id'))
            ->unique()
            ->flip();

        if ($activeStudentIds->isEmpty()) {
            return 0;
        }

        $emptyMembers = ExtracurricularMember::query()
            ->where('semester_id', $semester->id)
            ->whereNotNull('score')
            ->where(function (Builder $q) {
                $q->whereNull('description')
                    ->orWhere('description', '');
            })
            ->get();

        if ($emptyMembers->isEmpty()) {
            return 0;
        }

        $extracurriculars = Extracurricular::query()
            ->where('status', Extracurricular::STATUS_ACTIVE)
            ->whereIn('id', $emptyMembers->pluck('extracurricular_id')->unique())
            ->get()
            ->keyBy('id');

        if ($extracurriculars->isEmpty()) {
            return 0;
        }

        // Ambil semua template ekskul aktif (spesifik ekskul + umum extracurricular_id IS NULL)
        $allTemplates = ExtracurricularOutcome::query()
            ->where('semester_id', $semester->id)
            ->where('is_active', true)
            ->where(function (Builder $q) use ($extracurriculars) {
                $q->whereIn('extracurricular_id', $extracurriculars->keys())
                    ->orWhereNull('extracurricular_id');
            })
            ->orderByRaw('CASE WHEN extracurricular_id IS NULL THEN 1 ELSE 0 END')
            ->orderByRaw("FIELD(predicate, 'A', 'B', 'C', 'D')")
            ->get();

        if ($allTemplates->isEmpty()) {
            return 0;
        }

        $updatedCount = 0;

        foreach ($emptyMembers->groupBy('extracurricular_id') as $extracurricularId => $members) {
            $extracurricular = $extracurriculars->get($extracurricularId);
            if (! $extracurricular) {
                continue;
            }

            // Prioritaskan template khusus ekskul ini, fallback ke template umum (extracurricular_id null)
            $templates = $allTemplates
                ->filter(fn(ExtracurricularOutcome $t) => $t->extracurricular_id === $extracurricularId || $t->extracurricular_id === null)
                ->unique('predicate');

            if ($templates->isEmpty()) {
                continue;
            }

            $descriptionsByPredicate = $templates->mapWithKeys(function (ExtracurricularOutcome $tpl) use ($extracurricular) {
                $desc = (string) $tpl->description;
                if ($tpl->use_placeholder) {
                    $desc = str_replace(
                        ['{ekskul}', '{extracurricular}', ':ekskul'],
                        $extracurricular->name,
                        $desc
                    );
                }

                return [$tpl->predicate => trim($desc)];
            });

            DB::transaction(function () use ($members, $activeStudentIds, $descriptionsByPredicate, &$updatedCount) {
                foreach ($members as $member) {
                    if (! $activeStudentIds->has($member->student_id)) {
                        continue;
                    }

                    $description = $descriptionsByPredicate->get($member->score);
                    if (blank($description)) {
                        continue;
                    }

                    $member->update([
                        'description' => $description,
                    ]);

                    $updatedCount++;
                }
            });
        }

        return $updatedCount;
    }

    protected function matchGradeTemplate(float $score, Collection $templates): ?GradeOutcome
    {
        $rounded = (int) round($score);

        return $templates->first(
            fn(GradeOutcome $t) => $rounded >= $t->min_range && $rounded <= $t->max_range
        ) ?? $templates->first(
            fn(GradeOutcome $t) => $score >= $t->min_range && $score <= $t->max_range
        );
    }
}

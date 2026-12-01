<?php

namespace App\Http\Controllers\Classes\Classes;

use App\Http\Controllers\Controller;
use App\Models\ClassGroup;
use Illuminate\Http\Request;

class ClassGroupStudentController extends Controller
{
    private const VIEW = 'pages.classes.classes.show';
    private const PER_PAGE = 10;

    public function index(Request $request, ClassGroup $classGroup)
    {
        $filters = self::filters($request->query());

        $students = $classGroup->paginateActiveStudents(
            $filters['search'],
            $filters['page'],
            self::PER_PAGE,
            route('classes.classes.show', $classGroup->id),
            array_filter([
                'student_search' => $filters['search'],
                'teacher_search' => trim((string) $request->query('teacher_search', '')),
            ])
        );

        return view(self::VIEW . '.partials._student', [
            'classGroup'     => $classGroup,
            'students'       => $students,
            'studentListUrl' => $students->url($students->currentPage()),
        ]);
    }

    public static function filters(array $query): array
    {
        return [
            'search' => trim((string) ($query['student_search'] ?? '')),
            'page'   => max(1, (int) ($query['student_page'] ?? 1)),
        ];
    }

    public static function perPage(): int
    {
        return self::PER_PAGE;
    }
}

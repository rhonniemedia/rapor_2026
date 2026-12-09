<?php

use App\Http\Controllers\Academics\Extracurriculars\ExtracurricularController;
use App\Http\Controllers\Academics\Outcomes\CocurricularOutcomeController;
use App\Http\Controllers\Academics\Outcomes\ExtracurricularOutcomeController;
use App\Http\Controllers\Academics\Outcomes\OutcomeController;
use App\Http\Controllers\Academics\Relations\CurriculumController;
use App\Http\Controllers\Academics\Subjects\CurriculumSubjectController;
use App\Http\Controllers\Academics\Subjects\SubjectController;
use App\Http\Controllers\Academics\Subjects\SubjectGroupController;
use App\Http\Controllers\Assessment\Activities\ExtracurricularAssessmentController;
use App\Http\Controllers\Assessment\Attendance\AttendanceAssessmentController;
use App\Http\Controllers\Assessment\Cocurricular\CocurricularAssessmentController;
use App\Http\Controllers\Assessment\Grades\GradeAssessmentController;
use App\Http\Controllers\Assessment\Remarks\HomeroomNoteAssessmentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Classes\Classes\ClassGroupController;
use App\Http\Controllers\Classes\Classes\ClassGroupStudentController;
use App\Http\Controllers\Classes\Classes\ClassGroupTeacherController;
use App\Http\Controllers\Classes\Classes\StudentProfileController;
use App\Http\Controllers\Classes\Teachers\ReligionTeacherController;
use App\Http\Controllers\Home\HomeController;
use App\Http\Controllers\Homeroom\HomeroomStudentController;
use App\Http\Controllers\Reports\Printing\ReportCardController;
use App\Http\Controllers\Reports\Results\LegerController;
use App\Http\Controllers\Reports\Settings\ReportSettingController;
use App\Http\Controllers\Settings\AcademicPeriodController;
use App\Http\Controllers\Teaching\TeachingClassController;
use App\Http\Controllers\Users\Profile\ProfileController;
use App\Http\Controllers\Users\Users\UserController;
use App\Http\Middleware\AuthorizeAppAccess;
use App\Http\Middleware\ShareAcademicPeriod;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Publik / Auth
|--------------------------------------------------------------------------
*/

Route::get('/', fn() => redirect()->route('home'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'authenticate']);
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Halaman aplikasi
|--------------------------------------------------------------------------
| Semua route di bawah butuh: login + punya role aplikasi ini + konteks semester.
| Dibagi tiga bagian:
|   A. Umum         : semua user yang punya akses aplikasi.
|   B. Khusus admin : gate manage-rapor (superadmin dan admin).
|   C. Area kerja   : gate use-rapor (admin, wali kelas, dan guru). Pembatasan ke data
|                     milik sendiri dilakukan di controller / Policy.
*/

Route::middleware(['auth', AuthorizeAppAccess::class, ShareAcademicPeriod::class])->group(function () {

    /*
    |----------------------------------------------------------------------
    | A. UMUM
    |----------------------------------------------------------------------
    */

    Route::get('/home', [HomeController::class, 'index'])->name('home');

    // Semester yang sedang dilihat (topbar picker). Hanya session.
    Route::controller(AcademicPeriodController::class)->prefix('academic-period')->name('academic-period.')->group(function () {
        Route::post('/', 'update')->name('update');
        Route::post('/reset', 'reset')->name('reset');
    });

    // Profil Saya (users.profile.*)
    Route::prefix('users/profile')->name('users.profile.')->controller(ProfileController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/password', 'editPassword')->name('edit-password');
        Route::put('/password', 'updatePassword')->name('update-password');
    });

    /*
    |----------------------------------------------------------------------
    | B. KHUSUS ADMIN (superadmin dan admin)
    |----------------------------------------------------------------------
    | Master Akademik, Rombongan Belajar, dan Konfigurasi Rapor.
    */
    Route::middleware('can:manage-rapor')->group(function () {

        // Kurikulum (nama route tetap `rapor.curricula.*` agar view lama tidak rusak)
        Route::prefix('academics/curriculum')->name('rapor.curricula.')->controller(CurriculumController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{curriculum}/edit', 'edit')->name('edit');
            Route::put('/{curriculum}', 'update')->name('update');
            Route::get('/{curriculum}/delete', 'confirmDelete')->name('confirm-delete');
            Route::delete('/{curriculum}', 'destroy')->name('destroy');
        });

        Route::prefix('academics')->name('academics.')->group(function () {

            // Mata pelajaran
            // Sub-resource didaftarkan lebih dulu agar tidak tertimpa wildcard /subjects/{subject}.
            Route::prefix('subjects')->name('subjects.')->group(function () {

                Route::controller(SubjectGroupController::class)->prefix('groups')->name('groups.')->group(function () {
                    Route::get('/create', 'create')->name('create');
                    Route::post('/', 'store')->name('store');
                    Route::get('/{group}/edit', 'edit')->name('edit');
                    Route::put('/{group}', 'update')->name('update');
                    Route::get('/{group}/delete', 'confirmDelete')->name('confirm-delete');
                    Route::delete('/{group}', 'destroy')->name('destroy');
                });

                Route::controller(CurriculumSubjectController::class)->prefix('curriculum-subjects')->name('curriculum-subjects.')->group(function () {
                    Route::get('/create', 'create')->name('create');
                    Route::post('/', 'store')->name('store');
                    Route::get('/{curriculumSubject}/edit', 'edit')->name('edit');
                    Route::put('/{curriculumSubject}', 'update')->name('update');
                    Route::get('/{curriculumSubject}/delete', 'confirmDelete')->name('confirm-delete');
                    Route::delete('/{curriculumSubject}', 'destroy')->name('destroy');
                });

                Route::controller(SubjectController::class)->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::get('/create', 'create')->name('create');
                    Route::post('/', 'store')->name('store');
                    Route::get('/{subject}/edit', 'edit')->name('edit');
                    Route::put('/{subject}', 'update')->name('update');
                    Route::patch('/{subject}/status', 'toggleStatus')->name('toggle-status');
                    Route::get('/{subject}/delete', 'confirmDelete')->name('confirm-delete');
                    Route::delete('/{subject}', 'destroy')->name('destroy');
                });
            });

            // Ekstrakurikuler
            Route::prefix('extracurriculars')->name('extracurriculars.')->controller(ExtracurricularController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{extracurricular}/edit', 'edit')->name('edit');
                Route::put('/{extracurricular}', 'update')->name('update');
                Route::patch('/{extracurricular}/status', 'toggleStatus')->name('toggle-status');
                Route::get('/{extracurricular}/delete', 'confirmDelete')->name('confirm-delete');
                Route::delete('/{extracurricular}', 'destroy')->name('destroy');
            });

            // Capaian (outcomes)
            Route::prefix('outcomes')->name('outcomes.')->group(function () {
                Route::get('/', [OutcomeController::class, 'index'])->name('index');

                Route::prefix('grades')->name('grades.')->controller(OutcomeController::class)->group(function () {
                    Route::get('/create', 'createGrade')->name('create');
                    Route::post('/', 'storeGrade')->name('store');
                    Route::get('/{gradeOutcome}/edit', 'editGrade')->name('edit');
                    Route::put('/{gradeOutcome}', 'updateGrade')->name('update');
                    Route::get('/{gradeOutcome}/delete', 'confirmDeleteGrade')->name('confirm-delete');
                    Route::delete('/{gradeOutcome}', 'destroyGrade')->name('destroy');
                });

                Route::prefix('cocurriculars')->name('cocurriculars.')->controller(CocurricularOutcomeController::class)->group(function () {
                    Route::get('/create', 'create')->name('create');
                    Route::post('/', 'store')->name('store');
                    Route::get('/{cocurricularOutcome}/edit', 'edit')->name('edit');
                    Route::put('/{cocurricularOutcome}', 'update')->name('update');
                    Route::get('/{cocurricularOutcome}/delete', 'confirmDelete')->name('confirm-delete');
                    Route::delete('/{cocurricularOutcome}', 'destroy')->name('destroy');
                });

                Route::prefix('extracurriculars')->name('extracurriculars.')->controller(ExtracurricularOutcomeController::class)->group(function () {
                    Route::get('/create', 'create')->name('create');
                    Route::post('/', 'store')->name('store');
                    Route::get('/{extracurricularOutcome}/edit', 'edit')->name('edit');
                    Route::put('/{extracurricularOutcome}', 'update')->name('update');
                    Route::get('/{extracurricularOutcome}/delete', 'confirmDelete')->name('confirm-delete');
                    Route::delete('/{extracurricularOutcome}', 'destroy')->name('destroy');
                });
            });
        });

        /*
        |----------------------------------------------------------------------
        | Rombongan Belajar & Pendidik (classes.*)
        |----------------------------------------------------------------------
        */
        Route::prefix('classes')->name('classes.')->group(function () {

            // 1. Sub-menu: Daftar Rombongan Belajar (classes.classes.*)
            Route::prefix('classes')->name('classes.')->group(function () {
                Route::get('/', [ClassGroupController::class, 'index'])->name('index');
                Route::get('/{classGroup}', [ClassGroupController::class, 'show'])->name('show');

                // Tab 1: Peserta Didik Aktif
                Route::get('/{classGroup}/students', [ClassGroupStudentController::class, 'index'])->name('students.index');

                // Tab 2: Penugasan Guru Mengajar
                Route::prefix('{classGroup}/teachers')->name('teachers.')->controller(ClassGroupTeacherController::class)->group(function () {
                    Route::get('/create', 'create')->name('create');
                    Route::post('/', 'store')->name('store');
                    Route::get('/{teachingAssignment}/edit', 'edit')->name('edit');
                    Route::put('/{teachingAssignment}', 'update')->name('update');
                    Route::get('/{teachingAssignment}/delete', 'confirmDelete')->name('confirm-delete');
                    Route::delete('/{teachingAssignment}', 'destroy')->name('destroy');
                });
            });

            // 2. Sub-menu: Daftar Pendidik / Penetapan Guru Agama (classes.teachers.*)
            Route::prefix('teachers')->name('teachers.')->controller(ReligionTeacherController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::patch('/{staff}/toggle-religion', 'toggleReligion')->name('toggle-religion');
                Route::get('/{religionTeacher}/delete', 'confirmDelete')->name('confirm-delete');
                Route::delete('/{religionTeacher}', 'destroy')->name('destroy');
            });
        });

        /*
        |----------------------------------------------------------------------
        | Konfigurasi Rapor (per semester)
        |----------------------------------------------------------------------
        */
        Route::prefix('reports/settings')->name('reports.settings.')->controller(ReportSettingController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{setting}/edit', 'edit')->name('edit');
            Route::put('/{setting}', 'update')->name('update');
            Route::get('/{setting}/delete', 'confirmDelete')->name('confirm-delete');
            Route::delete('/{setting}', 'destroy')->name('destroy');
        });

        /*
        |----------------------------------------------------------------------
        | Pengguna (users.*)
        |----------------------------------------------------------------------
        */
        Route::prefix('users')->name('users.')->group(function () {

            // Daftar Pengguna (users.users.*)
            Route::prefix('users')->name('users.')->controller(UserController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');

                Route::get('/{user}/edit', 'edit')->name('edit');
                Route::put('/{user}', 'update')->name('update');

                Route::get('/{user}/role', 'editRole')->name('edit-role');
                Route::put('/{user}/role', 'updateRole')->name('edit-role.update');

                Route::get('/{user}/password', 'editPassword')->name('edit-password');
                Route::put('/{user}/password', 'updatePassword')->name('edit-password.update');

                Route::get('/{user}/revoke', 'confirmRevoke')->name('confirm-revoke');
                Route::delete('/{user}/access', 'revokeAccess')->name('revoke-access');

                Route::get('/{user}/unblock', 'confirmUnblock')->name('confirm-unblock');
                Route::patch('/{user}/unblock', 'unblock')->name('unblock');
            });
        });
    });

    /*
    |----------------------------------------------------------------------
    | C. AREA KERJA (admin, wali kelas)
    |----------------------------------------------------------------------
    | Admin melihat semua rombel; wali kelas hanya rombel perwaliannya
    | (difilter di controller lewat RaporAccess / Policy).
    */
    Route::middleware('can:use-rapor')->group(function () {

        // Data peserta didik: detail, data pribadi, orang tua/wali (modal HTMX).
        // Hak per siswa dicek di controller lewat StudentPolicy (admin semua, wali kelas hanya rombelnya).
        Route::prefix('students/{student}')->name('students.')->controller(StudentProfileController::class)->group(function () {
            Route::get('/', 'show')->name('show');
            Route::get('/personal/edit', 'editPersonal')->name('personal.edit');
            Route::put('/personal', 'updatePersonal')->name('personal.update');

            Route::get('/guardians', 'guardians')->name('guardians.index');
            Route::put('/guardians', 'saveGuardians')->name('guardians.update');
            Route::delete('/guardians/{guardian}', 'destroyGuardian')->name('guardians.destroy');
        });

        // Kelas Ajar > Rombongan Belajar (guru mapel dan wali kelas: rombel yang diajar + input nilai akhir)
        Route::prefix('teaching/classes')->name('teaching.classes.')->controller(TeachingClassController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{teachingAssignment}', 'show')->name('show');
        });

        // Kelas Binaan > Data Pelajar
        Route::prefix('homeroom/students')->name('homeroom.students.')->controller(HomeroomStudentController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            // Aksi lain (detail, edit data pribadi, data orang tua) ditambahkan di sini nanti.
        });

        Route::prefix('assessment')->name('assessment.')->group(function () {
            Route::prefix('grades')->name('grades.')->controller(GradeAssessmentController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/save', 'save')->name('save');
                Route::post('/generate-outcomes', 'generateOutcomes')->name('generate-outcomes');
                Route::get('/{score}/confirm-delete', 'confirmDelete')->name('confirm-delete');
                Route::delete('/{score}', 'destroy')->name('destroy');
            });

            Route::prefix('cocurricular')->name('cocurricular.')->controller(CocurricularAssessmentController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/save', 'save')->name('save');
                Route::post('/generate-outcomes', 'generateOutcomes')->name('generate-outcomes');
                Route::get('/{cocurricular}/confirm-delete', 'confirmDelete')->name('confirm-delete');
                Route::delete('/{cocurricular}', 'destroy')->name('destroy');
            });

            Route::prefix('attendance')->name('attendance.')->controller(AttendanceAssessmentController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/save', 'save')->name('save');
                Route::get('/{attendance}/confirm-delete', 'confirmDelete')->name('confirm-delete');
                Route::delete('/{attendance}', 'destroy')->name('destroy');
            });

            Route::prefix('remarks')->name('remarks.')->controller(HomeroomNoteAssessmentController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/save', 'save')->name('save');
                Route::get('/{homeroomNote}/confirm-delete', 'confirmDelete')->name('confirm-delete');
                Route::delete('/{homeroomNote}', 'destroy')->name('destroy');
            });

            Route::prefix('activities')->name('activities.')->controller(ExtracurricularAssessmentController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/save', 'save')->name('save');
                Route::post('/generate-descriptions', 'generateDescriptions')->name('generate-descriptions');
                Route::get('/{member}/confirm-delete', 'confirmDelete')->name('confirm-delete');
                Route::delete('/{member}', 'destroy')->name('destroy');
            });
        });

        // Finalisasi: daftar nilai (leger) dan cetak rapor
        Route::prefix('reports')->name('reports.')->group(function () {

            // Daftar nilai / leger
            Route::prefix('results')->name('results.')->controller(LegerController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/{classGroup}/pdf', 'pdf')->name('pdf');
            });

            // Cetak rapor (biodata dan nilai per siswa)
            Route::prefix('printing')->name('printing.')->controller(ReportCardController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/{classGroup}/{studentId}/pdf', 'pdf')->name('pdf');
            });
        });
    });
});

<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MigrateRaporDataCommand extends Command
{
    protected $signature = 'rapor:migrate-to-myapps 
                            {--step=all : Langkah spesifik (lookup, master, template, transaction, all)}
                            {--dry-run : Simulasi migrasi tanpa menyimpan perubahan}';

    protected $description = 'Migrasi data rapor dari database rapor lama ke skema my-apps secara idempoten';

    protected $src;
    protected $dst;
    protected ?Encrypter $legacyEncrypter = null;
    protected array $memoryMap = [];
    protected array $unmatchedLogs = [];

    public function handle(): int
    {
        $this->src = DB::connection('mysql_rapor');
        $this->dst = DB::connection('mysql');
        $step = $this->option('step');
        $isDryRun = (bool) $this->option('dry-run');

        $this->initLegacyEncrypter();

        if ($isDryRun) {
            $this->warn('MODE DRY-RUN AKTIF: Semua transaksi akan di-rollback di akhir.');
        }

        $this->loadExistingMaps();

        try {
            if ($isDryRun) {
                $this->dst->beginTransaction();
            }

            if (in_array($step, ['all', 'lookup'])) {
                $this->info('--- Tahap 1: Lookup Data Basic (Semester, Staf, Siswa, Rombel) ---');
                $this->mapBasicEntities();
            }

            if (in_array($step, ['all', 'master'])) {
                $this->info('--- Tahap 2: Migrasi Master Kurikulum, Mapel, Ekskul & Pengajar ---');
                $this->migrateMasters();
            }

            if (in_array($step, ['all', 'template'])) {
                $this->info('--- Tahap 3: Migrasi Pengaturan & Template Capaian ---');
                $this->migrateSettingsAndTemplates();
            }

            if (in_array($step, ['all', 'transaction'])) {
                $this->info('--- Tahap 4: Migrasi Transaksi Nilai, Kehadiran, Catatan & Ekskul ---');
                $this->migrateTransactions();
            }

            if ($isDryRun) {
                $this->dst->rollBack();
                $this->warn('Dry-run selesai. Database di-rollback.');
            } else {
                $this->info('Migrasi selesai sepenuhnya!');
            }

            $this->flushUnmatchedLogs();
            return self::SUCCESS;
        } catch (\Throwable $e) {
            if ($this->dst->transactionLevel() > 0) {
                $this->dst->rollBack();
            }
            $this->error('Migrasi gagal: ' . $e->getMessage());
            Log::error('Rapor Migration Error', ['exception' => $e]);
            return self::FAILURE;
        }
    }

    /**
     * Inisialisasi Encrypter dengan RAPOR_LEGACY_APP_KEY untuk mendekripsi data dari DB rapor lama
     */
    protected function initLegacyEncrypter(): void
    {
        $rawKey = config('database.rapor_legacy_app_key');
        if (empty($rawKey)) {
            $this->warn('RAPOR_LEGACY_APP_KEY kosong. Dekripsi kolom terenkripsi akan dilewati.');
            return;
        }

        if (Str::startsWith($rawKey, 'base64:')) {
            $rawKey = base64_decode(substr($rawKey, 7));
        }

        $this->legacyEncrypter = new Encrypter($rawKey, config('app.cipher', 'AES-256-CBC'));
    }

    /**
     * Dekripsi nilai string terenkripsi dari database rapor lama
     */
    protected function decryptLegacy(?string $encryptedValue): ?string
    {
        if (empty($encryptedValue)) {
            return null;
        }

        if (!$this->legacyEncrypter) {
            throw new \RuntimeException('RAPOR_LEGACY_APP_KEY belum diatur di .env untuk mendekripsi data lama.');
        }

        try {
            return $this->legacyEncrypter->decryptString($encryptedValue);
        } catch (\Throwable $e) {
            return $this->legacyEncrypter->decrypt($encryptedValue);
        }
    }

    /**
     * Muat seluruh isi rapor_migration_maps ke memori agar lookup O(1)
     */
    protected function loadExistingMaps(): void
    {
        $rows = $this->dst->table('rapor_migration_maps')->get();
        foreach ($rows as $row) {
            $this->memoryMap[$row->table_name][$row->old_id] = $row->new_id;
        }
        $this->line('Cache peta dimuat: ' . $rows->count() . ' entri.');
    }

    /**
     * Helper inti: Ambil new_id dari cache/DB, atau jalankan resolver jika belum ada.
     * Catatan: old_id harus selalu UUID 36 karakter; konteks tambahan disimpan di $tableName (maks 100 char).
     */
    protected function resolveMap(string $tableName, ?string $oldId, ?callable $resolver = null, ?string $note = null): ?string
    {
        if (empty($oldId)) {
            return null;
        }

        if (isset($this->memoryMap[$tableName][$oldId])) {
            return $this->memoryMap[$tableName][$oldId];
        }

        if (!$resolver) {
            return null;
        }

        $newId = $resolver($oldId);

        $this->dst->table('rapor_migration_maps')->updateOrInsert(
            ['table_name' => $tableName, 'old_id' => $oldId],
            [
                'new_id' => $newId,
                'note' => $newId ? Str::limit((string) $note, 250) : Str::limit($note ?? 'Unmatched during lookup', 250),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $this->memoryMap[$tableName][$oldId] = $newId;

        if (!$newId) {
            $this->unmatchedLogs[] = "[{$tableName}] old_id={$oldId} tidak ditemukan di my-apps ({$note})";
        }

        return $newId;
    }

    /**
     * TAHAP 1: Mencocokkan data master yang sudah ada di my-apps
     */
    protected function mapBasicEntities(): void
    {
        // 1. Tahun Ajaran & Semester
        $semesters = $this->src->table('tahun_ajaran_semesters as tas')
            ->join('tahun_ajarans as ta', 'tas.tahun_ajaran_id', '=', 'ta.id')
            ->join('semesters as s', 'tas.semester_id', '=', 's.id')
            ->select('tas.id', 'ta.id as old_ta_id', 'ta.nama as ta_nama', 's.nama as sem_nama', 's.urutan')
            ->get();

        foreach ($semesters as $sem) {
            $newAyId = $this->resolveMap('core_academic_years', $sem->old_ta_id, function () use ($sem) {
                return $this->dst->table('core_academic_years')
                    ->where('name', trim($sem->ta_nama))
                    ->value('id');
            }, $sem->ta_nama);

            $this->resolveMap('core_semesters', $sem->id, function () use ($sem, $newAyId) {
                if (!$newAyId) return null;
                $type = ($sem->urutan == 1 || stripos($sem->sem_nama, 'ganjil') !== false) ? 'odd' : 'even';
                return $this->dst->table('core_semesters')
                    ->where('academic_year_id', $newAyId)
                    ->where('type', $type)
                    ->value('id');
            }, "{$sem->ta_nama} - {$sem->sem_nama}");
        }

        // 2. Guru / Staf (rapor.users -> my-apps.staff_data & my-apps.users)
        $this->src->table('users')->orderBy('id')->chunk(200, function ($users) {
            foreach ($users as $user) {
                $staffId = $this->resolveMap('staff_data', $user->id, function () use ($user) {
                    $query = $this->dst->table('staff_data_vault');
                    if (!empty($user->nip_hash)) {
                        $found = (clone $query)->where('nip_hash', $user->nip_hash)->value('staff_id');
                        if ($found) return $found;
                    }
                    if (!empty($user->email_hash)) {
                        $found = (clone $query)->where('email_hash', $user->email_hash)->value('staff_id');
                        if ($found) return $found;
                    }
                    if ($this->legacyEncrypter && !empty($user->nip)) {
                        $plainNip = trim((string) $this->decryptLegacy($user->nip));
                        if ($plainNip !== '') {
                            $found = (clone $query)->where('nip_hash', hash('sha256', $plainNip))->value('staff_id');
                            if ($found) return $found;
                        }
                    }
                    return $this->dst->table('staff_data')->where('slug', $user->slug)->value('id');
                }, $user->name);

                if ($staffId) {
                    $this->resolveMap('app_users', $user->id, function () use ($staffId) {
                        return $this->dst->table('users')->where('staff_id', $staffId)->value('id');
                    }, $user->name);
                }
            }
        });

        // 3. Siswa (rapor.pelajars -> my-apps.acd_students)
        $this->src->table('pelajars')->orderBy('id')->chunk(500, function ($students) {
            foreach ($students as $student) {
                $this->resolveMap('acd_students', $student->id, function () use ($student) {
                    if (!empty($student->nisn_hash)) {
                        $found = $this->dst->table('acd_students_vault')
                            ->where('nisn_hash', $student->nisn_hash)
                            ->value('student_id');
                        if ($found) return $found;
                    }
                    if ($this->legacyEncrypter && !empty($student->nisn)) {
                        $plainNisn = trim((string) $this->decryptLegacy($student->nisn));
                        if ($plainNisn !== '') {
                            $found = $this->dst->table('acd_students_vault')
                                ->where('nisn_hash', hash('sha256', $plainNisn))
                                ->value('student_id');
                            if ($found) return $found;
                        }
                    }
                    if (!empty($student->nomor_induk)) {
                        return $this->dst->table('acd_students')
                            ->where('nis', trim($student->nomor_induk))
                            ->value('id');
                    }
                    return null;
                }, $student->nama_lengkap);
            }
        });

        // 4. Rombel (table_name = "acd_class_groups:{old_tas_id}", old_id = "{old_rombel_id}")
        $rombels = $this->src->table('rombels')->get();
        $tasList = $this->src->table('tahun_ajaran_semesters')->get()->groupBy('tahun_ajaran_id');

        foreach ($rombels as $rombel) {
            $semestersInYear = $tasList->get($rombel->tahun_ajaran_id, collect());
            foreach ($semestersInYear as $tas) {
                $newSemId = $this->resolveMap('core_semesters', $tas->id);
                if (!$newSemId) continue;

                $mapGroup = "acd_class_groups:{$tas->id}";
                $this->resolveMap($mapGroup, $rombel->id, function () use ($rombel, $newSemId) {
                    return $this->dst->table('acd_class_groups')
                        ->where('semester_id', $newSemId)
                        ->where('grade_level', (string) $rombel->tingkat)
                        ->where('name', trim($rombel->nama))
                        ->value('id');
                }, "{$rombel->nama} (TAS: {$tas->id})");
            }
        }
    }

    /**
     * TAHAP 2: Migrasi Master Rapor (Kurikulum, Mapel, Pengajar, Guru Agama, Ekskul)
     */
    protected function migrateMasters(): void
    {
        $this->dst->transaction(function () {
            // 1. Kurikulum
            foreach ($this->src->table('kurikulums')->get() as $row) {
                $this->resolveMap('rapor_curricula', $row->id, function () use ($row) {
                    $existing = $this->dst->table('rapor_curricula')->where('code', $row->kode)->first();
                    if ($existing) return $existing->id;

                    $uuid = (string) Str::uuid();
                    $this->dst->table('rapor_curricula')->insert([
                        'id' => $uuid,
                        'name' => $row->nama,
                        'code' => $row->kode,
                        'description' => $row->deskripsi,
                        'status' => $row->status === 'aktif' ? 'active' : 'archived',
                        'created_at' => $row->created_at,
                        'updated_at' => $row->updated_at,
                    ]);
                    return $uuid;
                }, $row->nama);
            }

            // 2. Kelompok Mata Pelajaran
            foreach ($this->src->table('mata_pelajaran_kelompoks')->get() as $row) {
                $this->resolveMap('rapor_subject_groups', $row->id, function () use ($row) {
                    $existing = $this->dst->table('rapor_subject_groups')->where('code', $row->kode)->first();
                    if ($existing) return $existing->id;

                    $uuid = (string) Str::uuid();
                    $this->dst->table('rapor_subject_groups')->insert([
                        'id' => $uuid,
                        'name' => $row->nama,
                        'code' => $row->kode,
                        'created_at' => $row->created_at,
                        'updated_at' => $row->updated_at,
                    ]);
                    return $uuid;
                }, $row->nama);
            }

            // 3. Mata Pelajaran (dekripsi agama_terkait memakai RAPOR_LEGACY_APP_KEY)
            foreach ($this->src->table('mata_pelajarans')->get() as $row) {
                $this->resolveMap('rapor_subjects', $row->id, function () use ($row) {
                    $existing = $this->dst->table('rapor_subjects')->where('code', $row->kode)->first();
                    if ($existing) return $existing->id;

                    $plainReligion = $row->is_mapel_agama
                        ? $this->decryptLegacy($row->agama_terkait)
                        : null;

                    $uuid = (string) Str::uuid();
                    $this->dst->table('rapor_subjects')->insert([
                        'id' => $uuid,
                        'name' => $row->nama,
                        'code' => $row->kode,
                        'is_religion_subject' => $row->is_mapel_agama,
                        'religion' => $plainReligion,
                        'religion_hash' => $plainReligion ? hash('sha256', strtolower(trim($plainReligion))) : $row->agama_terkait_hash,
                        'status' => $row->status === 'aktif' ? 'active' : 'archived',
                        'created_at' => $row->created_at,
                        'updated_at' => $row->updated_at,
                    ]);
                    return $uuid;
                }, $row->nama);
            }

            // 4. Guru Agama (dekripsi dengan key lama, enkripsi ulang dengan APP_KEY my-apps)
            $religionTeachers = $this->src->table('users')->where('is_guru_agama', 1)->get();
            foreach ($religionTeachers as $rt) {
                $staffId = $this->resolveMap('staff_data', $rt->id);
                if (!$staffId) continue;

                $plainSpec = $this->decryptLegacy($rt->spesialisasi_agama);
                $this->dst->table('rapor_religion_teachers')->updateOrInsert(
                    ['staff_id' => $staffId],
                    [
                        'id' => (string) Str::uuid(),
                        'is_religion_teacher' => 1,
                        'specialization_encrypted' => $plainSpec ? Crypt::encryptString($plainSpec) : null,
                        'specialization_hash' => $plainSpec ? hash('sha256', strtolower(trim($plainSpec))) : $rt->spesialisasi_agama_hash,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }

            // 5. Pengajar Rombel (table_name = "rapor_teaching_assignments:{old_tas_id}", old_id = "{rp_id}")
            $tasByYear = $this->src->table('tahun_ajaran_semesters')->get()->groupBy('tahun_ajaran_id');
            $pengajars = $this->src->table('rombel_pengajars as rp')
                ->join('rombels as r', 'rp.rombel_id', '=', 'r.id')
                ->select('rp.*', 'r.tahun_ajaran_id')
                ->get();

            foreach ($pengajars as $rp) {
                $newSubjectId = $this->resolveMap('rapor_subjects', $rp->mata_pelajaran_id);
                $newStaffId = $this->resolveMap('staff_data', $rp->guru_id);
                if (!$newSubjectId) continue;

                foreach ($tasByYear->get($rp->tahun_ajaran_id, collect()) as $tas) {
                    $newCgId = $this->resolveMap("acd_class_groups:{$tas->id}", $rp->rombel_id);
                    if (!$newCgId) continue;

                    $mapGroup = "rapor_teaching_assignments:{$tas->id}";
                    $this->resolveMap($mapGroup, $rp->id, function () use ($newCgId, $newSubjectId, $newStaffId, $rp) {
                        $existing = $this->dst->table('rapor_teaching_assignments')
                            ->where('class_group_id', $newCgId)
                            ->where('subject_id', $newSubjectId)
                            ->first();
                        if ($existing) return $existing->id;

                        $uuid = (string) Str::uuid();
                        $this->dst->table('rapor_teaching_assignments')->insert([
                            'id' => $uuid,
                            'class_group_id' => $newCgId,
                            'subject_id' => $newSubjectId,
                            'staff_id' => $newStaffId,
                            'created_at' => $rp->created_at,
                            'updated_at' => $rp->updated_at,
                        ]);
                        return $uuid;
                    });
                }
            }

            // 6. Ekstrakurikuler & Pembina
            $allNewSemesters = $this->dst->table('core_semesters')->pluck('id');
            foreach ($this->src->table('ekstrakurikulers')->get() as $ekskul) {
                $newEkskulId = $this->resolveMap('rapor_extracurriculars', $ekskul->id, function () use ($ekskul) {
                    $existing = $this->dst->table('rapor_extracurriculars')->where('name', trim($ekskul->nama))->first();
                    if ($existing) return $existing->id;

                    $uuid = (string) Str::uuid();
                    $this->dst->table('rapor_extracurriculars')->insert([
                        'id' => $uuid,
                        'name' => trim($ekskul->nama),
                        'description' => $ekskul->deskripsi,
                        'status' => $ekskul->status === 'aktif' ? 'active' : 'archived',
                        'created_at' => $ekskul->created_at,
                        'updated_at' => $ekskul->updated_at,
                    ]);
                    return $uuid;
                }, $ekskul->nama);

                $supervisorStaffId = $this->resolveMap('staff_data', $ekskul->pembina_id);
                if ($newEkskulId && $supervisorStaffId) {
                    foreach ($allNewSemesters as $semId) {
                        $this->dst->table('rapor_extracurricular_supervisors')->updateOrInsert(
                            ['extracurricular_id' => $newEkskulId, 'semester_id' => $semId],
                            [
                                'id' => (string) Str::uuid(),
                                'staff_id' => $supervisorStaffId,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]
                        );
                    }
                }
            }
        });
    }

    /**
     * TAHAP 3: Pengaturan & Template Deskripsi Capaian
     */
    protected function migrateSettingsAndTemplates(): void
    {
        $this->dst->transaction(function () {
            // 1. Pengaturan Rapor
            foreach ($this->src->table('pengaturans')->get() as $row) {
                $semId = $this->resolveMap('core_semesters', $row->tahun_ajaran_semester_id);
                $hmStaffId = $this->resolveMap('staff_data', $row->kepala_sekolah_id);
                if (!$semId) continue;

                $this->dst->table('rapor_settings')->updateOrInsert(
                    ['semester_id' => $semId],
                    [
                        'id' => (string) Str::uuid(),
                        'headmaster_staff_id' => $hmStaffId,
                        'report_date' => $row->tanggal_rapor,
                        'display_config' => $row->konfigurasi_tampilan,
                        'created_at' => $row->created_at,
                        'updated_at' => $row->updated_at,
                    ]
                );
            }

            // 2. Template Nilai Capaian
            foreach ($this->src->table('template_nilai_capaians')->get() as $row) {
                $semId = $this->resolveMap('core_semesters', $row->tahun_ajaran_semester_id);
                $subId = $this->resolveMap('rapor_subjects', $row->mata_pelajaran_id);
                if (!$semId) continue;

                $this->dst->table('rapor_score_achievement_templates')->updateOrInsert(
                    [
                        'semester_id' => $semId,
                        'subject_id' => $subId,
                        'grade_level' => $row->tingkat,
                        'min_range' => $row->rentang_min,
                    ],
                    [
                        'id' => (string) Str::uuid(),
                        'max_range' => $row->rentang_max,
                        'predicate' => $row->predikat,
                        'description' => $row->deskripsi,
                        'is_active' => $row->aktif,
                        'created_by' => $this->resolveMap('app_users', $row->created_by),
                        'updated_by' => $this->resolveMap('app_users', $row->updated_by),
                        'created_at' => $row->created_at,
                        'updated_at' => $row->updated_at,
                    ]
                );
            }

            // 3. Template Kokurikuler
            foreach ($this->src->table('template_kokurikuler_capaians')->get() as $row) {
                $semId = $this->resolveMap('core_semesters', $row->tahun_ajaran_semester_id);
                if (!$semId) continue;

                $this->dst->table('rapor_cocurricular_achievement_templates')->updateOrInsert(
                    [
                        'semester_id' => $semId,
                        'grade_level' => $row->tingkat,
                        'subdimension' => $row->subdimensi,
                        'predicate' => $row->predikat,
                    ],
                    [
                        'id' => (string) Str::uuid(),
                        'description' => $row->deskripsi,
                        'is_active' => $row->aktif,
                        'created_by' => $this->resolveMap('app_users', $row->created_by),
                        'updated_by' => $this->resolveMap('app_users', $row->updated_by),
                        'created_at' => $row->created_at,
                        'updated_at' => $row->updated_at,
                    ]
                );
            }

            // 4. Template Ekstrakurikuler
            foreach ($this->src->table('template_ekstrakurikuler_deskripsis')->get() as $row) {
                $semId = $this->resolveMap('core_semesters', $row->tahun_ajaran_semester_id);
                $ekskulId = $this->resolveMap('rapor_extracurriculars', $row->ekstrakurikuler_id);
                if (!$semId) continue;

                $this->dst->table('rapor_extracurricular_description_templates')->updateOrInsert(
                    [
                        'semester_id' => $semId,
                        'extracurricular_id' => $ekskulId,
                        'predicate' => $row->predikat,
                    ],
                    [
                        'id' => (string) Str::uuid(),
                        'description' => $row->deskripsi,
                        'use_placeholder' => $row->gunakan_placeholder,
                        'is_active' => $row->aktif,
                        'created_by' => $this->resolveMap('app_users', $row->created_by),
                        'updated_by' => $this->resolveMap('app_users', $row->updated_by),
                        'created_at' => $row->created_at,
                        'updated_at' => $row->updated_at,
                    ]
                );
            }
        });
    }

    /**
     * TAHAP 4: Migrasi Data Transaksi (Nilai, Absensi, Catatan Wali Kelas, Kokurikuler, Ekskul Siswa)
     */
    protected function migrateTransactions(): void
    {
        // 1. Nilai Rapor (nilais -> rapor_scores)
        $this->src->table('nilais')
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->chunkById(500, function ($rows) {
                $this->dst->transaction(function () use ($rows) {
                    foreach ($rows as $row) {
                        $studentId = $this->resolveMap('acd_students', $row->pelajar_id);
                        $subjectId = $this->resolveMap('rapor_subjects', $row->mata_pelajaran_id);
                        $semId = $this->resolveMap('core_semesters', $row->tahun_ajaran_semester_id);
                        $taId = $this->resolveMap("rapor_teaching_assignments:{$row->tahun_ajaran_semester_id}", $row->rombel_pengajar_id);
                        $staffId = $this->resolveMap('staff_data', $row->guru_id);

                        if (!$studentId || !$subjectId || !$semId) continue;

                        $this->dst->table('rapor_scores')->updateOrInsert(
                            [
                                'student_id' => $studentId,
                                'subject_id' => $subjectId,
                                'semester_id' => $semId,
                            ],
                            [
                                'id' => (string) Str::uuid(),
                                'teaching_assignment_id' => $taId,
                                'staff_id' => $staffId,
                                'score' => $row->nilai_angka,
                                'predicate' => $row->predikat,
                                'competency_description' => $row->capaian_kompetensi,
                                'created_by' => $this->resolveMap('app_users', $row->created_by),
                                'updated_by' => $this->resolveMap('app_users', $row->updated_by),
                                'created_at' => $row->created_at,
                                'updated_at' => $row->updated_at,
                            ]
                        );
                    }
                });
            });

        // 2. Kehadiran (kehadirans -> rapor_attendances)
        $this->src->table('kehadirans')->orderBy('id')->chunkById(500, function ($rows) {
            $this->dst->transaction(function () use ($rows) {
                foreach ($rows as $row) {
                    $studentId = $this->resolveMap('acd_students', $row->pelajar_id);
                    $cgId = $this->resolveMap("acd_class_groups:{$row->tahun_ajaran_semester_id}", $row->rombel_id);
                    if (!$studentId || !$cgId) continue;

                    $this->dst->table('rapor_attendances')->updateOrInsert(
                        ['student_id' => $studentId, 'class_group_id' => $cgId],
                        [
                            'id' => (string) Str::uuid(),
                            'sick_count' => $row->jumlah_sakit,
                            'permission_count' => $row->jumlah_izin,
                            'unexcused_count' => $row->jumlah_tanpa_keterangan,
                            'created_at' => $row->created_at,
                            'updated_at' => $row->updated_at,
                        ]
                    );
                }
            });
        });

        // 3. Catatan Wali Kelas (catatan_wali_kelas -> rapor_homeroom_notes)
        $this->src->table('catatan_wali_kelas')->orderBy('id')->chunkById(500, function ($rows) {
            $this->dst->transaction(function () use ($rows) {
                foreach ($rows as $row) {
                    $studentId = $this->resolveMap('acd_students', $row->pelajar_id);
                    $semId = $this->resolveMap('core_semesters', $row->tahun_ajaran_semester_id);
                    $staffId = $this->resolveMap('staff_data', $row->guru_id);
                    $cgId = $this->findStudentClassGroup($studentId, $semId);

                    if (!$studentId || !$cgId) continue;

                    $this->dst->table('rapor_homeroom_notes')->updateOrInsert(
                        ['student_id' => $studentId, 'class_group_id' => $cgId],
                        [
                            'id' => (string) Str::uuid(),
                            'staff_id' => $staffId,
                            'note' => $row->catatan,
                            'entered_at' => $row->tanggal_input,
                            'created_at' => $row->created_at,
                            'updated_at' => $row->updated_at,
                        ]
                    );
                }
            });
        });

        // 4. Kokurikuler (kokurikulers -> rapor_cocurriculars)
        $this->src->table('kokurikulers')->orderBy('id')->chunkById(500, function ($rows) {
            $this->dst->transaction(function () use ($rows) {
                foreach ($rows as $row) {
                    $studentId = $this->resolveMap('acd_students', $row->pelajar_id);
                    $semId = $this->resolveMap('core_semesters', $row->tahun_ajaran_semester_id);
                    $staffId = $this->resolveMap('staff_data', $row->guru_id);
                    $cgId = $this->findStudentClassGroup($studentId, $semId);

                    if (!$studentId || !$cgId) continue;

                    $this->dst->table('rapor_cocurriculars')->updateOrInsert(
                        ['student_id' => $studentId, 'class_group_id' => $cgId],
                        [
                            'id' => (string) Str::uuid(),
                            'staff_id' => $staffId,
                            'predicate' => $row->predikat,
                            'achievement' => $row->capaian,
                            'entered_date' => $row->tanggal_input,
                            'created_at' => $row->created_at,
                            'updated_at' => $row->updated_at,
                        ]
                    );
                }
            });
        });

        // 5. Anggota & Nilai Ekstrakurikuler (ekskul_pelajars -> rapor_extracurricular_members)
        $this->src->table('ekskul_pelajars')->orderBy('id')->chunkById(500, function ($rows) {
            $this->dst->transaction(function () use ($rows) {
                foreach ($rows as $row) {
                    $semId = $this->resolveMap('core_semesters', $row->tahun_ajaran_semester_id);
                    $ekskulId = $this->resolveMap('rapor_extracurriculars', $row->ekstrakurikuler_id);
                    $studentId = $this->resolveMap('acd_students', $row->pelajar_id);

                    if (!$semId || !$ekskulId || !$studentId) continue;

                    $this->dst->table('rapor_extracurricular_members')->updateOrInsert(
                        [
                            'semester_id' => $semId,
                            'extracurricular_id' => $ekskulId,
                            'student_id' => $studentId,
                        ],
                        [
                            'id' => (string) Str::uuid(),
                            'score' => $row->nilai,
                            'description' => $row->deskripsi,
                            'created_by' => $this->resolveMap('app_users', $row->created_by),
                            'updated_by' => $this->resolveMap('app_users', $row->updated_by),
                            'created_at' => $row->created_at,
                            'updated_at' => $row->updated_at,
                        ]
                    );
                }
            });
        });
    }

    /**
     * Cari class_group_id siswa pada semester tertentu di my-apps
     */
    protected function findStudentClassGroup(?string $studentId, ?string $semesterId): ?string
    {
        if (!$studentId || !$semesterId) return null;

        $override = $this->dst->table('rapor_class_overrides')
            ->where('student_id', $studentId)
            ->where('semester_id', $semesterId)
            ->value('class_group_id');
        if ($override) return $override;

        return $this->dst->table('acd_class_group_students as cgs')
            ->join('acd_class_groups as cg', 'cgs.class_group_id', '=', 'cg.id')
            ->where('cgs.student_id', $studentId)
            ->where('cg.semester_id', $semesterId)
            ->orderByDesc('cgs.entry_date')
            ->value('cg.id');
    }

    protected function flushUnmatchedLogs(): void
    {
        if (empty($this->unmatchedLogs)) {
            $this->info('Semua referensi master cocok 100% tanpa data tertinggal.');
            return;
        }

        $uniqueLogs = array_unique($this->unmatchedLogs);
        $path = storage_path('logs/rapor_migration_unmatched_' . date('Ymd_His') . '.log');
        file_put_contents($path, implode(PHP_EOL, $uniqueLogs));
        $this->warn('Terdapat ' . count($uniqueLogs) . " referensi yang tidak cocok. Detail disimpan di: {$path}");
    }
}

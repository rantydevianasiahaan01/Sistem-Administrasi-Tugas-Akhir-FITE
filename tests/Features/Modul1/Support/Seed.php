<?php

declare(strict_types=1);

namespace Tests\Features\Modul1\Support;

use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Contracts\Auth\SessionTerminator;
use App\Modules\Modul1\Features\Auth\Services\DatabaseSessionTerminator;
use App\Modules\Modul1\Features\MasterData\Services\DatabasePeriodReader;
use App\Modules\Modul1\Contracts\Grouping\GroupConfigSource;
use App\Modules\Modul1\Features\Grouping\Services\GroupConfigSourceService;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

/**
 * Data uji bersama untuk tes fitur Modul 1 (PostgreSQL asli + DatabaseTransactions).
 * Tidak memakai id eksplisit agar sequence identity tetap benar.
 */
final class Seed
{
    /** Mengikat implementasi asli yang dibutuhkan tes (bila fitur pemiliknya belum terpasang). */
    public static function bindRealReaders(): void
    {
        app()->bind(PeriodReader::class, DatabasePeriodReader::class);
        app()->bind(SessionTerminator::class, DatabaseSessionTerminator::class);
        app()->bind(GroupConfigSource::class, GroupConfigSourceService::class);
    }

    /** @return array<string, mixed> parameter profil S1IF (Rancangan Skema Konfigurasi v2.0 Tabel 4.1) */
    public static function parametersIF(): array
    {
        return [
            'max_group_members' => 3, 'co_supervisor_count' => 1,
            'min_guidance' => ['count' => 8, 'per' => 'semester'], 'lecturer_quota' => null,
            'inactive_weeks_n' => 2, 'la_frequency' => 'weekly',
            'la_deadline' => ['day' => 'fri', 'time' => '23:59'],
            'timeline_weeks' => ['first' => 1, 'last' => 22],
            'extra_window_label' => 'Tambahan', 'group_code_format' => 'TA{code}-{period}-{seq:02}',
        ];
    }

    public static function profile(int $programId, int $periodId, int $version = 1): void
    {
        DB::table('program_configurations')->insert([
            'study_program_id' => $programId, 'academic_period_id' => $periodId,
            'parameters' => json_encode(self::parametersIF()), 'version' => $version,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** Kelompok minimal dengan snapshot yang diberikan (untuk uji kontrak baca). */
    public static function group(int $programId, int $periodId, int $createdBy, array $snapshot, string $name = 'TAIF-1'): int
    {
        return (int) DB::table('ta_groups')->insertGetId([
            'study_program_id' => $programId, 'academic_period_id' => $periodId,
            'name' => $name, 'sequence_number' => (int) substr($name, strrpos($name, '-') + 1),
            'official_code' => $name, 'config_version' => $snapshot['version'] ?? 1,
            'config_snapshot' => json_encode($snapshot), 'created_by' => $createdBy,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public static function stage(int $programId, int $periodId, string $name, int $order = 1, string $phase = 'ta_1'): int
    {
        return (int) DB::table('stages')->insertGetId([
            'study_program_id' => $programId, 'academic_period_id' => $periodId, 'name' => $name,
            'order' => $order, 'phase' => $phase, 'mode' => 'timeline_only', 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public static function requirement(int $programId, int $periodId, string $name, string $type = 'number', ?string $min = null): int
    {
        return (int) DB::table('eligibility_requirements')->insertGetId([
            'study_program_id' => $programId, 'academic_period_id' => $periodId, 'name' => $name,
            'value_type' => $type, 'min_value' => $min, 'requires_proof' => true, 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** Pendaftaran berstatus pending beserta isian per syarat [requirementId => value]. */
    public static function registration(int $studentId, int $periodId, array $values, string $status = 'pending'): int
    {
        $id = (int) DB::table('ta_registrations')->insertGetId([
            'student_id' => $studentId, 'academic_period_id' => $periodId, 'status' => $status,
            'submitted_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach ($values as $reqId => $value) {
            DB::table('registration_requirement_items')->insert([
                'ta_registration_id' => $id, 'eligibility_requirement_id' => $reqId, 'value' => $value,
                'needs_fix' => false, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        return $id;
    }

    public static function roles(): void
    {
        foreach (['mahasiswa', 'dosen', 'koordinator', 'baaf'] as $r) {
            Role::findOrCreate($r, 'web');
        }
    }

    public static function program(string $code): int
    {
        return (int) DB::table('study_programs')->insertGetId([
            'code' => $code, 'name' => 'S1'.$code, 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public static function period(int $programId, string $status = 'active', string $start = '2026-08-17'): int
    {
        return (int) DB::table('academic_periods')->insertGetId([
            'study_program_id' => $programId, 'name' => '2026/2027', 'semester' => 'odd',
            'start_date' => $start, 'end_date' => '2027-01-15', 'status' => $status,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public static function user(AccountType $type, ?int $programId = null, ?string $username = null): User
    {
        static $n = 0;
        $n++;
        $user = User::query()->create([
            'username' => $username ?? $type->value.'.'.$n.'.'.bin2hex(random_bytes(2)),
            'name' => $type->label().' '.$n,
            'account_type' => $type,
            'password' => 'Rahasia123',
            'study_program_id' => $type === AccountType::Baaf ? null : $programId,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        if ($type->roleName() !== null) {
            self::roles();
            $user->assignRole($type->roleName());
        }

        return $user;
    }
}

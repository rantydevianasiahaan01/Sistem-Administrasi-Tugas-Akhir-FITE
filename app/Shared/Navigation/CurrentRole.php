<?php

declare(strict_types=1);

namespace App\Shared\Navigation;

use App\Contracts\Modul1\MasterData\PeriodData;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\AccountType;
use App\Shared\Support\RequestMemo;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;

/**
 * Menentukan jenis akun pengguna untuk keperluan tampilan (menu sidebar).
 *
 * Ini BUKAN pengganti otorisasi. Hak akses tetap dicek oleh RBAC/Policy
 * (middleware role:*, Gate). Kelas ini hanya memilih menu yang ditampilkan.
 *
 * Dipindahkan dari App\Modul1\Support\CurrentRole (branch feat/layout-modul1, S-9.2)
 * dan disesuaikan dengan users.account_type (enum AccountType, ERD v1.8.1).
 */
final class CurrentRole
{
    public static function for(?Authenticatable $user): string
    {
        $roles = array_keys(config('modul1.roles', []));
        $default = (string) config('modul1.default_role', 'mahasiswa');

        if (! $user) {
            return $default;
        }

        // 1) Pratinjau lokal: ?sebagai=koordinator (hanya APP_ENV=local, untuk review desain).
        if (app()->environment('local')) {
            $preview = strtolower((string) request()->query('sebagai', session('modul1_sebagai', '')));
            if (in_array($preview, $roles, true)) {
                session(['modul1_sebagai' => $preview]);

                return $preview;
            }
        }

        // 2) Kolom users.account_type → nama peran (student → mahasiswa, dst.).
        $type = $user->account_type ?? null;
        if (is_string($type)) {
            $type = AccountType::tryFrom($type);
        }
        $role = $type instanceof AccountType ? $type->roleName() : null;

        return in_array($role, $roles, true) ? $role : $default;
    }

    /** Baris identitas di header: nomor tanpa kata "NIM"/"NIP" (12 Des 2026), mis. "11322001 · Peserta TA 2026/2027". */
    public static function identitas(?Authenticatable $user): string
    {
        $role = self::for($user);
        $demo = app()->environment('local')
            ? (config('modul1.demo_accounts', [])[(string) ($user->username ?? '')] ?? null)
            : null;

        // Mahasiswa demo tetap memakai format dinamis "<NIM> · Peserta TA <periode>".
        if ($demo && $role !== 'mahasiswa') {
            return $demo['identitas'];
        }

        // Username mahasiswa = NIM (BR-15). 12 Des 2026: tanpa kata "NIM", mis. "11322001 · Peserta TA 2026/2027".
        if ($role === 'mahasiswa' && filled($user->username ?? null)) {
            $periode = ! empty($user->study_program_id) ? app(PeriodReader::class)->activePeriod((int) $user->study_program_id) : null;

            return strtoupper((string) $user->username).($periode ? ' · Peserta TA '.$periode->name : '');
        }

        // Figma B01–B21: akun BAAF bersubjudul nama unit.
        if ($role === 'baaf') {
            return 'Biro Administrasi Akademik FITE';
        }

        // Figma K01–K42: akun Koordinator TA bersubjudul dosen pemegang akun saat ini.
        if ($role === 'koordinator' && isset($user->id)) {
            $holder = app(RequestMemo::class)->remember("coordinator.holder.{$user->id}", fn () => DB::table('coordinator_account_holders as h')
                ->join('users as u', 'u.id', '=', 'h.lecturer_id')
                ->where('h.coordinator_user_id', $user->id)->whereNull('h.ended_at')->orderByDesc('h.started_at')->value('u.name'));
            if ($holder) {
                return 'Pemegang: '.$holder;
            }
        }

        return (string) config("modul1.roles.$role", '');
    }

    /**
     * Penanda periode di header Koordinator (Figma K01–K42: "S1IF · 2026/2027 Ganjil"), atau null.
     *
     * @return array{label: string, periods: list<string>}|null
     */
    public static function periodeKoordinator(?Authenticatable $user): ?array
    {
        if (self::for($user) !== 'koordinator' || empty($user->study_program_id)) {
            return null;
        }
        $periods = app(PeriodReader::class);
        $programId = (int) $user->study_program_id;
        $label = fn (PeriodData $p) => $p->name.' '.($p->semester === 'odd' ? 'Ganjil' : 'Genap');
        $code = $periods->studyProgram($programId)->code;
        $active = $periods->activePeriod($programId);

        return [
            'label' => $code.' · '.($active ? $label($active) : 'Belum ada periode aktif'),
            'periods' => array_map(fn (PeriodData $p) => $code.' · '.$label($p), $periods->forStudyProgram($programId)),
        ];
    }
}

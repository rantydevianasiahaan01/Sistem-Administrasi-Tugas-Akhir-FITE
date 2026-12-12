<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Workspace\Data;

use App\Contracts\Modul1\Groups\GroupRole;

/**
 * Daftar fitur ruang kelompok (FR-M03-11; nama route dari Route API v3 halaman web M03–M05, M06).
 * Fitur yang route-nya belum terdaftar tampil terkunci "sedang dikembangkan" dan otomatis
 * terbuka begitu fitur pemiliknya mendaftarkan route dengan nama itu (pola sama dengan menu).
 *
 * `roles` = peran kelompok yang boleh melihat fitur. Penguji (PGJ) hanya title, documents,
 * assessment_schedule (Route API §7.1, AC5).
 */
final class WorkspaceFeatures
{
    private const ALL = ['member', 'primary_supervisor', 'secondary_supervisor', 'coordinator'];

    /** @var array<string, array{label: string, route: ?string, stage: RoomStage, roles: list<string>}> */
    public const FEATURES = [
        'title' => ['label' => 'Judul', 'route' => 'm1.groups.title', 'stage' => RoomStage::A, 'roles' => ['member', 'coordinator', 'primary_supervisor', 'secondary_supervisor', 'examiner_1', 'examiner_2']],
        'templates' => ['label' => 'Template form', 'route' => 'm1.groups.templates', 'stage' => RoomStage::C, 'roles' => ['member', 'primary_supervisor', 'secondary_supervisor']],
        'guidance_schedules' => ['label' => 'Jadwal bimbingan', 'route' => 'm1.groups.sessions', 'stage' => RoomStage::C, 'roles' => ['member', 'primary_supervisor', 'secondary_supervisor']],
        'meeting_minutes' => ['label' => 'MoM bimbingan', 'route' => 'm1.groups.moms', 'stage' => RoomStage::C, 'roles' => self::ALL],
        'weekly_reports' => ['label' => 'Laporan Kegiatan (LA)', 'route' => 'm1.groups.weekly-reports', 'stage' => RoomStage::C, 'roles' => self::ALL],
        'guidance_forms' => ['label' => 'Formulir bimbingan', 'route' => 'm1.groups.guidance-forms', 'stage' => RoomStage::C, 'roles' => self::ALL],
        'documents' => ['label' => 'Dokumen', 'route' => 'm1.groups.documents', 'stage' => RoomStage::C, 'roles' => [...self::ALL, 'examiner_1', 'examiner_2']],
        'similarity' => ['label' => 'Similarity (Turnitin & GenAI)', 'route' => 'm1.groups.similarity', 'stage' => RoomStage::C, 'roles' => self::ALL],
        'readiness' => ['label' => 'Kesiapan maju', 'route' => 'm1.groups.readiness', 'stage' => RoomStage::C, 'roles' => self::ALL],
        'assessment_schedule' => ['label' => 'Pengajuan & jadwal sidang', 'route' => 'm2.submissions.group', 'stage' => RoomStage::C, 'roles' => [...self::ALL, 'examiner_1', 'examiner_2']],
    ];

    /** Fitur yang boleh dilihat penguji yang tidak punya peran lain di kelompok (AC5). */
    public const EXAMINER_ONLY = ['title', 'documents', 'assessment_schedule'];

    /**
     * @param  list<GroupRole>  $roles
     * @return list<string> nilai peran untuk dicocokkan dengan `roles`
     */
    public static function roleValues(array $roles): array
    {
        return array_map(fn (GroupRole $r) => $r->value, $roles);
    }
}

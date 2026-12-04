<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Http\Controllers;

use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Grouping\Services\LecturerGroupsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Anak bimbingan (FR-M03-12) dan Anak penguji (FR-M03-13, Should; baca saja) untuk akun Dosen
 * (Route API §7.3, halaman web M03). Hanya milik sendiri; akun selain Dosen 403. Tidak ada route
 * tulis untuk penguji di Modul 1: metode lain ke `/lecturer/examined-groups` = 405 (R13, AC6).
 */
final class LecturerGroupsController
{
    public function __construct(private readonly LecturerGroupsService $groups) {}

    /** GET /lecturer/supervised-groups (filter opsional `period_id`). */
    public function supervised(Request $request): JsonResponse
    {
        $user = $this->lecturer($request);

        return response()->json(['data' => $this->groups->forLecturer(
            $user->id, LecturerGroupsService::SUPERVISOR_ROLES, $request->integer('period_id') ?: null,
        )]);
    }

    /** GET /lecturer/examined-groups: tanpa penugasan → `data: []` + pesan (AC5). */
    public function examined(Request $request): JsonResponse
    {
        $user = $this->lecturer($request);
        $data = $this->groups->forLecturer($user->id, LecturerGroupsService::EXAMINER_ROLES, $request->integer('period_id') ?: null);

        return response()->json(['data' => $data] + ($data === [] ? ['message' => 'Belum ada kelompok yang diuji.'] : []));
    }

    /** /anak-bimbingan */
    public function supervisedPage(Request $request): View
    {
        $user = $this->lecturer($request);

        return view('modul1-grouping::pages.lecturer-groups', [
            'title' => 'Anak Bimbingan',
            'description' => 'Kelompok TA yang Anda bimbing setelah pemetaan pembimbing dipublikasikan.',
            'empty' => 'Belum ada kelompok bimbingan yang dipublikasikan.',
            'groups' => $this->groups->forLecturer($user->id, LecturerGroupsService::SUPERVISOR_ROLES),
        ]);
    }

    /** /anak-penguji (baca saja). */
    public function examinedPage(Request $request): View
    {
        $user = $this->lecturer($request);

        return view('modul1-grouping::pages.lecturer-groups', [
            'title' => 'Anak Penguji',
            'description' => 'Kelompok yang Anda uji pada seminar dan sidang. Penguji ditetapkan Koordinator TA; halaman ini hanya untuk melihat.',
            'empty' => 'Belum ada kelompok yang diuji.',
            'groups' => $this->groups->forLecturer($user->id, LecturerGroupsService::EXAMINER_ROLES),
        ]);
    }

    private function lecturer(Request $request): User
    {
        $user = $request->user();
        abort_unless($user->is_active && $user->account_type === AccountType::Lecturer, 403, 'Halaman ini untuk akun Dosen.');

        return $user;
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Http\Resources;

use App\Models\User;
use App\Modules\Modul1\Features\UserManagement\Data\AccountRole;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
final class UserResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'name' => $this->name,
            'role' => $this->account_type->roleName(),
            'account_role' => AccountRole::of($this->resource), // termasuk dosen_pembimbing / dosen_penguji
            'can_supervise' => (bool) $this->can_supervise,
            'can_examine' => (bool) $this->can_examine,
            'role_label' => $this->account_type->label(),
            'study_program_id' => $this->study_program_id,
            'class' => $this->class,
            'is_active' => $this->is_active,
            'must_change_password' => $this->must_change_password,
            'password_reset_at' => $this->password_reset_at?->setTimezone('Asia/Jakarta')->toIso8601String(),
            'created_at' => $this->created_at?->setTimezone('Asia/Jakarta')->toIso8601String(),
        ];
    }
}

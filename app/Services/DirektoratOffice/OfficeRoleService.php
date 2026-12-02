<?php

namespace App\Services\DirektoratOffice;

use App\Models\User;

class OfficeRoleService
{
    public const ROLE_ADMIN = 'admin';
    public const ROLE_DIREKTUR = 'direktur';
    public const ROLE_REVIEWER = 'reviewer';
    public const ROLE_PIC = 'pic';
    public const ROLE_REQUESTER = 'requester';

    /**
     * Resolve the DITISIP Office role for a given user.
     */
    public function getOfficeRole(?User $user): string
    {
        if (! $user) {
            return self::ROLE_REQUESTER;
        }

        $rawRole = strtolower((string) ($user->role ?? ''));

        if (in_array($rawRole, ['admin', 'superadmin', 'admin_direktorat', 'admin_ditisip'], true)) {
            return self::ROLE_ADMIN;
        }

        if (in_array($rawRole, ['direktur', 'pimpinan', 'kepala_direktorat', 'wr3'], true)) {
            return self::ROLE_DIREKTUR;
        }

        if (in_array($rawRole, ['reviewer', 'reviewer_hibah', 'verifikator', 'kepala_sub_direktorat', 'validator'], true)) {
            return self::ROLE_REVIEWER;
        }

        if (in_array($rawRole, ['pic', 'staff', 'staf', 'sekretariat', 'operator', 'admin_pemeringkatan', 'admin_hilirisasi'], true)) {
            return self::ROLE_PIC;
        }

        return self::ROLE_REQUESTER;
    }

    /**
     * Check if a user has a specific capability in DITISIP Office.
     */
    public function can(?User $user, string $ability): bool
    {
        if (! $user) {
            return false;
        }

        $role = $this->getOfficeRole($user);

        if ($role === self::ROLE_ADMIN) {
            return true;
        }

        return match ($ability) {
            'view_office' => true,
            'create_outgoing_letter' => $role === self::ROLE_PIC,
            'create_request' => in_array($role, [self::ROLE_REQUESTER, self::ROLE_PIC], true),
            'draft_letter', 'use_ai_assistant', 'submit_review', 'print_letter' => in_array($role, [self::ROLE_PIC, self::ROLE_REVIEWER], true),
            'review_letter', 'request_revision', 'verify_report' => in_array($role, [self::ROLE_PIC, self::ROLE_REVIEWER, self::ROLE_DIREKTUR], true),
            'approve_letter' => $role === self::ROLE_DIREKTUR,
            'manage_kinerja' => in_array($role, [self::ROLE_PIC, self::ROLE_REVIEWER, self::ROLE_DIREKTUR], true),
            default => false,
        };
    }

    public function getRoleLabel(?User $user): string
    {
        return match ($this->getOfficeRole($user)) {
            self::ROLE_ADMIN => 'Administrator',
            self::ROLE_DIREKTUR => 'Direktur',
            self::ROLE_REVIEWER => 'Reviewer',
            self::ROLE_PIC => 'PIC / Staf Persuratan',
            default => 'Requester',
        };
    }
}

<?php

namespace App\Policies;

use App\Models\CaseAttachment;
use App\Models\User;

class CaseAttachmentPolicy
{
    public function view(User $user, CaseAttachment $attachment): bool
    {
        return $user->belongsToInstitution((int) $attachment->institution_id);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, CaseAttachment $attachment): bool
    {
        return $user->isAdmin() && $user->belongsToInstitution((int) $attachment->institution_id);
    }
}

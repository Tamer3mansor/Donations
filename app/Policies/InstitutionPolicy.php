<?php

namespace App\Policies;

use App\Models\Institution;
use App\Models\User;

class InstitutionPolicy
{
    public function update(User $user, Institution $institution): bool
    {
        return $user->isAdmin() && $user->belongsToInstitution((int) $institution->id);
    }
}

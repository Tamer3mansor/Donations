<?php

namespace App\Policies;

use App\Models\Pharmacy;
use App\Models\User;

class PharmacyPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Pharmacy $pharmacy): bool
    {
        return $user->belongsToInstitution((int) $pharmacy->institution_id);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Pharmacy $pharmacy): bool
    {
        return $user->isAdmin() && $user->belongsToInstitution((int) $pharmacy->institution_id);
    }

    public function delete(User $user, Pharmacy $pharmacy): bool
    {
        return $this->update($user, $pharmacy);
    }
}

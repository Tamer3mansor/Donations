<?php

namespace App\Policies;

use App\Models\PharmacyDebt;
use App\Models\User;

class PharmacyDebtPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, PharmacyDebt $debt): bool
    {
        return $user->belongsToInstitution((int) $debt->institution_id);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, PharmacyDebt $debt): bool
    {
        return $user->isAdmin() && $user->belongsToInstitution((int) $debt->institution_id);
    }

    public function delete(User $user, PharmacyDebt $debt): bool
    {
        return $this->update($user, $debt);
    }
}

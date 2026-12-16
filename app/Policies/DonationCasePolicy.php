<?php

namespace App\Policies;

use App\Models\DonationCase;
use App\Models\User;

class DonationCasePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, DonationCase $case): bool
    {
        return $user->belongsToInstitution((int) $case->institution_id);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, DonationCase $case): bool
    {
        return $user->isAdmin() && $user->belongsToInstitution((int) $case->institution_id);
    }

    public function delete(User $user, DonationCase $case): bool
    {
        return $this->update($user, $case);
    }
}

<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Transaction $transaction): bool
    {
        return $user->belongsToInstitution((int) $transaction->institution_id);
    }

    /**
     * مدخل البيانات بيسجل تبرعات، وده الدور الأساسي ليه.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * حذف حركة بيعكس رصيد الصندوق، فمحتاج مدير.
     */
    public function delete(User $user, Transaction $transaction): bool
    {
        return $user->isAdmin() && $user->belongsToInstitution((int) $transaction->institution_id);
    }
}

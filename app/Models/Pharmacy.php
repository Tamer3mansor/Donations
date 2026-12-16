<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pharmacy extends Model
{
    use BelongsToInstitution;

    protected $fillable = [
        'institution_id',
        'name',
        'phone',
        'address',
        'note',
    ];

    public function debts(): HasMany
    {
        return $this->hasMany(PharmacyDebt::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function outstandingPiasters(): int
    {
        return (int) $this->debts()->sum('amount_piasters')
            - (int) $this->debts()->sum('paid_piasters');
    }
}

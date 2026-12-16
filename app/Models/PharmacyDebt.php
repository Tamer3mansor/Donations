<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PharmacyDebt extends Model
{
    use BelongsToInstitution;

    protected $fillable = [
        'institution_id',
        'pharmacy_id',
        'amount_piasters',
        'paid_piasters',
        'due_on',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'amount_piasters' => 'integer',
            'paid_piasters' => 'integer',
            'due_on' => 'date',
        ];
    }

    public function pharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class);
    }

    public function remainingPiasters(): int
    {
        return max(0, (int) $this->amount_piasters - (int) $this->paid_piasters);
    }

    public function isSettled(): bool
    {
        return $this->remainingPiasters() === 0;
    }

    public function isOverdue(): bool
    {
        return ! $this->isSettled()
            && $this->due_on !== null
            && $this->due_on->isPast();
    }
}

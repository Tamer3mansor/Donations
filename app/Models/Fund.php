<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;

/**
 * صف واحد لكل جهة فيه الرصيد الحالي. بيتقفل بـ lockForUpdate جوه الـ DB transaction
 * مع أي حركة مالية، عشان الرصيد يفضل متطابق مع مجموع الحركات.
 */
class Fund extends Model
{
    use BelongsToInstitution;

    protected $fillable = [
        'institution_id',
        'current_balance',
    ];

    protected function casts(): array
    {
        return [
            'current_balance' => 'integer',
        ];
    }
}

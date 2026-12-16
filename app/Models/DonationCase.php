<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * "الحالة" اللي بيتجمع لها تبرع. اسم الكلاس DonationCase لأن case كلمة محجوزة في PHP.
 */
class DonationCase extends Model
{
    use BelongsToInstitution, HasFactory;

    protected $table = 'cases';

    public const STATUS_OPEN = 'open';

    public const STATUS_CLOSED = 'closed';

    public const RECURRENCE_MONTHLY = 'monthly';

    public const RECURRENCE_WEEKLY = 'weekly';

    protected $fillable = [
        'institution_id',
        'title',
        'description',
        'target_amount_piasters',
        'status',
        'is_recurring',
        'recurrence',
        'next_due_on',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'target_amount_piasters' => 'integer',
            'is_recurring' => 'boolean',
            'next_due_on' => 'date',
        ];
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(CaseAttachment::class, 'case_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'case_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function statusLabel(): string
    {
        return $this->isOpen() ? 'مفتوحة' : 'مقفولة';
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_OPEN => 'مفتوحة',
            self::STATUS_CLOSED => 'مقفولة',
        ];
    }

    public static function recurrences(): array
    {
        return [
            self::RECURRENCE_MONTHLY => 'شهري',
            self::RECURRENCE_WEEKLY => 'أسبوعي',
        ];
    }
}

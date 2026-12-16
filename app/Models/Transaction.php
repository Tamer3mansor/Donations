<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * كل حركة مالية هي صف واحد هنا. مفيش أي مبلغ مخزن في جدول تاني غير funds.current_balance
 * اللي بيتحدّث في نفس الـ DB transaction مع الحركة.
 */
class Transaction extends Model
{
    use BelongsToInstitution, HasFactory;

    public const TYPE_DONATION = 'donation';

    public const TYPE_DEPOSIT = 'deposit';

    public const TYPE_WITHDRAW_TO_CASE = 'withdraw_to_case';

    public const TYPE_PHARMACY_PAYMENT = 'pharmacy_payment';

    public const METHOD_CASH = 'cash';

    public const METHOD_BANK = 'bank';

    public const METHOD_WALLET = 'wallet';

    public const METHOD_OTHER = 'other';

    protected $fillable = [
        'institution_id',
        'type',
        'amount_piasters',
        'method',
        'donor_name',
        'donor_phone',
        'recipient',
        'case_id',
        'pharmacy_id',
        'pharmacy_debt_id',
        'note',
        'occurred_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount_piasters' => 'integer',
            'occurred_at' => 'datetime',
        ];
    }

    public function case(): BelongsTo
    {
        return $this->belongsTo(DonationCase::class, 'case_id');
    }

    public function pharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class);
    }

    public function pharmacyDebt(): BelongsTo
    {
        return $this->belongsTo(PharmacyDebt::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * تأثير الحركة على رصيد الصندوق: +1 زيادة، -1 صرف.
     */
    public function balanceEffect(): int
    {
        return match ($this->type) {
            self::TYPE_DONATION, self::TYPE_DEPOSIT => 1,
            self::TYPE_WITHDRAW_TO_CASE, self::TYPE_PHARMACY_PAYMENT => -1,
            default => 0,
        };
    }

    public function signedAmount(): int
    {
        return $this->balanceEffect() * (int) $this->amount_piasters;
    }

    public static function types(): array
    {
        return [
            self::TYPE_DONATION => 'تبرع',
            self::TYPE_DEPOSIT => 'إيداع',
            self::TYPE_WITHDRAW_TO_CASE => 'صرف لحالة',
            self::TYPE_PHARMACY_PAYMENT => 'سداد لصيدلية',
        ];
    }

    public static function methods(): array
    {
        return [
            self::METHOD_CASH => 'كاش',
            self::METHOD_BANK => 'تحويل بنكي',
            self::METHOD_WALLET => 'محفظة إلكترونية',
            self::METHOD_OTHER => 'أخرى',
        ];
    }

    public function typeLabel(): string
    {
        return self::types()[$this->type] ?? $this->type;
    }

    public function methodLabel(): string
    {
        return self::methods()[$this->method] ?? (string) $this->method;
    }

    public function isIncoming(): bool
    {
        return $this->balanceEffect() > 0;
    }

    public function scopeIncoming(Builder $query): Builder
    {
        return $query->whereIn('type', [self::TYPE_DONATION, self::TYPE_DEPOSIT]);
    }

    public function scopeOutgoing(Builder $query): Builder
    {
        return $query->whereIn('type', [self::TYPE_WITHDRAW_TO_CASE, self::TYPE_PHARMACY_PAYMENT]);
    }
}

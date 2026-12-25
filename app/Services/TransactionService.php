<?php

namespace App\Services;

use App\Models\DonationCase;
use App\Models\Fund;
use App\Models\PharmacyDebt;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use App\Support\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * كل المنطق المالي هنا: كتابة الحركة، تحديث رصيد الصندوق، سداد ديون الصيدلية،
 * وتقديم موعد الحالة الدورية. أي حركة بتتعمل جوه DB transaction واحد
 * مع قفل صف الصندوق عشان الرصيد ما يضيعش لو حصل طلبين في نفس اللحظة.
 */
class TransactionService
{
    public function __construct(private readonly TenantContext $tenant) {}

    /**
     * @param  array{type:string, amount_piasters:int, method?:string|null, donor_name?:string|null, donor_phone?:string|null, recipient?:string|null, case_id?:int|null, pharmacy_id?:int|null, pharmacy_debt_id?:int|null, note?:string|null, occurred_at?:string|null}  $data
     */
    public function record(array $data, User $actor): Transaction
    {
        $amount = (int) ($data['amount_piasters'] ?? 0);

        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'المبلغ لازم يكون أكبر من صفر.',
            ]);
        }

        return DB::transaction(function () use ($data, $actor, $amount): Transaction {
            $institutionId = $this->tenant->requireId();

            $fund = $this->lockFund($institutionId);

            $this->guardAgainstOverspend($fund, $data, $amount, $institutionId);

            $transaction = Transaction::create([
                'institution_id' => $institutionId,
                'type' => $data['type'],
                'amount_piasters' => $amount,
                'method' => $data['method'] ?? null,
                'donor_name' => $data['donor_name'] ?? null,
                'donor_phone' => $data['donor_phone'] ?? null,
                'recipient' => $data['recipient'] ?? null,
                'case_id' => $data['case_id'] ?? null,
                'pharmacy_id' => $data['pharmacy_id'] ?? null,
                'pharmacy_debt_id' => $data['pharmacy_debt_id'] ?? null,
                'note' => $data['note'] ?? null,
                'occurred_at' => isset($data['occurred_at']) && $data['occurred_at']
                    ? Carbon::parse($data['occurred_at'])
                    : now(),
                'created_by' => $actor->id,
            ]);

            $fund->current_balance = (int) $fund->current_balance + $transaction->signedAmount();
            $fund->save();

            if ($transaction->pharmacy_debt_id !== null) {
                $this->applyToDebt($institutionId, (int) $transaction->pharmacy_debt_id, $amount);
            }

            if ($transaction->case_id !== null) {
                $this->advanceRecurringCase($institutionId, (int) $transaction->case_id, $transaction->occurred_at);
            }

            return $transaction;
        });
    }

    /**
     * حذف حركة بيعكس أثرها على الرصيد (بدل التعديل المباشر على مبلغ قديم).
     */
    public function delete(Transaction $transaction, User $actor): void
    {
        DB::transaction(function () use ($transaction): void {
            $fund = $this->lockFund((int) $transaction->institution_id);

            $fund->current_balance = (int) $fund->current_balance - $transaction->signedAmount();
            $fund->save();

            if ($transaction->pharmacy_debt_id !== null) {
                $this->applyToDebt((int) $transaction->institution_id, (int) $transaction->pharmacy_debt_id, -1 * (int) $transaction->amount_piasters);
            }

            $transaction->delete();
        });
    }

    /**
     * منع الصرف أكبر من الرصيد، ومنع سداد أكبر من المتبقي على الدين.
     * الاتنين بيتقفلوا على صف الصندوق/الدين جوه نفس الـ DB transaction.
     *
     * @param  array<string, mixed>  $data
     */
    private function guardAgainstOverspend(Fund $fund, array $data, int $amount, int $institutionId): void
    {
        $type = (string) ($data['type'] ?? '');

        $isOutgoing = in_array($type, [Transaction::TYPE_WITHDRAW_TO_CASE, Transaction::TYPE_PHARMACY_PAYMENT], true);

        if ($isOutgoing) {
            $available = (int) $fund->current_balance;

            if ($amount > $available) {
                throw ValidationException::withMessages([
                    'amount' => 'الرصيد غير كافي: المتاح في الصندوق '.Money::format($available)
                        .' والصرف المطلوب '.Money::format($amount).'.',
                ]);
            }
        }

        $debtId = $data['pharmacy_debt_id'] ?? null;

        if ($debtId === null || $debtId === '') {
            return;
        }

        $debt = PharmacyDebt::withoutGlobalScope('institution')
            ->where('institution_id', $institutionId)
            ->whereKey((int) $debtId)
            ->lockForUpdate()
            ->first();

        if (! $debt) {
            return;
        }

        $remaining = (int) $debt->amount_piasters - (int) $debt->paid_piasters;

        if ($amount > $remaining) {
            throw ValidationException::withMessages([
                'amount' => 'المبلغ أكبر من المتبقي على الدين ('.Money::format($remaining).').',
            ]);
        }
    }

    private function lockFund(int $institutionId): Fund
    {
        Fund::withoutGlobalScope('institution')->firstOrCreate(
            ['institution_id' => $institutionId],
            ['current_balance' => 0]
        );

        return Fund::withoutGlobalScope('institution')
            ->where('institution_id', $institutionId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function applyToDebt(int $institutionId, int $debtId, int $delta): void
    {
        $debt = PharmacyDebt::withoutGlobalScope('institution')
            ->where('institution_id', $institutionId)
            ->whereKey($debtId)
            ->lockForUpdate()
            ->first();

        if (! $debt) {
            return;
        }

        $paid = (int) $debt->paid_piasters + $delta;

        $debt->paid_piasters = max(0, min((int) $debt->amount_piasters, $paid));
        $debt->save();
    }

    private function advanceRecurringCase(int $institutionId, int $caseId, ?Carbon $occurredAt): void
    {
        $case = DonationCase::withoutGlobalScope('institution')
            ->where('institution_id', $institutionId)
            ->whereKey($caseId)
            ->lockForUpdate()
            ->first();

        if (! $case || ! $case->is_recurring || $case->next_due_on === null) {
            return;
        }

        $reference = ($occurredAt ?? now())->copy()->startOfDay();

        if ($case->next_due_on->greaterThan($reference)) {
            return;
        }

        $next = $case->next_due_on->copy();
        $guard = 0;

        while ($next->lessThanOrEqualTo($reference) && $guard < 60) {
            $next = $case->recurrence === DonationCase::RECURRENCE_WEEKLY
                ? $next->addWeek()
                : $next->addMonthNoOverflow();

            $guard++;
        }

        $case->next_due_on = $next;
        $case->save();
    }
}

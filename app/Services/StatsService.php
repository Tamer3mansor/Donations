<?php

namespace App\Services;

use App\Models\Fund;
use App\Models\Transaction;
use App\Repositories\CaseRepository;
use App\Repositories\TransactionRepository;
use App\Support\Money;
use App\Support\TenantContext;
use Illuminate\Support\Carbon;

/**
 * كل الإحصائيات بتتحسب من جدول transactions مباشرة (فهارس institution_id + created_at/type).
 * مفيش كاش خارجي ومفيش جدول ملخصات، عشان الأرقام ما تبقاش قديمة.
 */
class StatsService
{
    public function __construct(
        private readonly TenantContext $tenant,
        private readonly TransactionRepository $transactions,
        private readonly CaseRepository $cases,
    ) {}

    public function balance(): int
    {
        $fund = Fund::query()->where('institution_id', $this->tenant->requireId())->first();

        return (int) ($fund?->current_balance ?? 0);
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        $byType = $this->transactions->sumByType();

        $totalIn = 0;
        $totalOut = 0;

        foreach ($byType as $type => $row) {
            if (in_array($type, [Transaction::TYPE_DONATION, Transaction::TYPE_DEPOSIT], true)) {
                $totalIn += $row['amount'];
            } else {
                $totalOut += $row['amount'];
            }
        }

        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();
        $thisMonth = $this->transactions->sumBetween($monthStart->toDateTimeString(), $monthEnd->toDateTimeString());

        $statuses = $this->cases->countByStatus();

        return [
            'balance' => $this->balance(),
            'total_in' => $totalIn,
            'total_out' => $totalOut,
            'donations' => $byType[Transaction::TYPE_DONATION] ?? ['count' => 0, 'amount' => 0],
            'donations_count' => $byType[Transaction::TYPE_DONATION]['count'] ?? 0,
            'donors_count' => $this->transactions->donorsCount(),
            'month_in' => $thisMonth['incoming'],
            'month_out' => $thisMonth['outgoing'],
            'open_cases' => $statuses['open'] ?? 0,
            'closed_cases' => $statuses['closed'] ?? 0,
        ];
    }

    /**
     * آخر N شهر، مجموع داخل وخارج لكل شهر.
     *
     * @return array<int, array{label:string, incoming:int, outgoing:int}>
     */
    public function monthlySeries(int $months = 6): array
    {
        $series = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $start = now()->startOfMonth()->subMonthsNoOverflow($i);
            $end = $start->copy()->endOfMonth();

            $totals = $this->transactions->sumBetween($start->toDateTimeString(), $end->toDateTimeString());

            $series[] = [
                'label' => $start->translatedFormat('M Y'),
                'incoming' => $totals['incoming'],
                'outgoing' => $totals['outgoing'],
            ];
        }

        return $series;
    }

    /**
     * @return array<string, array{label:string, count:int, amount:int}>
     */
    public function byType(): array
    {
        $labels = Transaction::types();
        $byType = $this->transactions->sumByType();

        $result = [];

        foreach ($labels as $type => $label) {
            $result[$type] = [
                'label' => $label,
                'count' => $byType[$type]['count'] ?? 0,
                'amount' => $byType[$type]['amount'] ?? 0,
            ];
        }

        return $result;
    }

    public function topCases(int $limit = 5): array
    {
        return $this->transactions->topCases($limit);
    }

    public function formatted(int $piasters): string
    {
        return Money::format($piasters);
    }

    public function periodLabel(): string
    {
        return Carbon::now()->translatedFormat('F Y');
    }
}

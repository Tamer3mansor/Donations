<?php

namespace App\Repositories;

use App\Models\Transaction;
use App\Support\TenantContext;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * طبقة رقيقة جدًا: استعلامات بس، من غير أي منطق أعمال.
 * المنطق كله في App\Services.
 */
class TransactionRepository
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function query(): Builder
    {
        return Transaction::query()
            ->where('transactions.institution_id', $this->tenant->requireId());
    }

    /**
     * @param  array{type?:string|null, case_id?:int|null, pharmacy_id?:int|null, from?:string|null, to?:string|null, q?:string|null}  $filters
     */
    public function paginate(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        return $this->query()
            ->with(['case:id,title', 'pharmacy:id,name', 'creator:id,name'])
            ->when($filters['type'] ?? null, fn (Builder $q, string $type) => $q->where('type', $type))
            ->when($filters['case_id'] ?? null, fn (Builder $q, int $caseId) => $q->where('case_id', $caseId))
            ->when($filters['pharmacy_id'] ?? null, fn (Builder $q, int $pharmacyId) => $q->where('pharmacy_id', $pharmacyId))
            ->when($filters['from'] ?? null, fn (Builder $q, string $from) => $q->where('occurred_at', '>=', Carbon::parse($from)->startOfDay()))
            ->when($filters['to'] ?? null, fn (Builder $q, string $to) => $q->where('occurred_at', '<=', Carbon::parse($to)->endOfDay()))
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                $like = '%'.$term.'%';
                $q->where(function (Builder $inner) use ($like) {
                    $inner->where('donor_name', 'like', $like)
                        ->orWhere('donor_phone', 'like', $like)
                        ->orWhere('recipient', 'like', $like)
                        ->orWhere('note', 'like', $like);
                });
            })
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function find(int $id): Transaction
    {
        return $this->query()->findOrFail($id);
    }

    public function recent(int $limit = 8): \Illuminate\Database\Eloquent\Collection
    {
        return $this->query()
            ->with(['case:id,title', 'pharmacy:id,name', 'creator:id,name'])
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function sumByType(): array
    {
        return $this->query()
            ->selectRaw('type, COUNT(*) as total_count, COALESCE(SUM(amount_piasters), 0) as total_amount')
            ->groupBy('type')
            ->get()
            ->mapWithKeys(fn ($row) => [
                $row->type => [
                    'count' => (int) $row->total_count,
                    'amount' => (int) $row->total_amount,
                ],
            ])
            ->all();
    }

    public function sumBetween(string $from, string $to): array
    {
        $incoming = $this->query()
            ->incoming()
            ->whereBetween('occurred_at', [$from, $to])
            ->sum('amount_piasters');

        $outgoing = $this->query()
            ->outgoing()
            ->whereBetween('occurred_at', [$from, $to])
            ->sum('amount_piasters');

        return [
            'incoming' => (int) $incoming,
            'outgoing' => (int) $outgoing,
        ];
    }

    public function sumForCase(int $caseId): array
    {
        $rows = $this->query()
            ->where('case_id', $caseId)
            ->selectRaw('type, COALESCE(SUM(amount_piasters), 0) as total_amount')
            ->groupBy('type')
            ->get();

        $received = 0;
        $spent = 0;

        foreach ($rows as $row) {
            if (in_array($row->type, [Transaction::TYPE_DONATION, Transaction::TYPE_DEPOSIT], true)) {
                $received += (int) $row->total_amount;
            } else {
                $spent += (int) $row->total_amount;
            }
        }

        return ['received' => $received, 'spent' => $spent];
    }

    public function topCases(int $limit = 5): array
    {
        return $this->query()
            ->whereNotNull('case_id')
            ->selectRaw('case_id, COALESCE(SUM(amount_piasters), 0) as total_amount, COUNT(*) as total_count')
            ->groupBy('case_id')
            ->orderByDesc('total_amount')
            ->limit($limit)
            ->with('case:id,title')
            ->get()
            ->map(fn ($row) => [
                'case_id' => (int) $row->case_id,
                'title' => $row->case?->title ?? '—',
                'amount' => (int) $row->total_amount,
                'count' => (int) $row->total_count,
            ])
            ->all();
    }

    public function donorsCount(): int
    {
        return $this->query()
            ->whereNotNull('donor_name')
            ->distinct()
            ->count('donor_name');
    }
}

<?php

namespace App\Repositories;

use App\Models\PharmacyDebt;
use App\Support\TenantContext;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class PharmacyDebtRepository
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function query(): Builder
    {
        return PharmacyDebt::query()
            ->where('pharmacy_debts.institution_id', $this->tenant->requireId());
    }

    public function paginate(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        return $this->query()
            ->with('pharmacy:id,name')
            ->when($filters['pharmacy_id'] ?? null, fn (Builder $q, int $id) => $q->where('pharmacy_id', $id))
            ->when($filters['open'] ?? false, fn (Builder $q) => $q->whereColumn('paid_piasters', '<', 'amount_piasters'))
            ->orderByRaw('due_on IS NULL')
            ->orderBy('due_on')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function overdue(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->query()
            ->with('pharmacy:id,name')
            ->whereColumn('paid_piasters', '<', 'amount_piasters')
            ->whereNotNull('due_on')
            ->whereDate('due_on', '<', now()->toDateString())
            ->orderBy('due_on')
            ->get();
    }

    public function dueSoon(int $days = 7): \Illuminate\Database\Eloquent\Collection
    {
        return $this->query()
            ->with('pharmacy:id,name')
            ->whereColumn('paid_piasters', '<', 'amount_piasters')
            ->whereNotNull('due_on')
            ->whereDate('due_on', '>=', now()->toDateString())
            ->whereDate('due_on', '<=', now()->addDays($days)->toDateString())
            ->orderBy('due_on')
            ->get();
    }

    public function find(int $id): PharmacyDebt
    {
        return $this->query()->with('pharmacy')->findOrFail($id);
    }
}

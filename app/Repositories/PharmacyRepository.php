<?php

namespace App\Repositories;

use App\Models\Pharmacy;
use App\Support\TenantContext;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class PharmacyRepository
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function query(): Builder
    {
        return Pharmacy::query()
            ->where('pharmacies.institution_id', $this->tenant->requireId());
    }

    public function paginate(?string $search = null, int $perPage = 15): LengthAwarePaginator
    {
        return $this->query()
            ->when($search, function (Builder $q, string $term) {
                $like = '%'.$term.'%';
                $q->where(function (Builder $inner) use ($like) {
                    $inner->where('name', 'like', $like)
                        ->orWhere('phone', 'like', $like);
                });
            })
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function all(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->query()->orderBy('name')->get();
    }

    public function find(int $id): Pharmacy
    {
        return $this->query()->with('debts')->findOrFail($id);
    }
}

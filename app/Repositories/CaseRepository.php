<?php

namespace App\Repositories;

use App\Models\DonationCase;
use App\Support\TenantContext;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class CaseRepository
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function query(): Builder
    {
        return DonationCase::query()
            ->where('cases.institution_id', $this->tenant->requireId());
    }

    public function paginate(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return $this->query()
            ->withCount('attachments')
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                $like = '%'.$term.'%';
                $q->where(function (Builder $inner) use ($like) {
                    $inner->where('title', 'like', $like)
                        ->orWhere('description', 'like', $like);
                });
            })
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function openCases(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->query()->where('status', DonationCase::STATUS_OPEN)->orderBy('title')->get();
    }

    public function find(int $id): DonationCase
    {
        return $this->query()->with(['attachments', 'creator:id,name'])->findOrFail($id);
    }

    public function dueRecurring(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->query()
            ->where('is_recurring', true)
            ->where('status', DonationCase::STATUS_OPEN)
            ->whereNotNull('next_due_on')
            ->whereDate('next_due_on', '<=', now()->toDateString())
            ->orderBy('next_due_on')
            ->get();
    }

    public function countByStatus(): array
    {
        return $this->query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total)
            ->all();
    }
}

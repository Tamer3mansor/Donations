<?php

namespace App\Models\Concerns;

use App\Models\Institution;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * كل جدول فيه institution_id بيستخدم الـ trait دي.
 * الـ Global Scope بيمنع أي query إنها تشوف بيانات جهة تانية،
 * حتى لو حد نسي شرط institution_id في الكود.
 */
trait BelongsToInstitution
{
    public static function bootBelongsToInstitution(): void
    {
        static::addGlobalScope('institution', function (Builder $builder): void {
            $tenant = app(TenantContext::class);

            if ($tenant->has()) {
                $builder->where(
                    $builder->getModel()->getTable().'.institution_id',
                    $tenant->id()
                );

                return;
            }

            // من غير جهة في السياق، ما ينفعش نرجع أي صف (إلا في الأوامر والاختبارات).
            if (! app()->runningInConsole()) {
                $builder->whereRaw('1 = 0');
            }
        });

        static::creating(function (self $model): void {
            if ($model->institution_id !== null) {
                return;
            }

            $tenant = app(TenantContext::class);

            if ($tenant->has()) {
                $model->institution_id = $tenant->id();
            }
        });
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }
}

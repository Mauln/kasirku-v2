<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Services\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder): void {
            $tenantId = app(TenantContext::class)->get();
            if ($tenantId !== null && $tenantId !== '') {
                $builder->where($builder->getModel()->getTable().'.tenant_id', $tenantId);
            }
        });

        static::creating(function (Model $model): void {
            if (! $model->getAttribute('tenant_id')) {
                $tenantId = app(TenantContext::class)->get();
                if ($tenantId !== null && $tenantId !== '') {
                    $model->setAttribute('tenant_id', $tenantId);
                }
            }
        });
    }
}

<?php

namespace App\Concerns;

use App\Models\Team;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Scope;

trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', new class implements Scope
        {
            public function apply(Builder $builder, Model $model): void
            {
                $tenant = app()->bound('currentTenant')
                    ? app('currentTenant')
                    : auth()->user()?->currentTeam;

                if (! $tenant) {
                    throw new \RuntimeException('A current tenant must be bound before querying tenant-scoped models.');
                }

                app()->instance('currentTenant', $tenant);

                $builder->where(
                    $model->qualifyColumn('tenant_id'),
                    $tenant->getKey(),
                );
            }
        });

        static::creating(function (Model $model): void {
            $model->setAttribute('tenant_id', static::currentTenant()->getKey());
        });
    }

    protected static function currentTenant(): Team
    {
        if (app()->bound('currentTenant')) {
            return app('currentTenant');
        }

        $tenant = auth()->user()?->currentTeam;

        if (! $tenant) {
            throw new \RuntimeException('A current tenant must be bound before using tenant-scoped models.');
        }

        app()->instance('currentTenant', $tenant);

        return $tenant;
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'tenant_id');
    }
}

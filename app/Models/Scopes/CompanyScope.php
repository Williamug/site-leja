<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * @template TModel of Model
 *
 * @implements Scope<TModel>
 */
class CompanyScope implements Scope
{
    /**
     * Restrict the query to the company in scope.
     *
     * A signed-in user with no company matches nothing, so a platform
     * administrator never sees tenant records by accident. With no user and no
     * explicit context (console, seeders) the query is left unscoped; tenant-aware
     * jobs use CompanyContext::runFor().
     *
     * @param  Builder<covariant TModel>  $builder
     * @param  TModel  $model
     */
    public function apply(Builder $builder, Model $model): void
    {
        $column = $model->qualifyColumn('company_id');

        if (CompanyContext::isCompanylessUser()) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $companyId = CompanyContext::id();

        if ($companyId !== null) {
            $builder->where($column, $companyId);
        }
    }
}

<?php

namespace App\Models\Concerns;

use App\Models\Company;
use App\Models\Scopes\CompanyContext;
use App\Models\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Confines a model to the company in scope and stamps company_id on create.
 *
 * Every model backed by a table with a company_id column uses this trait
 * (enforced by CompanyScopeCoverageTest). Relying on each query to remember a
 * where clause is how one company's figures end up in another's report.
 */
trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope(new CompanyScope);

        static::creating(function (Model $model): void {
            if ($model->getAttribute('company_id') === null) {
                $model->setAttribute('company_id', CompanyContext::id());
            }
        });
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Query across every company. For console commands and tests, and for a
     * lookup that is itself the proof of access (an invitation token, whose
     * holder has no company yet). Never for anything a user browses.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeAcrossAllCompanies(Builder $query): Builder
    {
        return $query->withoutGlobalScope(CompanyScope::class);
    }
}

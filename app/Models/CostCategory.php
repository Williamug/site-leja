<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Database\Factories\CostCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use LogicException;
use Williamug\Audited\Traits\Auditable;

/**
 * The company's one list of cost categories: budgets, requests and expense
 * lines all use it, so every figure rolls up along the same axis.
 *
 * System categories (Written-off advances, D6) are posted to by the system
 * only. They cannot be renamed, recoded or switched off, and users never
 * choose them.
 *
 * @property int $id
 * @property int $company_id
 * @property string $code
 * @property string $name
 * @property bool $is_system
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['code', 'name', 'is_active', 'sort_order'])]
class CostCategory extends Model
{
    /** @use HasFactory<CostCategoryFactory> */
    use Auditable, BelongsToCompany, HasFactory;

    public const WRITTEN_OFF_ADVANCES = 'WOA';

    protected string $auditModule = 'Cost Categories';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_system' => false,
        'is_active' => true,
        'sort_order' => 0,
    ];

    protected static function booted(): void
    {
        static::updating(function (CostCategory $category): void {
            if ($category->getOriginal('is_system') && $category->isDirty(['code', 'name', 'is_active', 'is_system'])) {
                throw new LogicException("{$category->name} is a system category and cannot be changed.");
            }
        });

        static::deleting(function (CostCategory $category): void {
            throw new LogicException('Cost categories are switched off, never deleted: past records refer to them.');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Categories a person may pick on a budget, request or expense line.
     *
     * @param  Builder<CostCategory>  $query
     */
    #[Scope]
    protected function selectable(Builder $query): void
    {
        $query->where('is_active', true)->where('is_system', false);
    }

    /**
     * @param  Builder<CostCategory>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }

    public function auditLabel(): string
    {
        return "Cost category {$this->code} {$this->name}";
    }
}

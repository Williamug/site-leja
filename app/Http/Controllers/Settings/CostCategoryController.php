<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\StoreCostCategoryRequest;
use App\Http\Requests\Settings\UpdateCostCategoryRequest;
use App\Models\CostCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CostCategoryController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('settings.manage');

        return Inertia::render('company/CostCategories', [
            'categories' => CostCategory::query()->ordered()->get()->map(fn (CostCategory $category): array => [
                'id' => $category->id,
                'code' => $category->code,
                'name' => $category->name,
                'is_system' => $category->is_system,
                'is_active' => $category->is_active,
            ]),
        ]);
    }

    public function store(StoreCostCategoryRequest $request): RedirectResponse
    {
        $category = new CostCategory($request->validated());
        $category->sort_order = (int) CostCategory::query()->where('is_system', false)->max('sort_order') + 10;
        $category->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$category->name} added."]);

        return to_route('cost-categories.index');
    }

    public function update(UpdateCostCategoryRequest $request, CostCategory $costCategory): RedirectResponse
    {
        $costCategory->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$costCategory->name} updated."]);

        return to_route('cost-categories.index');
    }
}

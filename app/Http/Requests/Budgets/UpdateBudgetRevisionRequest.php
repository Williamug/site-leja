<?php

namespace App\Http\Requests\Budgets;

use App\Models\BudgetRevision;
use App\Models\CostCategory;
use App\Models\Project;
use App\Models\Site;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * A draft revision's amounts: `categories` and `sites`, each keyed by id.
 * A blank amount means nothing budgeted. Categories must be ones a person
 * may pick (or already on the draft); sites must belong to the project.
 */
class UpdateBudgetRevisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $revision = $this->route('budgetRevision');

        return $revision instanceof BudgetRevision && $this->user()->can('update', $revision);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'categories' => ['present', 'array'],
            'categories.*' => ['nullable', 'regex:/^\d{1,16}(\.\d{1,2})?$/'],
            'sites' => ['present', 'array'],
            'sites.*' => ['nullable', 'regex:/^\d{1,16}(\.\d{1,2})?$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'categories.*.regex' => 'Enter an amount in shillings, for example 290000000.',
            'sites.*.regex' => 'Enter an amount in shillings, for example 290000000.',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var BudgetRevision $revision */
                $revision = $this->route('budgetRevision');
                /** @var Project $project */
                $project = $this->route('project');

                $allowedCategories = CostCategory::query()->selectable()->pluck('id')
                    ->merge($revision->lines()->pluck('cost_category_id'))
                    ->all();

                if (array_diff(array_keys($this->categoryAmounts()), $allowedCategories) !== []) {
                    $validator->errors()->add('categories', 'One of the cost categories cannot be budgeted.');
                }

                $projectSites = Site::query()->whereBelongsTo($project)->pluck('id')->all();

                if (array_diff(array_keys($this->siteAmounts()), $projectSites) !== []) {
                    $validator->errors()->add('sites', 'One of the sites is not part of this project.');
                }
            },
        ];
    }

    /**
     * @return array<int, string> cost_category_id => decimal amount
     */
    public function categoryAmounts(): array
    {
        return $this->amounts('categories');
    }

    /**
     * @return array<int, string> site_id => decimal amount
     */
    public function siteAmounts(): array
    {
        return $this->amounts('sites');
    }

    /**
     * @return array<int, string>
     */
    private function amounts(string $key): array
    {
        $amounts = [];

        foreach ((array) $this->input($key, []) as $id => $amount) {
            $amounts[(int) $id] = $amount === null || $amount === '' ? '0' : (string) $amount;
        }

        return $amounts;
    }
}

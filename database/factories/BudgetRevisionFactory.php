<?php

namespace Database\Factories;

use App\Enums\BudgetRevisionStatus;
use App\Models\BudgetRevision;
use App\Models\Project;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A draft revision with no lines. Use lines() to give it amounts, and the
 * status states to place it in the workflow.
 *
 * @extends Factory<BudgetRevision>
 */
class BudgetRevisionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'company_id' => fn (array $attributes) => Project::query()->acrossAllCompanies()->whereKey($attributes['project_id'])->value('company_id'),
            'revision_number' => 0,
            'reference' => fn (array $attributes) => 'REV-'.fake()->unique()->numerify('####').sprintf('-%02d', $attributes['revision_number']),
            'status' => BudgetRevisionStatus::Draft,
            'total_amount' => '0.00',
            'proposed_by' => fn (array $attributes) => User::factory()->state(['company_id' => $attributes['company_id']]),
        ];
    }

    public function forProject(Project $project, int $revisionNumber = 0): static
    {
        return $this->state(fn (array $attributes) => [
            'project_id' => $project->id,
            'company_id' => $project->company_id,
            'revision_number' => $revisionNumber,
        ]);
    }

    public function submitted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BudgetRevisionStatus::Submitted,
            'submitted_at' => now(),
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BudgetRevisionStatus::Approved,
            'submitted_at' => now()->subDay(),
            'decided_by' => User::factory()->state(['company_id' => $attributes['company_id']]),
            'decided_at' => now(),
        ]);
    }

    /**
     * Budget these amounts per cost category; the total follows.
     *
     * @param  array<int, string>  $amounts  cost_category_id => amount
     */
    public function lines(array $amounts): static
    {
        return $this
            ->state(fn (array $attributes) => ['total_amount' => Money::sum($amounts)->toDecimal()])
            ->afterCreating(function (BudgetRevision $revision) use ($amounts): void {
                foreach ($amounts as $categoryId => $amount) {
                    $revision->lines()->create(['cost_category_id' => $categoryId, 'amount' => $amount]);
                }
            });
    }
}

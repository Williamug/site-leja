<?php

namespace App\Http\Requests\Settings;

use App\Enums\ApprovalStage;
use App\Enums\OverdueAdvancePolicy;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The approval rules page, saved as a whole (settings.manage).
 *
 * Each tier sends its upper limit (whole shillings) and its steps; the last
 * tier sends no limit. Limits must rise from tier to tier, so the saved set
 * has no gaps or overlaps.
 */
class UpdateApprovalRulesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('settings.manage');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'tiers' => ['required', 'array', 'min:1', 'max:10'],
            'tiers.*.max' => ['nullable', 'regex:/^\d{1,16}$/'],
            'tiers.*.stages' => ['required', 'array', 'min:1'],
            'budget_alert_percent' => ['required', 'integer', 'between:50,100'],
            'accountability_days' => ['required', 'integer', 'between:1,60'],
            'accountability_reminder_days' => ['required', 'integer', 'min:0', 'lt:accountability_days'],
            'overdue_advance_policy' => ['required', Rule::enum(OverdueAdvancePolicy::class)],
        ];

        // A step may appear once per tier, so `distinct` is scoped to each tier.
        foreach (array_keys((array) $this->input('tiers', [])) as $index) {
            $rules["tiers.{$index}.stages.*"] = ['distinct', Rule::enum(ApprovalStage::class)];
        }

        return $rules;
    }

    /**
     * Limits rise, and only the last tier is open-ended.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $tiers = array_values($this->input('tiers', []));
            $last = count($tiers) - 1;
            $previous = 0;

            foreach ($tiers as $index => $tier) {
                $max = $tier['max'] ?? null;

                if ($index === $last) {
                    if ($max !== null && $max !== '') {
                        $validator->errors()->add("tiers.{$index}.max", 'The last tier has no upper limit.');
                    }

                    continue;
                }

                if ($max === null || $max === '') {
                    $validator->errors()->add("tiers.{$index}.max", 'Enter the upper limit for this tier.');

                    return;
                }

                if ((int) $max <= $previous) {
                    $validator->errors()->add("tiers.{$index}.max", 'Each limit must be above the one before.');

                    return;
                }

                $previous = (int) $max;
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tiers.*.max.regex' => 'Enter the limit in whole shillings.',
            'tiers.*.stages.required' => 'Every tier needs at least one approval step.',
            'tiers.*.stages.min' => 'Every tier needs at least one approval step.',
            'accountability_reminder_days.lt' => 'The reminder must come before the due date.',
        ];
    }

    /**
     * Tiers in chain order, steps sorted into PM → Finance → Director.
     *
     * @return array<int, array{max: string|null, stages: array<int, ApprovalStage>}>
     */
    public function tiers(): array
    {
        $order = array_flip(array_map(fn (ApprovalStage $stage) => $stage->value, ApprovalStage::cases()));

        return array_map(function (array $tier) use ($order): array {
            $stages = array_map(fn (string $stage) => ApprovalStage::from($stage), $tier['stages']);
            usort($stages, fn (ApprovalStage $a, ApprovalStage $b) => $order[$a->value] <=> $order[$b->value]);
            $max = $tier['max'] ?? null;

            return ['max' => $max === null || $max === '' ? null : (string) $max, 'stages' => $stages];
        }, array_values($this->validated('tiers')));
    }

    /**
     * @return array{budget_alert_percent: string, accountability_days: int, accountability_reminder_days: int, overdue_advance_policy: OverdueAdvancePolicy}
     */
    public function policies(): array
    {
        return [
            'budget_alert_percent' => (string) $this->integer('budget_alert_percent'),
            'accountability_days' => $this->integer('accountability_days'),
            'accountability_reminder_days' => $this->integer('accountability_reminder_days'),
            'overdue_advance_policy' => OverdueAdvancePolicy::from($this->string('overdue_advance_policy')->toString()),
        ];
    }
}

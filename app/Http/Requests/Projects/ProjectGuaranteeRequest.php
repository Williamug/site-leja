<?php

namespace App\Http\Requests\Projects;

use App\Enums\GuaranteeType;
use App\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Recording a guarantee, or changing one (an extension, or its release), is
 * part of keeping the project's contract details: projects.edit.
 */
class ProjectGuaranteeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project && $this->user()->can('update', $project);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(GuaranteeType::class)],
            'reference' => ['nullable', 'string', 'max:60'],
            'issuer' => ['nullable', 'string', 'max:255'],
            'amount' => ['required', 'regex:/^\d{1,16}(\.\d{1,2})?$/'],
            'issued_on' => ['nullable', 'date'],
            'expires_on' => ['required', 'date', 'after_or_equal:issued_on'],
            'released_on' => ['nullable', 'date', 'after_or_equal:issued_on', 'before_or_equal:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.regex' => 'Enter the guarantee amount, for example 535000000.',
            'expires_on.after_or_equal' => 'The expiry date cannot be before the issue date.',
            'released_on.before_or_equal' => 'The release date cannot be in the future.',
        ];
    }
}

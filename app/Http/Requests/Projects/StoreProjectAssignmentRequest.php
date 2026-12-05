<?php

namespace App\Http\Requests\Projects;

use App\Models\Project;
use App\Rules\ActiveCompanyUser;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project && $this->user()->can('assign', $project);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Project $project */
        $project = $this->route('project');

        return [
            'user_id' => ['required', new ActiveCompanyUser($this->user()->company_id)],
            'site_id' => ['nullable', 'integer', Rule::exists('sites', 'id')->where('project_id', $project->id)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['site_id.exists' => 'Choose a site of this project.'];
    }
}

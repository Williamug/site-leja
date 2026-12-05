<?php

namespace App\Http\Requests\Projects;

use App\Enums\SiteStatus;
use App\Models\Site;
use App\Rules\ActiveCompanyUser;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateSiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $site = $this->route('site');

        return $site instanceof Site && $this->user()->can('update', $site);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => Str::upper(trim($this->input('code')))]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['code.unique' => 'Another site on this project already uses this code.'];
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $site = $this->route('site');

        return [
            'code' => ['required', 'string', 'max:12', Rule::unique('sites', 'code')->where('project_id', $site instanceof Site ? $site->project_id : null)->ignore($site instanceof Site ? $site->id : null)],
            'name' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'site_manager_id' => ['nullable', new ActiveCompanyUser($this->user()->company_id)],
            'status' => ['required', Rule::enum(SiteStatus::class)],
        ];
    }
}

<?php

namespace App\Http\Requests\Projects;

use App\Enums\SiteStatus;
use App\Models\Site;
use App\Rules\ActiveCompanyUser;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $site = $this->route('site');

        return $site instanceof Site && $this->user()->can('update', $site);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'site_manager_id' => ['nullable', new ActiveCompanyUser($this->user()->company_id)],
            'status' => ['required', Rule::enum(SiteStatus::class)],
        ];
    }
}

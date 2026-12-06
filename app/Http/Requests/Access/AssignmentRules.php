<?php

namespace App\Http\Requests\Access;

/**
 * The projects and sites someone is given. UserService drops any that are
 * not the company's, or a site outside its project.
 */
class AssignmentRules
{
    /**
     * @return array<string, array<int, string>>
     */
    public static function rules(): array
    {
        return [
            'assignments' => ['nullable', 'array', 'max:200'],
            'assignments.*.project_id' => ['required', 'integer'],
            'assignments.*.site_id' => ['nullable', 'integer'],
        ];
    }
}

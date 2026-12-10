<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\OpportunityType;
use App\Enums\WorkMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListOpportunitiesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::enum(OpportunityType::class)],
            'work_mode' => ['nullable', Rule::enum(WorkMode::class)],
            'skill_id' => ['nullable', 'integer', 'exists:skills,id'],
            'min_salary' => ['nullable', 'integer', 'min:0'],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}

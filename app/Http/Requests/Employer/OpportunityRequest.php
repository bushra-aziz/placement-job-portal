<?php

namespace App\Http\Requests\Employer;

use App\Enums\OpportunityStatus;
use App\Enums\OpportunityType;
use App\Enums\WorkMode;
use App\Models\Opportunity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class OpportunityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $opportunity = $this->route('opportunity');

        return $opportunity instanceof Opportunity
            ? $this->user()->can('update', $opportunity)
            : $this->user()->can('create', Opportunity::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:10000'],
            'type' => ['required', Rule::enum(OpportunityType::class)],
            'work_mode' => ['required', Rule::enum(WorkMode::class)],
            'city' => ['nullable', 'required_unless:work_mode,remote', 'string', 'max:100'],
            'salary_min' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'salary_max' => ['nullable', 'integer', 'min:0', 'max:100000000', 'gte:salary_min'],
            'currency' => ['required', 'string', 'size:3', 'uppercase'],
            'closes_at' => ['nullable', 'date', 'after:today'],
            'status' => ['required', Rule::in([
                OpportunityStatus::Draft->value,
                OpportunityStatus::Published->value,
                OpportunityStatus::Closed->value,
            ])],
            'skills' => ['array', 'max:15'],
            'skills.*.id' => ['required', 'integer', 'distinct', Rule::exists('skills', 'id')],
            'skills.*.is_required' => ['required', 'boolean'],
        ];
    }

    /**
     * Only companies verified by an admin may publish.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $company = $this->user()->companies()->first();

                if ($this->input('status') === OpportunityStatus::Published->value && ! $company?->isVerified()) {
                    $validator->errors()->add('status', 'Your company must be verified by an admin before you can publish.');
                }
            },
        ];
    }
}

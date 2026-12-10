<?php

namespace App\Http\Requests\Candidate;

use App\Enums\EducationLevel;
use App\Models\CandidateProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertCandidateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        $profile = $this->user()->candidateProfile()->first();

        return $profile === null
            ? $this->user()->can('create', CandidateProfile::class)
            : $this->user()->can('update', $profile);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'headline' => ['required', 'string', 'max:150'],
            'summary' => ['nullable', 'string', 'max:5000'],
            'city' => ['nullable', 'string', 'max:100'],
            'experience_years' => ['required', 'integer', 'between:0,60'],
            'education_level' => ['nullable', Rule::enum(EducationLevel::class)],
            'is_public' => ['required', 'boolean'],
            'skills' => ['array', 'max:30'],
            'skills.*.id' => ['required', 'integer', 'distinct', Rule::exists('skills', 'id')],
            'skills.*.proficiency' => ['required', 'integer', 'between:1,5'],
        ];
    }
}

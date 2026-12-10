<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Application;
use Illuminate\Foundation\Http\FormRequest;

class ApplyRequest extends FormRequest
{
    /**
     * Candidate role, an existing profile and an active opportunity (ApplicationPolicy@create).
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', [Application::class, $this->route('opportunity')]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'cover_letter' => ['nullable', 'string', 'max:5000'],
        ];
    }
}

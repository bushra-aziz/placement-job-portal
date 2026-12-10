<?php

namespace App\Http\Resources\V1;

use App\Models\CandidateProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * resume_path is a private storage path and is never exposed.
 *
 * @mixin CandidateProfile
 */
class CandidateProfileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'headline' => $this->headline,
            'summary' => $this->summary,
            'city' => $this->city,
            'experience_years' => $this->experience_years,
            'education_level' => $this->education_level?->value,
            'is_public' => $this->is_public,
            'has_resume' => $this->resume_path !== null,
            'user' => new UserResource($this->whenLoaded('user')),
            'skills' => SkillResource::collection($this->whenLoaded('skills')),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

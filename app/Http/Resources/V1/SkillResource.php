<?php

namespace App\Http\Resources\V1;

use App\Models\Skill;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Skill
 */
class SkillResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'is_required' => $this->whenPivotLoaded('opportunity_skill', fn () => (bool) $this->pivot->is_required),
            'proficiency' => $this->whenPivotLoaded('candidate_skill', fn () => (int) $this->pivot->proficiency),
        ];
    }
}

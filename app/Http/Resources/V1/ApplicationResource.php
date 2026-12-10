<?php

namespace App\Http\Resources\V1;

use App\Models\Application;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Internal employer notes are only included for viewers allowed to see them.
 *
 * @mixin Application
 */
class ApplicationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $canSeeInternal = $request->user()?->can('viewInternalNotes', $this->resource) ?? false;

        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'cover_letter' => $this->cover_letter,
            'applied_at' => $this->created_at?->toIso8601String(),
            'withdrawn_at' => $this->withdrawn_at?->toIso8601String(),
            'opportunity' => new OpportunityResource($this->whenLoaded('opportunity')),
            'candidate' => new CandidateProfileResource($this->whenLoaded('candidate')),
            'history' => $this->whenLoaded('statusHistories', fn () => ApplicationStatusHistoryResource::collection(
                $canSeeInternal ? $this->statusHistories : $this->statusHistories->where('is_internal', false)->values()
            )),
        ];
    }
}

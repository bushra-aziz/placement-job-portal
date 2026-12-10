<?php

namespace App\Services;

use App\Enums\OpportunityStatus;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OpportunityService
{
    /**
     * @param  array<string, mixed>  $data  validated input
     */
    public function create(Company $company, User $poster, array $data): Opportunity
    {
        return DB::transaction(function () use ($company, $poster, $data) {
            $opportunity = new Opportunity(Arr::except($data, ['skills', 'status']));
            $opportunity->company()->associate($company);
            $opportunity->poster()->associate($poster);
            $opportunity->slug = $this->uniqueSlug($data['title']);
            $this->applyStatus($opportunity, OpportunityStatus::from($data['status']));
            $opportunity->save();

            $this->syncSkills($opportunity, $data['skills'] ?? []);

            return $opportunity;
        });
    }

    /**
     * @param  array<string, mixed>  $data  validated input
     */
    public function update(Opportunity $opportunity, array $data): Opportunity
    {
        return DB::transaction(function () use ($opportunity, $data) {
            $opportunity->fill(Arr::except($data, ['skills', 'status']));
            $this->applyStatus($opportunity, OpportunityStatus::from($data['status']));
            $opportunity->save();

            $this->syncSkills($opportunity, $data['skills'] ?? []);

            return $opportunity;
        });
    }

    /**
     * Archive + soft delete: applications keep pointing at a real row for history.
     */
    public function delete(Opportunity $opportunity): void
    {
        $opportunity->status = OpportunityStatus::Archived;
        $opportunity->save();
        $opportunity->delete();
    }

    private function applyStatus(Opportunity $opportunity, OpportunityStatus $status): void
    {
        $opportunity->status = $status;

        if ($status === OpportunityStatus::Published && $opportunity->published_at === null) {
            $opportunity->published_at = now();
        }
    }

    /**
     * @param  array<int, array{id: int, is_required: bool}>  $skills
     */
    private function syncSkills(Opportunity $opportunity, array $skills): void
    {
        $opportunity->skills()->sync(
            collect($skills)->mapWithKeys(fn (array $s) => [$s['id'] => ['is_required' => (bool) $s['is_required']]])
        );
    }

    private function uniqueSlug(string $title): string
    {
        return Str::slug($title).'-'.Str::lower(Str::random(8));
    }
}

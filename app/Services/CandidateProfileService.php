<?php

namespace App\Services;

use App\Models\CandidateProfile;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class CandidateProfileService
{
    /**
     * Create or update the candidate's single profile and sync their skills.
     *
     * @param  array<string, mixed>  $data  validated input
     */
    public function upsert(User $user, array $data): CandidateProfile
    {
        return DB::transaction(function () use ($user, $data) {
            // Query fresh instead of trusting a possibly stale cached relation.
            $profile = $user->candidateProfile()->first() ?? new CandidateProfile;
            $profile->fill(Arr::except($data, ['skills']));
            $profile->user()->associate($user);
            $profile->save();

            $profile->skills()->sync(
                collect($data['skills'] ?? [])->mapWithKeys(fn (array $s) => [$s['id'] => ['proficiency' => $s['proficiency']]])
            );

            $user->setRelation('candidateProfile', $profile);

            return $profile;
        });
    }

    public function delete(CandidateProfile $profile): void
    {
        $profile->delete();
    }
}

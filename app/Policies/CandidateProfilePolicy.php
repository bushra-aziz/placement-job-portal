<?php

namespace App\Policies;

use App\Models\CandidateProfile;
use App\Models\User;

class CandidateProfilePolicy
{
    public function create(User $user): bool
    {
        return $user->isCandidate() && $user->candidateProfile === null;
    }

    public function view(User $user, CandidateProfile $profile): bool
    {
        if ($profile->user_id === $user->id) {
            return true;
        }

        // Employers may see candidates who applied to one of their opportunities.
        return $user->isEmployer() && $profile->applications()
            ->whereHas('opportunity.company', fn ($q) => $q->where('owner_id', $user->id))
            ->exists();
    }

    public function update(User $user, CandidateProfile $profile): bool
    {
        return $user->isCandidate() && $profile->user_id === $user->id;
    }

    public function delete(User $user, CandidateProfile $profile): bool
    {
        return $this->update($user, $profile);
    }
}

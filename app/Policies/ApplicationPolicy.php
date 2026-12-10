<?php

namespace App\Policies;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Opportunity;
use App\Models\User;

class ApplicationPolicy
{
    /**
     * A candidate with a profile may apply to an active opportunity.
     * Duplicate applications are additionally blocked by UNIQUE(opportunity_id, candidate_id).
     */
    public function create(User $user, Opportunity $opportunity): bool
    {
        return $user->isCandidate()
            && $user->candidateProfile !== null
            && Opportunity::query()->active()->whereKey($opportunity->id)->exists();
    }

    public function viewAny(User $user): bool
    {
        return $user->isCandidate() || $user->isEmployer();
    }

    public function view(User $user, Application $application): bool
    {
        return $this->isApplicant($user, $application) || $this->ownsOpportunity($user, $application);
    }

    public function updateStatus(User $user, Application $application): bool
    {
        return $this->ownsOpportunity($user, $application);
    }

    public function withdraw(User $user, Application $application): bool
    {
        return $this->isApplicant($user, $application)
            && $application->status->canTransitionTo(ApplicationStatus::Withdrawn);
    }

    public function viewInternalNotes(User $user, Application $application): bool
    {
        return $this->ownsOpportunity($user, $application);
    }

    private function isApplicant(User $user, Application $application): bool
    {
        return $user->isCandidate() && $application->candidate->user_id === $user->id;
    }

    private function ownsOpportunity(User $user, Application $application): bool
    {
        return $user->isEmployer() && $application->opportunity->company->owner_id === $user->id;
    }
}

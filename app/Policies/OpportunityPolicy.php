<?php

namespace App\Policies;

use App\Enums\OpportunityStatus;
use App\Models\Opportunity;
use App\Models\User;

class OpportunityPolicy
{
    /**
     * Published opportunities are public; drafts/closed ones only for their owner.
     */
    public function view(?User $user, Opportunity $opportunity): bool
    {
        if ($opportunity->status === OpportunityStatus::Published) {
            return true;
        }

        return $user !== null && $this->ownsCompany($user, $opportunity);
    }

    public function create(User $user): bool
    {
        return $user->isEmployer() && $user->companies()->exists();
    }

    public function update(User $user, Opportunity $opportunity): bool
    {
        return $this->ownsCompany($user, $opportunity);
    }

    public function delete(User $user, Opportunity $opportunity): bool
    {
        return $this->ownsCompany($user, $opportunity);
    }

    public function publish(User $user, Opportunity $opportunity): bool
    {
        return $this->ownsCompany($user, $opportunity) && $opportunity->company->isVerified();
    }

    private function ownsCompany(User $user, Opportunity $opportunity): bool
    {
        return $user->isEmployer() && $opportunity->company->owner_id === $user->id;
    }
}

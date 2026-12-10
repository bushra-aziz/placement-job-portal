<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;

class CompanyPolicy
{
    public function create(User $user): bool
    {
        // MVP: one company per employer (see docs/ARCHITECTURE.md §9, open question 1).
        return $user->isEmployer() && ! $user->companies()->exists();
    }

    public function view(User $user, Company $company): bool
    {
        return $company->isOwnedBy($user);
    }

    public function update(User $user, Company $company): bool
    {
        return $company->isOwnedBy($user);
    }

    public function delete(User $user, Company $company): bool
    {
        return $company->isOwnedBy($user);
    }

    public function verify(User $user, Company $company): bool
    {
        return false; // admins only, granted by Gate::before
    }
}

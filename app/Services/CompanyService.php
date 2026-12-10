<?php

namespace App\Services;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Str;

class CompanyService
{
    /**
     * @param  array<string, mixed>  $data  validated input
     */
    public function create(User $owner, array $data): Company
    {
        $company = new Company($data);
        $company->owner()->associate($owner);
        $company->slug = $this->uniqueSlug($data['name']);
        $company->verified_at = null; // every new company waits for admin verification
        $company->save();

        return $company;
    }

    /**
     * @param  array<string, mixed>  $data  validated input
     */
    public function update(Company $company, array $data): Company
    {
        $company->fill($data);

        if ($company->isDirty('name')) {
            $company->slug = $this->uniqueSlug($data['name']);
        }

        $company->save();

        return $company;
    }

    public function delete(Company $company): void
    {
        // Soft delete: opportunities and applications stay for audit purposes.
        $company->delete();
    }

    private function uniqueSlug(string $name): string
    {
        return Str::slug($name).'-'.Str::lower(Str::random(5));
    }
}

<?php

namespace Tests\Feature\Employer;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyTest extends TestCase
{
    use RefreshDatabase;

    public function test_employer_can_create_a_company_that_starts_unverified(): void
    {
        $employer = User::factory()->employer()->create();

        $this->actingAs($employer)->post(route('employer.company.store'), [
            'name' => 'Synthetic Systems',
            'industry' => 'Software',
            'size' => '11-50',
            'website' => 'https://synthetic.example.com',
            'city' => 'Karachi',
        ])->assertSessionHasNoErrors();

        $company = $employer->companies()->firstOrFail();
        $this->assertSame('Synthetic Systems', $company->name);
        $this->assertNull($company->verified_at);
        $this->assertStringStartsWith('synthetic-systems-', $company->slug);
    }

    public function test_employer_cannot_create_a_second_company(): void
    {
        $employer = User::factory()->employer()->create();
        Company::factory()->for($employer, 'owner')->create();

        $this->actingAs($employer)
            ->post(route('employer.company.store'), ['name' => 'Second Co'])
            ->assertForbidden();
    }

    public function test_employer_cannot_update_or_delete_another_employers_company(): void
    {
        $other = Company::factory()->create();
        $employer = User::factory()->employer()->create();

        $this->actingAs($employer)->put(route('employer.company.update', $other), ['name' => 'Taken over'])->assertForbidden();
        $this->actingAs($employer)->delete(route('employer.company.destroy', $other))->assertForbidden();
        $this->assertNotSame('Taken over', $other->fresh()->name);
    }

    public function test_owner_can_update_and_delete_company(): void
    {
        $employer = User::factory()->employer()->create();
        $company = Company::factory()->for($employer, 'owner')->create();

        $this->actingAs($employer)->put(route('employer.company.update', $company), ['name' => 'Renamed Ltd'])->assertSessionHasNoErrors();
        $this->assertSame('Renamed Ltd', $company->fresh()->name);

        $this->actingAs($employer)->delete(route('employer.company.destroy', $company))->assertRedirect(route('dashboard'));
        $this->assertSoftDeleted($company);
    }

    public function test_verification_cannot_be_set_through_input(): void
    {
        $employer = User::factory()->employer()->create();

        $this->actingAs($employer)->post(route('employer.company.store'), [
            'name' => 'Self Verified',
            'verified_at' => now()->toDateTimeString(),
        ]);

        $this->assertNull($employer->companies()->firstOrFail()->verified_at);
    }
}

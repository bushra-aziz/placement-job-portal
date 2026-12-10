<?php

namespace Tests\Feature\Employer;

use App\Enums\OpportunityStatus;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpportunityAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private User $employerA;

    private User $employerB;

    private Opportunity $opportunityOfB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->employerA = User::factory()->employer()->create();
        Company::factory()->for($this->employerA, 'owner')->create();

        $this->employerB = User::factory()->employer()->create();
        $companyB = Company::factory()->for($this->employerB, 'owner')->create();
        $this->opportunityOfB = Opportunity::factory()->for($companyB)->create(['posted_by' => $this->employerB->id]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Junior Laravel Developer',
            'description' => 'Build features for a synthetic job portal.',
            'type' => 'full_time',
            'work_mode' => 'hybrid',
            'city' => 'Lahore',
            'salary_min' => 80000,
            'salary_max' => 120000,
            'currency' => 'PKR',
            'closes_at' => now()->addMonth()->toDateString(),
            'status' => 'published',
            'skills' => [],
        ], $overrides);
    }

    public function test_employer_a_gets_403_when_updating_employer_b_opportunity(): void
    {
        $this->actingAs($this->employerA)
            ->put(route('employer.opportunities.update', $this->opportunityOfB), $this->payload(['title' => 'Hijacked']))
            ->assertForbidden();

        $this->assertNotSame('Hijacked', $this->opportunityOfB->fresh()->title);
    }

    public function test_employer_a_gets_403_when_deleting_employer_b_opportunity(): void
    {
        $this->actingAs($this->employerA)
            ->delete(route('employer.opportunities.destroy', $this->opportunityOfB))
            ->assertForbidden();

        $this->assertNotSoftDeleted($this->opportunityOfB);
    }

    public function test_employer_a_gets_403_when_opening_edit_form_of_employer_b_opportunity(): void
    {
        $this->actingAs($this->employerA)
            ->get(route('employer.opportunities.edit', $this->opportunityOfB))
            ->assertForbidden();
    }

    public function test_candidate_cannot_reach_employer_routes(): void
    {
        $candidate = User::factory()->candidate()->create();

        $this->actingAs($candidate)->get(route('employer.opportunities.index'))->assertForbidden();
        $this->actingAs($candidate)->post(route('employer.opportunities.store'), $this->payload())->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('employer.opportunities.index'))->assertRedirect(route('login'));
    }

    public function test_owner_can_create_update_and_archive_an_opportunity(): void
    {
        $skill = Skill::factory()->create();

        $this->actingAs($this->employerA)
            ->post(route('employer.opportunities.store'), $this->payload(['skills' => [['id' => $skill->id, 'is_required' => true]]]))
            ->assertRedirect(route('employer.opportunities.index'));

        $opportunity = Opportunity::query()->where('posted_by', $this->employerA->id)->firstOrFail();
        $this->assertSame(OpportunityStatus::Published, $opportunity->status);
        $this->assertNotNull($opportunity->published_at);
        $this->assertSame($this->employerA->companies()->first()->id, $opportunity->company_id);
        $this->assertTrue($opportunity->skills()->whereKey($skill->id)->exists());

        $this->actingAs($this->employerA)
            ->put(route('employer.opportunities.update', $opportunity), $this->payload(['title' => 'Senior Laravel Developer']))
            ->assertRedirect(route('employer.opportunities.index'));
        $this->assertSame('Senior Laravel Developer', $opportunity->fresh()->title);

        $this->actingAs($this->employerA)
            ->delete(route('employer.opportunities.destroy', $opportunity))
            ->assertRedirect(route('employer.opportunities.index'));
        $this->assertSoftDeleted($opportunity);
    }

    public function test_index_only_lists_own_company_opportunities(): void
    {
        $this->actingAs($this->employerA)
            ->get(route('employer.opportunities.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Employer/Opportunities/Index')
                ->where('opportunities.total', 0));
    }

    public function test_company_and_poster_cannot_be_forged_through_input(): void
    {
        $companyOfB = $this->opportunityOfB->company_id;

        $this->actingAs($this->employerA)->post(
            route('employer.opportunities.store'),
            $this->payload(['company_id' => $companyOfB, 'posted_by' => $this->employerB->id])
        );

        $created = Opportunity::query()->where('posted_by', $this->employerA->id)->firstOrFail();
        $this->assertNotSame($companyOfB, $created->company_id);
    }

    public function test_unverified_company_cannot_publish_but_can_save_draft(): void
    {
        $employer = User::factory()->employer()->create();
        Company::factory()->unverified()->for($employer, 'owner')->create();

        $this->actingAs($employer)
            ->post(route('employer.opportunities.store'), $this->payload(['status' => 'published']))
            ->assertSessionHasErrors('status');

        $this->actingAs($employer)
            ->post(route('employer.opportunities.store'), $this->payload(['status' => 'draft']))
            ->assertSessionHasNoErrors();
    }

    public function test_salary_max_must_not_be_below_salary_min(): void
    {
        $this->actingAs($this->employerA)
            ->post(route('employer.opportunities.store'), $this->payload(['salary_min' => 200000, 'salary_max' => 100000]))
            ->assertSessionHasErrors('salary_max');
    }

    public function test_admin_can_update_any_opportunity(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertTrue($admin->can('update', $this->opportunityOfB));
    }
}

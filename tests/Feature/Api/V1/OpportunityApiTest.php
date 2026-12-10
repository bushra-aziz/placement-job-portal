<?php

namespace Tests\Feature\Api\V1;

use App\Http\Controllers\Api\V1\AuthController;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OpportunityApiTest extends TestCase
{
    use RefreshDatabase;

    private function employerWithCompany(bool $verified = true): User
    {
        $employer = User::factory()->employer()->create();
        ($verified ? Company::factory() : Company::factory()->unverified())->for($employer, 'owner')->create();

        return $employer;
    }

    private function actAs(User $user): void
    {
        Sanctum::actingAs($user, AuthController::abilitiesFor($user->role));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Junior Laravel Developer',
            'description' => 'Synthetic opportunity for API tests.',
            'type' => 'internship',
            'work_mode' => 'remote',
            'city' => null,
            'salary_min' => 50000,
            'salary_max' => 70000,
            'currency' => 'PKR',
            'closes_at' => now()->addMonth()->toDateString(),
            'status' => 'published',
            'skills' => [],
        ], $overrides);
    }

    public function test_public_index_lists_only_active_opportunities_with_pagination_meta(): void
    {
        Opportunity::factory()->count(3)->create();
        Opportunity::factory()->draft()->create();
        Opportunity::factory()->closed()->create();

        $this->getJson('/api/v1/opportunities?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonStructure([
                'data' => [['id', 'title', 'type', 'work_mode', 'salary' => ['min', 'max', 'currency'], 'status', 'company' => ['id', 'name', 'is_verified'], 'skills']],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ])
            ->assertJsonMissingPath('data.0.company.owner_id')
            ->assertJsonMissingPath('data.0.posted_by');
    }

    public function test_index_filters_by_skill_and_type(): void
    {
        $skill = Skill::factory()->create();
        $match = Opportunity::factory()->create(['type' => 'internship']);
        $match->skills()->attach($skill, ['is_required' => true]);
        Opportunity::factory()->create(['type' => 'internship']);

        $this->getJson("/api/v1/opportunities?skill_id={$skill->id}&type=internship")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    }

    public function test_invalid_filter_returns_422(): void
    {
        $this->getJson('/api/v1/opportunities?type=freelance')->assertUnprocessable()->assertJsonValidationErrors('type');
    }

    public function test_show_returns_404_for_missing_or_unpublished_without_leaking_model_names(): void
    {
        $draft = Opportunity::factory()->draft()->create();

        $this->getJson('/api/v1/opportunities/999999')->assertNotFound()->assertExactJson(['message' => 'Resource not found.']);
        $this->getJson("/api/v1/opportunities/{$draft->id}")->assertNotFound();
    }

    public function test_employer_creates_opportunity_with_201(): void
    {
        $employer = $this->employerWithCompany();
        $this->actAs($employer);

        $this->postJson('/api/v1/opportunities', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.title', 'Junior Laravel Developer')
            ->assertJsonPath('data.status', 'published')
            ->assertJsonPath('data.company.id', $employer->companies()->first()->id);
    }

    public function test_create_validation_returns_422_error_contract(): void
    {
        $this->actAs($this->employerWithCompany());

        $this->postJson('/api/v1/opportunities', $this->payload(['title' => '', 'salary_min' => 90000, 'salary_max' => 1000]))
            ->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors' => ['title', 'salary_max']]);
    }

    public function test_unverified_company_cannot_publish(): void
    {
        $this->actAs($this->employerWithCompany(verified: false));

        $this->postJson('/api/v1/opportunities', $this->payload())->assertUnprocessable()->assertJsonValidationErrors('status');
    }

    public function test_employer_a_gets_403_on_employer_b_opportunity(): void
    {
        $employerB = $this->employerWithCompany();
        $opportunityOfB = Opportunity::factory()->for($employerB->companies()->first())->create(['posted_by' => $employerB->id]);

        $this->actAs($this->employerWithCompany());

        $this->putJson("/api/v1/opportunities/{$opportunityOfB->id}", $this->payload(['title' => 'Hijacked']))
            ->assertForbidden()
            ->assertExactJson(['message' => 'This action is unauthorized.']);
        $this->deleteJson("/api/v1/opportunities/{$opportunityOfB->id}")->assertForbidden();

        $this->assertNotSame('Hijacked', $opportunityOfB->fresh()->title);
        $this->assertNotSoftDeleted($opportunityOfB);
    }

    public function test_owner_updates_with_200_and_deletes_with_204(): void
    {
        $employer = $this->employerWithCompany();
        $opportunity = Opportunity::factory()->for($employer->companies()->first())->create(['posted_by' => $employer->id]);
        $this->actAs($employer);

        $this->putJson("/api/v1/opportunities/{$opportunity->id}", $this->payload(['title' => 'Updated title']))
            ->assertOk()
            ->assertJsonPath('data.title', 'Updated title');

        $this->deleteJson("/api/v1/opportunities/{$opportunity->id}")->assertNoContent();
        $this->assertSoftDeleted($opportunity);
    }

    public function test_candidate_token_cannot_create_opportunities(): void
    {
        $this->actAs(User::factory()->candidate()->create());

        $this->postJson('/api/v1/opportunities', $this->payload())->assertForbidden();
    }

    public function test_employer_token_without_write_ability_is_rejected(): void
    {
        Sanctum::actingAs($this->employerWithCompany(), ['applications:read']);

        $this->postJson('/api/v1/opportunities', $this->payload())->assertForbidden();
    }

    public function test_missing_token_returns_401(): void
    {
        $this->postJson('/api/v1/opportunities', $this->payload())->assertUnauthorized();
    }
}

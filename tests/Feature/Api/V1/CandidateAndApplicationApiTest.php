<?php

namespace Tests\Feature\Api\V1;

use App\Http\Controllers\Api\V1\AuthController;
use App\Models\Application;
use App\Models\CandidateProfile;
use App\Models\Opportunity;
use App\Models\Skill;
use App\Models\User;
use App\Services\ApplicationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CandidateAndApplicationApiTest extends TestCase
{
    use RefreshDatabase;

    private function actAs(User $user): void
    {
        Sanctum::actingAs($user, AuthController::abilitiesFor($user->role));
    }

    public function test_profile_get_returns_404_before_creation_then_put_creates_with_201_and_updates_with_200(): void
    {
        $candidate = User::factory()->candidate()->create();
        $skill = Skill::factory()->create();
        $this->actAs($candidate);

        $this->getJson('/api/v1/candidate/profile')->assertNotFound();

        $body = ['headline' => 'Junior Developer', 'experience_years' => 1, 'is_public' => true, 'skills' => [['id' => $skill->id, 'proficiency' => 4]]];
        $this->putJson('/api/v1/candidate/profile', $body)
            ->assertCreated()
            ->assertJsonPath('data.skills.0.proficiency', 4)
            ->assertJsonMissingPath('data.resume_path')
            ->assertJsonMissingPath('data.user.password');

        $this->putJson('/api/v1/candidate/profile', ['headline' => 'Mid Developer'] + $body)->assertOk()->assertJsonPath('data.headline', 'Mid Developer');
        $this->getJson('/api/v1/candidate/profile')->assertOk()->assertJsonPath('data.headline', 'Mid Developer');
    }

    public function test_profile_validation_returns_422(): void
    {
        $this->actAs(User::factory()->candidate()->create());

        $this->putJson('/api/v1/candidate/profile', ['experience_years' => 99])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['headline', 'experience_years', 'is_public']);
    }

    public function test_employer_cannot_use_candidate_profile_endpoint(): void
    {
        $this->actAs(User::factory()->employer()->create());

        $this->getJson('/api/v1/candidate/profile')->assertForbidden();
    }

    public function test_apply_returns_201_then_409_on_duplicate(): void
    {
        $profile = CandidateProfile::factory()->create();
        $opportunity = Opportunity::factory()->create();
        $this->actAs($profile->user);

        $this->postJson("/api/v1/opportunities/{$opportunity->id}/apply", ['cover_letter' => 'Synthetic cover letter.'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'submitted')
            ->assertJsonPath('data.opportunity.id', $opportunity->id)
            ->assertJsonPath('data.history.0.to_status', 'submitted');

        $this->postJson("/api/v1/opportunities/{$opportunity->id}/apply")
            ->assertStatus(409)
            ->assertExactJson(['message' => ApplicationService::DUPLICATE_MESSAGE]);

        $this->assertSame(1, Application::count());
    }

    public function test_apply_to_draft_or_without_profile_is_403_and_unknown_is_404(): void
    {
        $profile = CandidateProfile::factory()->create();
        $draft = Opportunity::factory()->draft()->create();
        $this->actAs($profile->user);

        $this->postJson("/api/v1/opportunities/{$draft->id}/apply")->assertForbidden();
        $this->postJson('/api/v1/opportunities/999999/apply')->assertNotFound();

        $this->actAs(User::factory()->candidate()->create()); // no profile yet
        $this->postJson('/api/v1/opportunities/'.Opportunity::factory()->create()->id.'/apply')->assertForbidden();
    }

    public function test_employer_cannot_apply(): void
    {
        $this->actAs(User::factory()->employer()->create());

        $this->postJson('/api/v1/opportunities/'.Opportunity::factory()->create()->id.'/apply')->assertForbidden();
    }

    public function test_applications_index_is_scoped_per_persona_and_hides_internal_notes_from_candidates(): void
    {
        $mine = Application::factory()->create();
        $mine->statusHistories()->create(['to_status' => 'submitted', 'changed_by' => $mine->candidate->user_id]);
        $mine->statusHistories()->create([
            'from_status' => 'submitted', 'to_status' => 'under_review',
            'changed_by' => $mine->opportunity->posted_by, 'note' => 'Internal: strong SQL', 'is_internal' => true,
        ]);
        Application::factory()->count(2)->create(); // other people's

        $candidateUser = $mine->candidate->user;
        $this->actAs($candidateUser);
        $this->getJson('/api/v1/applications')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonCount(1, 'data.0.history')
            ->assertJsonMissing(['note' => 'Internal: strong SQL']);

        $employer = User::find($mine->opportunity->posted_by);
        $this->actAs($employer);
        $this->getJson('/api/v1/applications')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonCount(2, 'data.0.history')
            ->assertJsonPath('data.0.history.1.note', 'Internal: strong SQL')
            ->assertJsonStructure(['meta' => ['total'], 'links']);
    }
}

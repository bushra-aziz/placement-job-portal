<?php

namespace Tests\Feature\Candidate;

use App\Models\CandidateProfile;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CandidateProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_candidate_can_create_profile_with_skills(): void
    {
        $candidate = User::factory()->candidate()->create();
        [$php, $vue] = Skill::factory()->count(2)->create();

        $this->actingAs($candidate)->put(route('candidate.profile.update'), [
            'headline' => 'Junior Full-Stack Developer',
            'summary' => 'Synthetic summary.',
            'city' => 'Islamabad',
            'experience_years' => 1,
            'education_level' => 'bachelors',
            'is_public' => true,
            'skills' => [
                ['id' => $php->id, 'proficiency' => 4],
                ['id' => $vue->id, 'proficiency' => 2],
            ],
        ])->assertRedirect(route('candidate.profile.edit'));

        $profile = $candidate->candidateProfile()->firstOrFail();
        $this->assertSame('Junior Full-Stack Developer', $profile->headline);
        $this->assertSame(4, (int) $profile->skills()->find($php->id)->pivot->proficiency);
    }

    public function test_candidate_can_update_and_delete_own_profile(): void
    {
        $profile = CandidateProfile::factory()->create();

        $this->actingAs($profile->user)->put(route('candidate.profile.update'), [
            'headline' => 'Updated headline',
            'experience_years' => 3,
            'is_public' => false,
            'skills' => [],
        ])->assertSessionHasNoErrors();

        $this->assertSame('Updated headline', $profile->fresh()->headline);
        $this->assertSame(1, CandidateProfile::count());

        $this->actingAs($profile->user)->delete(route('candidate.profile.destroy'))->assertRedirect();
        $this->assertModelMissing($profile);
    }

    public function test_invalid_proficiency_is_rejected(): void
    {
        $candidate = User::factory()->candidate()->create();
        $skill = Skill::factory()->create();

        $this->actingAs($candidate)->put(route('candidate.profile.update'), [
            'headline' => 'Dev',
            'experience_years' => 1,
            'is_public' => true,
            'skills' => [['id' => $skill->id, 'proficiency' => 9]],
        ])->assertSessionHasErrors('skills.0.proficiency');
    }

    public function test_employer_cannot_access_candidate_profile_routes(): void
    {
        $employer = User::factory()->employer()->create();

        $this->actingAs($employer)->get(route('candidate.profile.edit'))->assertForbidden();
        $this->actingAs($employer)->put(route('candidate.profile.update'), ['headline' => 'x'])->assertForbidden();
    }
}

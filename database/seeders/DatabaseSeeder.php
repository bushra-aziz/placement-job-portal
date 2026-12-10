<?php

namespace Database\Seeders;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\CandidateProfile;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Synthetic-data policy: every record seeded here is FAKE.
 * Use Faker / factories and reserved domains (example.com, example.test) only.
 * Never seed real names, emails, phone numbers, CVs or passwords.
 *
 * Local demo logins (password for all: "password"):
 *   admin@example.com, employer@example.com, employer2@example.com, demo@example.com
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    private const SKILLS = [
        'PHP', 'Laravel', 'Vue.js', 'JavaScript', 'TypeScript', 'MySQL', 'Tailwind CSS',
        'Git', 'REST APIs', 'Docker', 'Linux', 'Python', 'React', 'Node.js', 'Figma',
        'Unit Testing', 'Communication', 'Problem Solving', 'SQL', 'AWS',
    ];

    public function run(): void
    {
        $skills = $this->seedSkills();

        // Fixed demo accounts.
        User::factory()->admin()->create(['name' => 'Demo Admin', 'email' => 'admin@example.com']);
        $demoEmployer = User::factory()->employer()->create(['name' => 'Demo Employer', 'email' => 'employer@example.com']);
        $demoCandidate = User::factory()->candidate()->create(['name' => 'Demo Candidate', 'email' => 'demo@example.com']);
        // Second fixed employer, used to demonstrate cross-tenant 403s (Postman collection, docs/API.md).
        $secondEmployer = User::factory()->employer()->create(['name' => 'Second Employer', 'email' => 'employer2@example.com']);

        // Companies: the demo employer's verified company, 3 more verified, 1 pending verification.
        $companies = collect([Company::factory()->for($demoEmployer, 'owner')->create(['name' => 'Demo Tech Labs', 'slug' => 'demo-tech-labs'])])
            ->push(Company::factory()->for($secondEmployer, 'owner')->create(['name' => 'Second Synthetic Co', 'slug' => 'second-synthetic-co']))
            ->merge(Company::factory()->count(2)->create())
            ->push(Company::factory()->unverified()->create());

        // Opportunities with mixed statuses, each tagged with 3–6 skills.
        $opportunities = $companies->flatMap(function (Company $company) use ($skills) {
            $published = Opportunity::factory()->count(6)->for($company)->create(['posted_by' => $company->owner_id]);
            Opportunity::factory()->draft()->for($company)->create(['posted_by' => $company->owner_id]);
            Opportunity::factory()->closed()->for($company)->create(['posted_by' => $company->owner_id]);

            $published->each(fn (Opportunity $o) => $o->skills()->attach(
                $skills->random(fake()->numberBetween(3, 6))->mapWithKeys(fn (Skill $s) => [$s->id => ['is_required' => fake()->boolean(70)]])
            ));

            return $company->isVerified() ? $published : collect();
        });

        // Candidates (demo + 30 synthetic), each with 3–8 skills.
        $profiles = collect([CandidateProfile::factory()->for($demoCandidate)->create(['headline' => 'Aspiring Full-Stack Developer'])])
            ->merge(CandidateProfile::factory()->count(30)->create());

        $profiles->each(fn (CandidateProfile $p) => $p->skills()->attach(
            $skills->random(fake()->numberBetween(3, 8))->mapWithKeys(fn (Skill $s) => [$s->id => ['proficiency' => fake()->numberBetween(1, 5)]])
        ));

        $this->seedApplications($profiles, $opportunities);
    }

    /**
     * @return Collection<int, Skill>
     */
    private function seedSkills(): Collection
    {
        return collect(self::SKILLS)->map(fn (string $name) => Skill::create(['name' => $name, 'slug' => Str::slug($name)]));
    }

    /**
     * Each candidate applies to a few distinct opportunities (never twice to the same one),
     * and every status is reached by replaying valid pipeline transitions into the history table.
     *
     * @param  Collection<int, CandidateProfile>  $profiles
     * @param  Collection<int, Opportunity>  $opportunities
     */
    private function seedApplications(Collection $profiles, Collection $opportunities): void
    {
        $paths = [
            [],
            [ApplicationStatus::UnderReview],
            [ApplicationStatus::UnderReview, ApplicationStatus::Shortlisted],
            [ApplicationStatus::UnderReview, ApplicationStatus::Shortlisted, ApplicationStatus::Interview],
            [ApplicationStatus::UnderReview, ApplicationStatus::Shortlisted, ApplicationStatus::Interview, ApplicationStatus::Offered, ApplicationStatus::Hired],
            [ApplicationStatus::UnderReview, ApplicationStatus::Rejected],
            [ApplicationStatus::Withdrawn],
        ];

        foreach ($profiles as $profile) {
            foreach ($opportunities->random(min(4, $opportunities->count())) as $opportunity) {
                $application = new Application(['cover_letter' => fake()->paragraph()]);
                $application->opportunity()->associate($opportunity);
                $application->candidate()->associate($profile);
                $application->status = ApplicationStatus::Submitted;
                $application->save();

                $application->statusHistories()->create([
                    'from_status' => null,
                    'to_status' => ApplicationStatus::Submitted,
                    'changed_by' => $profile->user_id,
                ]);

                $current = ApplicationStatus::Submitted;
                foreach (fake()->randomElement($paths) as $next) {
                    $application->statusHistories()->create([
                        'from_status' => $current,
                        'to_status' => $next,
                        'changed_by' => $next === ApplicationStatus::Withdrawn ? $profile->user_id : $opportunity->posted_by,
                        'note' => $next === ApplicationStatus::Withdrawn ? null : fake()->optional()->sentence(),
                        'is_internal' => $next !== ApplicationStatus::Withdrawn && fake()->boolean(30),
                    ]);
                    $current = $next;
                }

                $application->status = $current;
                $application->withdrawn_at = $current === ApplicationStatus::Withdrawn ? now() : null;
                $application->save();
            }
        }
    }
}

<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\Opportunity;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class DatabaseIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_runs_and_creates_synthetic_demo_accounts(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertTrue(User::firstWhere('email', 'admin@example.com')->isAdmin());
        $this->assertTrue(User::firstWhere('email', 'employer@example.com')->isEmployer());
        $this->assertTrue(User::firstWhere('email', 'demo@example.com')->isCandidate());
        $this->assertSame(0, User::query()->where('email', 'not like', '%example.%')->count());
        $this->assertGreaterThan(0, Opportunity::query()->active()->count());
    }

    public function test_database_rejects_duplicate_application_for_same_opportunity_and_candidate(): void
    {
        $application = Application::factory()->create();

        $this->expectException(UniqueConstraintViolationException::class);

        Application::factory()->create([
            'opportunity_id' => $application->opportunity_id,
            'candidate_id' => $application->candidate_id,
        ]);
    }

    public function test_status_history_is_append_only(): void
    {
        $application = Application::factory()->create();
        $history = $application->statusHistories()->create([
            'from_status' => null,
            'to_status' => ApplicationStatus::Submitted,
            'changed_by' => $application->candidate->user_id,
        ]);

        $this->expectException(LogicException::class);
        $history->update(['note' => 'tampered']);
    }

    public function test_status_history_cannot_be_deleted(): void
    {
        $application = Application::factory()->create();
        $history = $application->statusHistories()->create([
            'to_status' => ApplicationStatus::Submitted,
            'changed_by' => $application->candidate->user_id,
        ]);

        $this->expectException(LogicException::class);
        $history->delete();

        $this->assertSame(1, ApplicationStatusHistory::count());
    }

    public function test_active_scope_excludes_drafts_closed_and_expired(): void
    {
        $live = Opportunity::factory()->create();
        Opportunity::factory()->draft()->create();
        Opportunity::factory()->closed()->create();
        Opportunity::factory()->create(['closes_at' => now()->subDay()]);

        $this->assertSame([$live->id], Opportunity::query()->active()->pluck('id')->all());
    }

    public function test_for_company_scope_filters_by_company(): void
    {
        $mine = Opportunity::factory()->create();
        Opportunity::factory()->create();

        $this->assertSame([$mine->id], Opportunity::query()->forCompany($mine->company_id)->pluck('id')->all());
    }
}

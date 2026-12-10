<?php

namespace Tests\Unit;

use App\Enums\ApplicationStatus;
use PHPUnit\Framework\TestCase;

class ApplicationStatusTest extends TestCase
{
    public function test_happy_path_transitions_are_allowed(): void
    {
        $this->assertTrue(ApplicationStatus::Submitted->canTransitionTo(ApplicationStatus::UnderReview));
        $this->assertTrue(ApplicationStatus::Interview->canTransitionTo(ApplicationStatus::Offered));
        $this->assertTrue(ApplicationStatus::Offered->canTransitionTo(ApplicationStatus::Hired));
    }

    public function test_skipping_steps_and_leaving_terminal_states_is_rejected(): void
    {
        $this->assertFalse(ApplicationStatus::Submitted->canTransitionTo(ApplicationStatus::Hired));
        $this->assertFalse(ApplicationStatus::Offered->canTransitionTo(ApplicationStatus::Withdrawn));
        $this->assertFalse(ApplicationStatus::Rejected->canTransitionTo(ApplicationStatus::UnderReview));
        $this->assertTrue(ApplicationStatus::Hired->isTerminal());
    }
}

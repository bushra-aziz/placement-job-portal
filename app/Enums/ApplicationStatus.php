<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case Shortlisted = 'shortlisted';
    case Interview = 'interview';
    case Offered = 'offered';
    case Hired = 'hired';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';

    /**
     * Single source of truth for the application pipeline (docs/ARCHITECTURE.md §4.6).
     */
    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }

    /**
     * @return list<self>
     */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Submitted => [self::UnderReview, self::Rejected, self::Withdrawn],
            self::UnderReview => [self::Shortlisted, self::Rejected, self::Withdrawn],
            self::Shortlisted => [self::Interview, self::Rejected, self::Withdrawn],
            self::Interview => [self::Offered, self::Rejected, self::Withdrawn],
            self::Offered => [self::Hired, self::Rejected],
            self::Hired, self::Rejected, self::Withdrawn => [],
        };
    }

    public function isTerminal(): bool
    {
        return $this->allowedNext() === [];
    }
}

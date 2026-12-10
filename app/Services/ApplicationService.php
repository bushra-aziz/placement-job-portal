<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ApplicationService
{
    public const DUPLICATE_MESSAGE = 'You have already applied to this opportunity.';

    /**
     * Submit an application and record the first history entry in one transaction.
     * UNIQUE(opportunity_id, candidate_id) is the real guard against double-submits;
     * the pre-check only gives a fast, friendly answer in the common case.
     *
     * @param  array{cover_letter?: string|null}  $data  validated input
     *
     * @throws ConflictHttpException when the candidate already applied (HTTP 409)
     */
    public function apply(User $candidateUser, Opportunity $opportunity, array $data): Application
    {
        $profile = $candidateUser->candidateProfile;

        if ($profile->applications()->where('opportunity_id', $opportunity->id)->exists()) {
            throw new ConflictHttpException(self::DUPLICATE_MESSAGE);
        }

        try {
            return DB::transaction(function () use ($candidateUser, $profile, $opportunity, $data) {
                $application = new Application(['cover_letter' => $data['cover_letter'] ?? null]);
                $application->opportunity()->associate($opportunity);
                $application->candidate()->associate($profile);
                $application->status = ApplicationStatus::Submitted;
                $application->resume_path = $profile->resume_path; // snapshot at apply time
                $application->save();

                $application->statusHistories()->create([
                    'from_status' => null,
                    'to_status' => ApplicationStatus::Submitted,
                    'changed_by' => $candidateUser->id,
                ]);

                return $application;
            });
        } catch (UniqueConstraintViolationException) {
            // Lost the race against a concurrent request from the same candidate.
            throw new ConflictHttpException(self::DUPLICATE_MESSAGE);
        }
    }
}

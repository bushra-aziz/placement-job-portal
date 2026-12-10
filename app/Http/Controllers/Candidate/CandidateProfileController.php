<?php

namespace App\Http\Controllers\Candidate;

use App\Enums\EducationLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Candidate\UpsertCandidateProfileRequest;
use App\Models\Skill;
use App\Services\CandidateProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CandidateProfileController extends Controller
{
    public function __construct(private readonly CandidateProfileService $profiles) {}

    public function edit(Request $request): Response
    {
        $profile = $request->user()->candidateProfile?->load('skills:id,name');

        return Inertia::render('Candidate/Profile/Edit', [
            'profile' => $profile,
            'skills' => Skill::query()->orderBy('name')->get(['id', 'name']),
            'educationLevels' => array_column(EducationLevel::cases(), 'value'),
        ]);
    }

    public function update(UpsertCandidateProfileRequest $request): RedirectResponse
    {
        $this->profiles->upsert($request->user(), $request->validated());

        return to_route('candidate.profile.edit')->with('status', 'profile-saved');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $profile = $request->user()->candidateProfile;
        abort_if($profile === null, 404);
        Gate::authorize('delete', $profile);

        $this->profiles->delete($profile);

        return to_route('candidate.profile.edit')->with('status', 'profile-deleted');
    }
}

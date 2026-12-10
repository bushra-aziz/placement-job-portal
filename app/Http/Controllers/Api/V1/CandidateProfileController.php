<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Candidate\UpsertCandidateProfileRequest;
use App\Http\Resources\V1\CandidateProfileResource;
use App\Services\CandidateProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CandidateProfileController extends Controller
{
    public function __construct(private readonly CandidateProfileService $profiles) {}

    public function show(Request $request): CandidateProfileResource|JsonResponse
    {
        $profile = $request->user()->candidateProfile;

        if ($profile === null) {
            return response()->json(['message' => 'Candidate profile not created yet.'], Response::HTTP_NOT_FOUND);
        }

        return new CandidateProfileResource($profile->load(['user', 'skills']));
    }

    /**
     * Upsert: 201 when the profile is created by this call, 200 when it is updated.
     */
    public function update(UpsertCandidateProfileRequest $request): JsonResponse
    {
        $created = $request->user()->candidateProfile()->doesntExist();
        $profile = $this->profiles->upsert($request->user(), $request->validated());

        return (new CandidateProfileResource($profile->load(['user', 'skills'])))
            ->response()
            ->setStatusCode($created ? Response::HTTP_CREATED : Response::HTTP_OK);
    }
}

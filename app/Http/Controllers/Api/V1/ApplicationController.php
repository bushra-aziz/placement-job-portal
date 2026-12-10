<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ApplyRequest;
use App\Http\Resources\V1\ApplicationResource;
use App\Models\Application;
use App\Models\Opportunity;
use App\Services\ApplicationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ApplicationController extends Controller
{
    public function __construct(private readonly ApplicationService $applications) {}

    /**
     * 201 on success, 403 if not allowed to apply (role/profile/opportunity not open),
     * 409 if this candidate already applied, 422 on validation errors.
     */
    public function store(ApplyRequest $request, Opportunity $opportunity): JsonResponse
    {
        $application = $this->applications->apply($request->user(), $opportunity, $request->validated());

        return (new ApplicationResource($application->load(['opportunity.company', 'statusHistories'])))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Candidates see their own applications; employers see applications to their own opportunities.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Application::class);

        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(ApplicationStatus::class)],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ]);
        $user = $request->user();

        $paginator = Application::query()
            ->when($user->isCandidate(), fn (Builder $q) => $q->where('candidate_id', $user->candidateProfile?->id ?? 0))
            ->when($user->isEmployer(), fn (Builder $q) => $q->whereHas(
                'opportunity.company', fn (Builder $c) => $c->where('owner_id', $user->id)
            ))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->with(['opportunity.company', 'candidate.user', 'statusHistories'])
            ->latest()
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return ApplicationResource::collection($paginator);
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListOpportunitiesRequest;
use App\Http\Requests\Employer\OpportunityRequest;
use App\Http\Resources\V1\OpportunityResource;
use App\Models\Opportunity;
use App\Services\OpportunityService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class OpportunityController extends Controller
{
    public function __construct(private readonly OpportunityService $opportunities) {}

    /**
     * Public, paginated list of active opportunities with optional filters.
     */
    public function index(ListOpportunitiesRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $paginator = Opportunity::query()
            ->active()
            ->with(['company', 'skills'])
            ->when($filters['q'] ?? null, fn (Builder $q, string $term) => $q->where(
                fn (Builder $w) => $w->where('title', 'like', "%{$term}%")->orWhere('description', 'like', "%{$term}%")
            ))
            ->when($filters['city'] ?? null, fn (Builder $q, string $city) => $q->where('city', $city))
            ->when($filters['type'] ?? null, fn (Builder $q, string $type) => $q->where('type', $type))
            ->when($filters['work_mode'] ?? null, fn (Builder $q, string $mode) => $q->where('work_mode', $mode))
            ->when($filters['min_salary'] ?? null, fn (Builder $q, int $min) => $q->where('salary_max', '>=', $min))
            ->when($filters['skill_id'] ?? null, fn (Builder $q, int $skill) => $q->whereHas('skills', fn (Builder $s) => $s->whereKey($skill)))
            ->latest('published_at')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return OpportunityResource::collection($paginator);
    }

    /**
     * Published opportunities are public. Drafts/closed ones are visible to their owner only;
     * everyone else gets 404 so their existence is not leaked.
     */
    public function show(Opportunity $opportunity): OpportunityResource
    {
        abort_unless(Gate::forUser(auth('sanctum')->user())->allows('view', $opportunity), Response::HTTP_NOT_FOUND);

        return new OpportunityResource($opportunity->load(['company', 'skills']));
    }

    public function store(OpportunityRequest $request): JsonResponse
    {
        $company = $request->user()->companies()->firstOrFail();
        $opportunity = $this->opportunities->create($company, $request->user(), $request->validated());

        return (new OpportunityResource($opportunity->load(['company', 'skills'])))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(OpportunityRequest $request, Opportunity $opportunity): OpportunityResource
    {
        $opportunity = $this->opportunities->update($opportunity, $request->validated());

        return new OpportunityResource($opportunity->load(['company', 'skills']));
    }

    public function destroy(Opportunity $opportunity): Response
    {
        Gate::authorize('delete', $opportunity);

        $this->opportunities->delete($opportunity);

        return response()->noContent();
    }
}

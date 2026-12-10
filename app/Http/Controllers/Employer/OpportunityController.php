<?php

namespace App\Http\Controllers\Employer;

use App\Enums\OpportunityStatus;
use App\Enums\OpportunityType;
use App\Enums\WorkMode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Employer\OpportunityRequest;
use App\Models\Opportunity;
use App\Models\Skill;
use App\Services\OpportunityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OpportunityController extends Controller
{
    public function __construct(private readonly OpportunityService $opportunities) {}

    public function index(Request $request): Response|RedirectResponse
    {
        $company = $request->user()->companies()->first();

        if ($company === null) {
            return to_route('employer.company.create');
        }

        // Scoped to the employer's own company: never Opportunity::all().
        $opportunities = Opportunity::query()
            ->forCompany($company)
            ->withCount('applications')
            ->latest()
            ->paginate(15, ['id', 'title', 'status', 'type', 'work_mode', 'city', 'closes_at', 'created_at']);

        return Inertia::render('Employer/Opportunities/Index', [
            'company' => $company->only(['id', 'name', 'verified_at']),
            'opportunities' => $opportunities,
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Opportunity::class);

        return Inertia::render('Employer/Opportunities/Form', $this->formOptions() + ['opportunity' => null]);
    }

    public function store(OpportunityRequest $request): RedirectResponse
    {
        $company = $request->user()->companies()->firstOrFail();

        $this->opportunities->create($company, $request->user(), $request->validated());

        return to_route('employer.opportunities.index')->with('status', 'opportunity-created');
    }

    public function edit(Opportunity $opportunity): Response
    {
        Gate::authorize('update', $opportunity);

        return Inertia::render('Employer/Opportunities/Form', $this->formOptions() + [
            'opportunity' => $opportunity->load('skills:id,name'),
        ]);
    }

    public function update(OpportunityRequest $request, Opportunity $opportunity): RedirectResponse
    {
        $this->opportunities->update($opportunity, $request->validated());

        return to_route('employer.opportunities.index')->with('status', 'opportunity-updated');
    }

    public function destroy(Opportunity $opportunity): RedirectResponse
    {
        Gate::authorize('delete', $opportunity);

        $this->opportunities->delete($opportunity);

        return to_route('employer.opportunities.index')->with('status', 'opportunity-deleted');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'skills' => Skill::query()->orderBy('name')->get(['id', 'name']),
            'types' => array_column(OpportunityType::cases(), 'value'),
            'workModes' => array_column(WorkMode::cases(), 'value'),
            'statuses' => [OpportunityStatus::Draft->value, OpportunityStatus::Published->value, OpportunityStatus::Closed->value],
        ];
    }
}

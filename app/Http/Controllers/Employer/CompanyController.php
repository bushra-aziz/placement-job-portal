<?php

namespace App\Http\Controllers\Employer;

use App\Enums\CompanySize;
use App\Http\Controllers\Controller;
use App\Http\Requests\Employer\CompanyRequest;
use App\Models\Company;
use App\Services\CompanyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CompanyController extends Controller
{
    public function __construct(private readonly CompanyService $companies) {}

    public function create(Request $request): Response|RedirectResponse
    {
        if ($company = $request->user()->companies()->first()) {
            return to_route('employer.company.edit', $company);
        }

        Gate::authorize('create', Company::class);

        return Inertia::render('Employer/Company/Form', [
            'company' => null,
            'sizes' => array_column(CompanySize::cases(), 'value'),
        ]);
    }

    public function store(CompanyRequest $request): RedirectResponse
    {
        $company = $this->companies->create($request->user(), $request->validated());

        return to_route('employer.company.edit', $company)->with('status', 'company-created');
    }

    public function edit(Company $company): Response
    {
        Gate::authorize('update', $company);

        return Inertia::render('Employer/Company/Form', [
            'company' => $company,
            'sizes' => array_column(CompanySize::cases(), 'value'),
        ]);
    }

    public function update(CompanyRequest $request, Company $company): RedirectResponse
    {
        $this->companies->update($company, $request->validated());

        return to_route('employer.company.edit', $company)->with('status', 'company-updated');
    }

    public function destroy(Company $company): RedirectResponse
    {
        Gate::authorize('delete', $company);

        $this->companies->delete($company);

        return to_route('dashboard')->with('status', 'company-deleted');
    }
}

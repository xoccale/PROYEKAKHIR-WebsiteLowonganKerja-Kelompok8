<?php

namespace App\Http\Controllers;

use App\Enums\CompanyVerificationStatus;
use App\Models\Company;
use App\Models\JobListing;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class PublicCompanyController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
        ]);
        $companies = Company::query()
            ->where('verification_status', CompanyVerificationStatus::Verified->value)
            ->withCount(['jobListings' => fn (Builder $query) => $query->active()])
            ->when($filters['q'] ?? null, fn (Builder $query, string $search) => $query
                ->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($search).'%']))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('public.companies.index', compact('companies', 'filters'));
    }

    public function show(string $slug): View
    {
        $company = Company::query()
            ->where('slug', $slug)
            ->where('verification_status', CompanyVerificationStatus::Verified->value)
            ->withCount(['jobListings' => fn (Builder $query) => $query->active()])
            ->firstOrFail();
        $jobs = JobListing::query()
            ->active()
            ->where('company_id', $company->id)
            ->with(['company', 'category'])
            ->orderByDesc('published_at')
            ->paginate(12);

        return view('public.companies.show', compact('company', 'jobs'));
    }
}

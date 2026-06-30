<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpsertCompanyRequest;
use App\Http\Resources\CompanyResource;
use App\Models\Company;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CompanyController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Company::class);

        $companies = Company::query()
            ->when($request->query('keyword'), function ($query, string $keyword) {
                $query->where('name', 'like', "%{$keyword}%")
                    ->orWhere('representative_name', 'like', "%{$keyword}%");
            })
            ->latest()
            ->paginate((int) $request->query('per_page', 50));

        return CompanyResource::collection($companies);
    }

    public function store(UpsertCompanyRequest $request)
    {
        Gate::authorize('create', Company::class);

        $company = Company::query()->create($request->validated());
        ActivityLogger::log($request, 'company.created', $company);

        return (new CompanyResource($company))->response()->setStatusCode(201);
    }

    public function update(UpsertCompanyRequest $request, Company $company)
    {
        Gate::authorize('update', $company);

        $company->update($request->validated());
        ActivityLogger::log($request, 'company.updated', $company);

        return new CompanyResource($company);
    }

    public function destroy(Request $request, Company $company)
    {
        Gate::authorize('delete', $company);

        ActivityLogger::log($request, 'company.deleted', $company, ['name' => $company->name]);
        $company->delete();

        return response()->noContent();
    }
}

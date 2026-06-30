<?php

namespace App\Providers;

use App\Models\Company;
use App\Models\Inquiry;
use App\Models\MaProject;
use App\Models\Negotiation;
use App\Models\User;
use App\Policies\CompanyPolicy;
use App\Policies\InquiryPolicy;
use App\Policies\MaProjectPolicy;
use App\Policies\NegotiationPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('admin', fn (User $user): bool => (bool) $user->is_admin);
        Gate::define('staff', fn (User $user): bool => $user->isStaff());
        Gate::policy(MaProject::class, MaProjectPolicy::class);
        Gate::policy(Company::class, CompanyPolicy::class);
        Gate::policy(Inquiry::class, InquiryPolicy::class);
        Gate::policy(Negotiation::class, NegotiationPolicy::class);
    }
}

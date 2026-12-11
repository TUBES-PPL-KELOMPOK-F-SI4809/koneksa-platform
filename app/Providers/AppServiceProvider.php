<?php

namespace App\Providers;

use App\Models\Business;
use App\Models\Collaboration;
use App\Models\CollaborationProposal;
use App\Models\CollaborationResult;
use App\Models\CollaborationUpdate;
use App\Models\DigitalOffering;
use App\Models\MediationRequest;
use App\Models\PartnerProfile;
use App\Models\Program;
use App\Models\ProgramApplication;
use App\Models\User;
use App\Policies\BusinessPolicy;
use App\Policies\CollaborationPolicy;
use App\Policies\CollaborationProposalPolicy;
use App\Policies\CollaborationResultPolicy;
use App\Policies\CollaborationUpdatePolicy;
use App\Policies\DigitalOfferingPolicy;
use App\Policies\MediationRequestPolicy;
use App\Policies\PartnerProfilePolicy;
use App\Policies\ProgramApplicationPolicy;
use App\Policies\ProgramPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('manage-business-profile', fn (User $user): bool => $user->role === 'umkm' && $user->account_status === 'enabled'
            && $user->email_verified_at !== null && ! $user->must_change_password
            && $user->deleted_at === null
        );

        Vite::prefetch(concurrency: 3);

        Gate::policy(Business::class, BusinessPolicy::class);
        Gate::policy(CollaborationProposal::class, CollaborationProposalPolicy::class);
        Gate::policy(CollaborationResult::class, CollaborationResultPolicy::class);
        Gate::policy(CollaborationUpdate::class, CollaborationUpdatePolicy::class);
        Gate::policy(DigitalOffering::class, DigitalOfferingPolicy::class);
        Gate::policy(PartnerProfile::class, PartnerProfilePolicy::class);
        Gate::policy(Program::class, ProgramPolicy::class);
        Gate::policy(ProgramApplication::class, ProgramApplicationPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Collaboration::class, CollaborationPolicy::class);
        Gate::policy(MediationRequest::class, MediationRequestPolicy::class);

        // Gate otorisasi peran & akses modul
        Gate::define('access-admin', fn (User $user) => $user->isAdmin() && $user->isEnabled());
        Gate::define('access-pemda', fn (User $user) => $user->isPemda() && $user->isEnabled());
        Gate::define('access-umkm', fn (User $user) => $user->isUmkm() && $user->isEnabled());
        Gate::define('access-mitra', fn (User $user) => $user->isMitra() && $user->isEnabled());
    }
}

<?php

namespace App\Providers;

// use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        \App\Models\CRM\Contact::class => \App\Policies\ContactPolicy::class,
        \App\Models\CRM\Deal::class => \App\Policies\OpportunityPolicy::class,
        \App\Models\CRM\Campaign::class => \App\Policies\CampaignPolicy::class,
        \App\Models\CRM\Quote::class => \App\Policies\QuotePolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        //
    }
}

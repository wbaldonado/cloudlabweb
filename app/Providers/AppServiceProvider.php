<?php

namespace App\Providers;

use App\Models\CRM\Company;
use App\Models\CRM\Contact;
use App\Models\CRM\Deal;
use App\Observers\CompanyObserver;
use App\Observers\ContactObserver;
use App\Observers\DealObserver;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(\App\Services\AdminOtpMailer::class);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Paginator::useBootstrapFive();

        Contact::observe(ContactObserver::class);
        Deal::observe(DealObserver::class);
        Company::observe(CompanyObserver::class);

        if (session()->has('locale') && \App\Support\LocalizedUrl::isLocale(session('locale'))) {
            app()->setLocale(session('locale'));
        }

        \Illuminate\Support\Facades\URL::defaults([
            'locale' => \App\Support\LocalizedUrl::isLocale(app()->getLocale())
                ? app()->getLocale()
                : config('seo.default_locale', 'es'),
        ]);
    }
}

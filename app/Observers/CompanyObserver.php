<?php

namespace App\Observers;

use App\Models\CRM\Company;
use App\Support\CompanyDomain;
use Illuminate\Support\Facades\Schema;

class CompanyObserver
{
    public function saving(Company $company): void
    {
        if (! Schema::hasColumn('crm_companies', 'domain_normalized')) {
            return;
        }

        $company->domain_normalized = CompanyDomain::normalize($company->website)
            ?: $company->domain_normalized;
    }
}

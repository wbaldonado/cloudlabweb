<?php

namespace Database\Seeders;

use App\Models\CRM\Company;
use App\Models\CRM\Contact;
use App\Models\CRM\Deal;
use App\Models\User;
use Illuminate\Database\Seeder;

class CrmTestSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::query()->where('is_admin', true)->first() ?: User::query()->first();

        $company = Company::query()->updateOrCreate(
            ['name' => 'Empresa de prueba CRM'],
            [
                'website' => 'https://prueba.example.test',
                'industry' => 'Tecnología',
                'country' => 'Colombia',
            ]
        );

        $contact = Contact::query()->updateOrCreate(
            ['email' => 'crm-test@example.test'],
            [
                'first_name' => 'Contacto',
                'last_name' => 'Prueba',
                'phone' => '573000000000',
                'lifecycle_stage' => 'lead',
                'lead_source' => 'evento',
                'source_detail' => 'Seeder interno',
                'company_id' => $company->id,
                'owner_id' => $owner?->id,
                'is_test' => true,
                'consent_at' => now(),
            ]
        );

        Deal::query()->updateOrCreate(
            ['title' => 'Oportunidad de prueba CRM'],
            [
                'amount' => 1000,
                'currency' => 'USD',
                'exchange_rate_snapshot' => 1,
                'stage' => 'prospecting',
                'contact_id' => $contact->id,
                'company_id' => $company->id,
                'owner_id' => $owner?->id,
                'probability' => 10,
            ]
        );
    }
}

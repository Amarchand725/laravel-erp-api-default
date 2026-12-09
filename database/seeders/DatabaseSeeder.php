<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        Auth::loginUsingId(1);

        $this->call([
            SourceSeeder::class,    
            CallRecordSeeder::class,    
            CurrencySeeder::class,
            CountrySeeder::class,
            RolePermissionSeeder::class,
            StatusSeeder::class,
            UserSeeder::class,
            TeamSeeder::class,
            AttributeTypeSeeder::class,
            AttributeSeeder::class,
            EquipmentSeeder::class,
            BrandCategorySeeder::class,
            BrandSeeder::class,
            CompanySeeder::class,
            TaskTypeSeeder::class,
            TaskCategorySeeder::class,
            ServiceSeeder::class,
            // LeadSeeder::class,
            RoleStatusSeeder::class,
            WorkflowRuleSeeder::class,
            StatusLockSeeder::class,
            ESignTemplateTypeSeeder::class,
            ESignTemplateSeeder::class,
            BusinessCategorySeeder::class,
            LeaseSeeder::class,
            MerchantServiceProviderSeeder::class,

            // ESignFullTemplateSeeder::class,
        ]);
    }
}

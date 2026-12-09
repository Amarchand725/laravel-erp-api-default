<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class MorphMapServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Register individual model mappers for optimal performance
        Relation::morphMap([
            'Attachment' => \App\Models\Attachment::class,
            'Attribute' => \App\Models\Attribute::class,
            'AttributePackage' => \App\Models\AttributePackage::class,
            'AttributeType' => \App\Models\AttributeType::class,
            'Country' => \App\Models\Country::class,
            'OtpToken' => \App\Models\OtpToken::class,
            'Permission' => \App\Models\Permission::class,
            'Role' => \App\Models\Role::class,
            'Service' => \App\Models\Service::class,
            'State' => \App\Models\State::class,
            'Status' => \App\Models\Status::class,
            'User' => \App\Models\User::class,
            "Dba"  => \App\Models\Dba::class,
            "Lead"  => \App\Models\Lead::class,
            "Meeting"  => \App\Models\Meeting::class,
            "Brand"  => \App\Models\Brand::class,
            "LogEntityStatus"  => \App\Models\LogEntityStatus::class,
            "Notification"  => \App\Models\Notification::class,
            "Merchant"  => \App\Models\Merchant::class,
            "BankAccount"  => \App\Models\BankAccount::class,
            "DbaOwner"  => \App\Models\DbaOwner::class,
            "Equipment"  => \App\Models\Equipment::class,
            "Vendor"  => \App\Models\Vendor::class,
            "CallRecord"  => \App\Models\CallRecord::class,
            "TaskComment"  => \App\Models\TaskComment::class,
            "QuickNote"  => \App\Models\QuickNote::class,
            "ImportBusiness"  => \App\Models\ImportBusiness::class,
        ]);
    }
}
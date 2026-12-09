<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register()
    {
        // Individual repository bindings generated automatically
        $this->app->bind(\App\Repositories\Contracts\AttachmentRepositoryContract::class, \App\Repositories\Eloquents\AttachmentRepository::class);
        $this->app->bind(\App\Repositories\Contracts\Auth\UserRepositoryContract::class, \App\Repositories\Eloquents\Auth\UserRepository::class);
        $this->app->bind(\App\Repositories\Contracts\CurrencyRepositoryContract::class, \App\Repositories\Eloquents\CurrencyRepository::class);
        $this->app->bind(\App\Repositories\Contracts\CountryRepositoryContract::class, \App\Repositories\Eloquents\CountryRepository::class);
        $this->app->bind(\App\Repositories\Contracts\PermissionRepositoryContract::class, \App\Repositories\Eloquents\PermissionRepository::class);
        $this->app->bind(\App\Repositories\Contracts\RoleRepositoryContract::class, \App\Repositories\Eloquents\RoleRepository::class);
        $this->app->bind(\App\Repositories\Contracts\StateRepositoryContract::class, \App\Repositories\Eloquents\StateRepository::class);
        $this->app->bind(\App\Repositories\Contracts\StatusRepositoryContract::class, \App\Repositories\Eloquents\StatusRepository::class);
        $this->app->bind(\App\Repositories\Contracts\UserRepositoryContract::class, \App\Repositories\Eloquents\UserRepository::class);
        $this->app->bind(\App\Repositories\Contracts\DbaRepositoryContract::class, \App\Repositories\Eloquents\DbaRepository::class);
        $this->app->bind(\App\Repositories\Contracts\ActivityLogRepositoryContract::class, \App\Repositories\Eloquents\ActivityLogRepository::class);
        $this->app->bind(\App\Repositories\Contracts\EquipmentTypeRepositoryContract::class, \App\Repositories\Eloquents\EquipmentTypeRepository::class);
        $this->app->bind(\App\Repositories\Contracts\ManufacturerRepositoryContract::class, \App\Repositories\Eloquents\ManufacturerRepository::class);
        $this->app->bind(\App\Repositories\Contracts\EquipmentModelRepositoryContract::class, \App\Repositories\Eloquents\EquipmentModelRepository::class);
        $this->app->bind(\App\Repositories\Contracts\EquipmentRepositoryContract::class, \App\Repositories\Eloquents\EquipmentRepository::class);
        $this->app->bind(\App\Repositories\Contracts\AttributeTypeRepositoryContract::class, \App\Repositories\Eloquents\AttributeTypeRepository::class);
        $this->app->bind(\App\Repositories\Contracts\TeamRepositoryContract::class, \App\Repositories\Eloquents\TeamRepository::class);
        $this->app->bind(\App\Repositories\Contracts\LeadRepositoryContract::class, \App\Repositories\Eloquents\LeadRepository::class);
        $this->app->bind(\App\Repositories\Contracts\BrandRepositoryContract::class, \App\Repositories\Eloquents\BrandRepository::class);
        $this->app->bind(\App\Repositories\Contracts\BrandCategoryRepositoryContract::class, \App\Repositories\Eloquents\BrandCategoryRepository::class);
        $this->app->bind(\App\Repositories\Contracts\SourceRepositoryContract::class, \App\Repositories\Eloquents\SourceRepository::class);
        $this->app->bind(\App\Repositories\Contracts\ShareableLinkRepositoryContract::class, \App\Repositories\Eloquents\ShareableLinkRepository::class);
        $this->app->bind(\App\Repositories\Contracts\MeetingRepositoryContract::class, \App\Repositories\Eloquents\MeetingRepository::class);
        $this->app->bind(\App\Repositories\Contracts\IssueRepositoryContract::class, \App\Repositories\Eloquents\IssueRepository::class);
        $this->app->bind(\App\Repositories\Contracts\ESignContractRepositoryContract::class, \App\Repositories\Eloquents\ESignContractRepository::class);
        $this->app->bind(\App\Repositories\Contracts\ESignTemplateRepositoryContract::class, \App\Repositories\Eloquents\ESignTemplateRepository::class);
        $this->app->bind(\App\Repositories\Contracts\AgentCallReportRepositoryContract::class, \App\Repositories\Eloquents\AgentCallReportRepository::class);
        $this->app->bind(\App\Repositories\Contracts\NotificationRepositoryContract::class, \App\Repositories\Eloquents\NotificationRepository::class);
        $this->app->bind(\App\Repositories\Contracts\VendorRepositoryContract::class, \App\Repositories\Eloquents\VendorRepository::class);
        $this->app->bind(\App\Repositories\Contracts\CallRecordRepositoryContract::class, \App\Repositories\Eloquents\CallRecordRepository::class);
        $this->app->bind(\App\Repositories\Contracts\ServiceRepositoryContract::class, \App\Repositories\Eloquents\ServiceRepository::class);
        $this->app->bind(\App\Repositories\Contracts\TaskTypeRepositoryContract::class, \App\Repositories\Eloquents\TaskTypeRepository::class);
        $this->app->bind(\App\Repositories\Contracts\TaskCategoryRepositoryContract::class, \App\Repositories\Eloquents\TaskCategoryRepository::class);
        $this->app->bind(\App\Repositories\Contracts\TaskRepositoryContract::class, \App\Repositories\Eloquents\TaskRepository::class);
        $this->app->bind(\App\Repositories\Contracts\TaskCommentRepositoryContract::class, \App\Repositories\Eloquents\TaskCommentRepository::class);
        $this->app->bind(\App\Repositories\Contracts\TaskTemplateRepositoryContract::class, \App\Repositories\Eloquents\TaskTemplateRepository::class);
        $this->app->bind(\App\Repositories\Contracts\QuickNoteRepositoryContract::class, \App\Repositories\Eloquents\QuickNoteRepository::class);
        $this->app->bind(\App\Repositories\Contracts\RoleStatusRepositoryContract::class, \App\Repositories\Eloquents\RoleStatusRepository::class);
        $this->app->bind(\App\Repositories\Contracts\WorkflowRuleRepositoryContract::class, \App\Repositories\Eloquents\WorkflowRuleRepository::class);
        $this->app->bind(\App\Repositories\Contracts\BusinessCategoryRepositoryContract::class, \App\Repositories\Eloquents\BusinessCategoryRepository::class);
        $this->app->bind(\App\Repositories\Contracts\ESignTemplateTypeRepositoryContract::class, \App\Repositories\Eloquents\ESignTemplateTypeRepository::class);
        $this->app->bind(\App\Repositories\Contracts\ImportBusinessRepositoryContract::class, \App\Repositories\Eloquents\ImportBusinessRepository::class);
        $this->app->bind(\App\Repositories\Contracts\ImportBusinessFileRepositoryContract::class, \App\Repositories\Eloquents\ImportBusinessFileRepository::class);
        $this->app->bind(\App\Repositories\Contracts\LeaseRepositoryContract::class, \App\Repositories\Eloquents\LeaseRepository::class);
        $this->app->bind(\App\Repositories\Contracts\MerchantServiceProviderRepositoryContract::class, \App\Repositories\Eloquents\MerchantServiceProviderRepository::class);
        $this->app->bind(\App\Repositories\Contracts\CustomerRepositoryContract::class, \App\Repositories\Eloquents\CustomerRepository::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
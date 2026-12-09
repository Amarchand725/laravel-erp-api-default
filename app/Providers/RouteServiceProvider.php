<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * Define your route model bindings, pattern filters, etc.
     */
    public function boot(): void
    {
        parent::boot();
    }

    /**
     * Define the routes for the application.
     */
    public function map(): void
    {
        $this->mapApiRoutes();
        $this->mapWebRoutes();
    }

    /**
     * Define the "web" routes for the application.
     */
    protected function mapWebRoutes(): void
    {
        Route::middleware('web')
            ->group(base_path('routes/web.php'));
    }

    /**
     * Define the "api" routes for the application.
     */
    protected function mapApiRoutes(): void
    {
        Route::middleware('api')
            ->group(function () {
                $this->mapBackOfficeRoutes();
                $this->mapFrontOfficeRoutes();
            });
    }

    /**
     * Map back office routes - Individual route registrations generated automatically
     */
    protected function mapBackOfficeRoutes(): void
    {
        Route::as('api.back-offices.')
            ->prefix('api/back-offices')
            ->group(function () {
                Route::as('auth.')->prefix('auth')->group(base_path('routes/api/back-office/auth.php'));
                Route::as('customer-auth.')->prefix('customer-auth')->group(base_path('routes/api/back-office/customer-auth.php'));
                Route::as('currencies.')->prefix('currencies')->group(base_path('routes/api/back-office/currency.php'));
                Route::as('countries.')->prefix('countries')->group(base_path('routes/api/back-office/country.php'));
                Route::as('permissions.')->prefix('permissions')->group(base_path('routes/api/back-office/permission.php'));
                Route::as('roles.')->prefix('roles')->group(base_path('routes/api/back-office/role.php'));
                Route::as('states.')->prefix('states')->group(base_path('routes/api/back-office/state.php'));
                Route::as('statuses.')->prefix('statuses')->group(base_path('routes/api/back-office/status.php'));
                Route::as('users.')->prefix('users')->group(base_path('routes/api/back-office/user.php'));
                Route::as('dbas.')->prefix('dbas')->group(base_path('routes/api/back-office/dba.php'));
                Route::as('dashboards.')->prefix('dashboards')->group(base_path('routes/api/back-office/dashboard.php'));
                Route::as('activity-logs.')->prefix('activity-logs')->group(base_path('routes/api/back-office/activity-log.php'));
                Route::as('reports.')->prefix('reports')->group(base_path('routes/api/back-office/report.php'));
                Route::as('equipment-types.')->prefix('equipment-types')->group(base_path('routes/api/back-office/equipment-type.php'));
                Route::as('manufacturers.')->prefix('manufacturers')->group(base_path('routes/api/back-office/manufacturer.php'));
                Route::as('equipment-models.')->prefix('equipment-models')->group(base_path('routes/api/back-office/equipment-model.php'));
                Route::as('equipments.')->prefix('equipments')->group(base_path('routes/api/back-office/equipment.php'));
                Route::as('attribute-types.')->prefix('attribute-types')->group(base_path('routes/api/back-office/attribute-type.php'));
                Route::as('attachments.')->prefix('attachments')->group(base_path('routes/api/back-office/attachment.php'));
                Route::as('teams.')->prefix('teams')->group(base_path('routes/api/back-office/team.php'));
                Route::as('leads.')->prefix('leads')->group(base_path('routes/api/back-office/lead.php'));
                Route::as('brand-categories.')->prefix('brand-categories')->group(base_path('routes/api/back-office/brand-category.php'));
                Route::as('brands.')->prefix('brands')->group(base_path('routes/api/back-office/brand.php'));
                Route::as('sources.')->prefix('sources')->group(base_path('routes/api/back-office/source.php'));
                Route::as('shareable-links.')->prefix('shareable-links')->group(base_path('routes/api/back-office/shareable-link.php'));
                Route::as('meetings.')->prefix('meetings')->group(base_path('routes/api/back-office/meeting.php'));
                Route::as('notifications.')->prefix('notifications')->group(base_path('routes/api/back-office/notification.php'));
                Route::as('issues.')->prefix('issues')->group(base_path('routes/api/back-office/issue.php'));
                Route::as('e-sign-contracts.')->prefix('e-sign-contracts')->group(base_path('routes/api/back-office/e-sign-contract.php'));
                Route::as('e-sign-templates.')->prefix('e-sign-templates')->group(base_path('routes/api/back-office/e-sign-template.php'));
                Route::as('agent-call-reports.')->prefix('agent-call-reports')->group(base_path('routes/api/back-office/agent-call-report.php'));
                Route::as('vendors.')->prefix('vendors')->group(base_path('routes/api/back-office/vendor.php'));
                Route::as('call-records.')->prefix('call-records')->group(base_path('routes/api/back-office/call-record.php'));
                Route::as('services.')->prefix('services')->group(base_path('routes/api/back-office/service.php'));
                Route::as('quick-notes.')->prefix('quick-notes')->group(base_path('routes/api/back-office/quick-note.php'));
                Route::as('task-types.')->prefix('task-types')->group(base_path('routes/api/back-office/task-type.php'));
                Route::as('task-categories.')->prefix('task-categories')->group(base_path('routes/api/back-office/task-category.php'));
                Route::as('tasks.')->prefix('tasks')->group(base_path('routes/api/back-office/task.php'));
                Route::as('task-comments.')->prefix('task-comments')->group(base_path('routes/api/back-office/task-comment.php'));
                Route::as('task-templates.')->prefix('task-templates')->group(base_path('routes/api/back-office/task-template.php'));
                Route::as('role-statuses.')->prefix('role-statuses')->group(base_path('routes/api/back-office/role-status.php'));
                Route::as('workflow-rules.')->prefix('workflow-rules')->group(base_path('routes/api/back-office/workflow-rule.php'));
                Route::as('business-categories.')->prefix('business-categories')->group(base_path('routes/api/back-office/business-category.php'));
                Route::as('e-sign-template-types.')->prefix('e-sign-template-types')->group(base_path('routes/api/back-office/e-sign-template-type.php'));
                Route::as('import-businesses.')->prefix('import-businesses')->group(base_path('routes/api/back-office/import-business.php'));
                Route::as('import-business-files.')->prefix('import-business-files')->group(base_path('routes/api/back-office/import-business-file.php'));
                Route::as('leases.')->prefix('leases')->group(base_path('routes/api/back-office/lease.php'));
                Route::as('merchant-service-providers.')->prefix('merchant-service-providers')->group(base_path('routes/api/back-office/merchant-service-provider.php'));
                Route::as('customers.')->prefix('customers')->group(base_path('routes/api/back-office/customer.php'));

                Route::as('customer-dbas.')->prefix('customer-dbas')->group(base_path('routes/api/customer/dba.php'));
                Route::as('customer-attachments.')->prefix('customer-attachments')->group(base_path('routes/api/customer/attachment.php'));
            });
    }   

    /**
     * Map front office routes - Individual route registrations generated automatically
     */
    protected function mapFrontOfficeRoutes(): void
    {
        Route::as('api.front-offices.')
            ->prefix('api/front-offices')
            ->group(function () {
                Route::as('auth.')->prefix('auth')->group(base_path('routes/api/front-office/auth.php'));
                Route::as('guest.')->prefix('guest')->group(base_path('routes/api/front-office/guest.php'));
            });
    }
}
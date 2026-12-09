<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Start a transaction to ensure all operations succeed or fail together
        DB::transaction(function () {

            $roles = [
                //GeneralRoles
                [ 'name' => 'Admin', 'guard_name' => 'user'],
                [ 'name' => 'Customer', 'guard_name' => 'customer'],

                //Actually Roles
                //sales
                [ 'name' => 'Sales Manager', 'guard_name' => 'user'],
                [ 'name' => 'Sales Lead', 'guard_name' => 'user'],
                [ 'name' => 'Closer', 'guard_name' => 'user'], //Sales User Senior
                [ 'name' => 'Lead Gen', 'guard_name' => 'user'], //Sales User

                //support
                [ 'name' => 'Support Manager', 'guard_name' => 'user'],
                [ 'name' => 'Support Lead', 'guard_name' => 'user'],
                [ 'name' => 'Support User', 'guard_name' => 'user'],

                //operations
                [ 'name' => 'Operations Manager', 'guard_name' => 'user'],
                [ 'name' => 'Operations Lead', 'guard_name' => 'user'],
                [ 'name' => 'Operations User', 'guard_name' => 'user'],

                [ 'name' => 'QC Manager', 'guard_name' => 'user'],
                [ 'name' => 'QC', 'guard_name' => 'user'],
                [ 'name' => 'QA Manager', 'guard_name' => 'user'],
                [ 'name' => 'QA / IUW', 'guard_name' => 'user'],
                [ 'name' => 'Senior Account Manager', 'guard_name' => 'user'],
                [ 'name' => 'Account Manager', 'guard_name' => 'user'],
                [ 'name' => 'Ops Manager', 'guard_name' => 'user'],
                [ 'name' => 'Ops', 'guard_name' => 'user'],
                [ 'name' => 'CSR Manager', 'guard_name' => 'user'],
                [ 'name' => 'CSR (Support)', 'guard_name' => 'user'],
                [ 'name' => 'HOS(Head of sale)', 'guard_name' => 'user'],
                [ 'name' => 'Floor Manager', 'guard_name' => 'user'],
            ];
            collect($roles)->each(function ($role) {
                Role::firstOrCreate($role);
            });

            $adminRole = Role::where('name','Admin')->first();

            // Define permissions by module
            $userPermissions = $this->getPermissions('user');

            // Create permissions if they don't exist

            foreach ($userPermissions as $permission) {
                Permission::firstOrCreate([
                    'name' => $permission,
                    'guard_name' => 'user'
                ]);
            }

            $adminRole->syncPermissions(Permission::where('guard_name', 'user')->get());

            $customRoles = ['Lead Gen', 'QC Manager', 'QC', 'Floor Manager', 'Closer', 'QA Manager', 'QA / IUW', 'Senior Account Manager', 'Account Manager', 'Ops Manager', 'Ops', 'CSR Manager', 'CSR (Support)'];

            $newRoles = Role::whereIn('name', $customRoles)->get();

            foreach ($newRoles as $newRole) {
                $customPermissions = [
                    'lead-list',
                    'lead-view',
                    'lead-edit',
                ];

                if ($newRole->name === 'Lead Gen') {
                    // Lead Gen permissions
                    $customPermissions[] = 'lead-create';
                    $customPermissions[] = 'lead-status';
                } else {
                    // All roles except Lead Gen
                    $customPermissions[] = 'lead-assigned-users-list';

                    if (str_contains($newRole->name, 'Manager')) {
                        // Managers can assign leads, but cannot change lead status
                        $customPermissions[] = 'lead-assign-user';
                    } else {
                        // Non-manager roles can change lead status
                        $customPermissions[] = 'lead-status';
                    }
                }

                $permissions = Permission::where('guard_name', 'user')
                    ->whereIn('name', $customPermissions)
                    ->get();

                // $newRole->syncPermissions($permissions);
                $newRole->givePermissionTo($permissions);
            }

            $this->command->info('admin role created and permissions assigned successfully!');
        });
    }

    /**
     * Get all permissions for the system
     *
     * @return array
     */
    private function getPermissions($guard = 'user'): array
    {
        $generalPermissions = [
            // Role management
            'role-list',
            'role-create',
            'role-view',
            'role-edit',
            'role-delete',
            'role-bulk-delete',
            'role-permanent-delete',
            'role-restore',
            'role-export',

            // User management
            'user-list',
            'user-create',
            'user-view',
            'user-edit',
            'user-delete',
            'user-bulk-delete',
            'user-restore',
            'user-export',
            'user-status',
            'user-direct-permission',
            'user-impersonate',

            // Customer management
            'customer-list',
            'customer-create',
            'customer-view',
            'customer-edit',
            'customer-delete',
            'customer-bulk-delete',
            'customer-restore',
            'customer-export',
            'customer-status',
            'customer-direct-permission',

            // Customer management
            'customer-list',
            'customer-create',
            'customer-view',
            'customer-edit',
            'customer-delete',
            'customer-bulk-delete',
            'customer-restore',
            'customer-export',
            'customer-status',
            'customer-direct-permission',

            // Permission management
            'permission-list',
            'permission-view',
            'permission-delete',
            'permission-bulk-delete',
            'permission-permanent-delete',
            'permission-restore',
            'permission-export',

            // Status management
            'status-list',
            'status-create',
            'status-view',
            'status-edit',
            'status-delete',
            'status-bulk-delete',
            'status-permanent-delete',
            'status-restore',
            'status-export',

            // Country management
            'country-list',
            'country-view',
            'country-delete',
            'country-permanent-delete',
            'country-restore',
            'country-export',

            // State management
            'state-list',
            'state-view',
            'state-delete',
            'state-permanent-delete',
            'state-restore',
            'state-export',

            // Lead management
            'lead-list-all',
            'lead-list',
            'lead-team',
            'lead-own',
            'lead-assigned',
            'lead-view',
            'lead-create',
            'lead-edit',
            'lead-delete',
            'lead-bulk-delete',
            'lead-permanent-delete',
            'lead-restore',
            'lead-import',
            'lead-export',
            'lead-status',
            'lead-qc-status',
            'lead-qc-status',
            'lead-assign-user',
            'lead-assigned-users-list',
            'lead-download',
            'lead-log-activity',
            'lead-regenerate-credentials',

            // Source management
            'source-list',
            'source-create',
            'source-view',
            'source-edit',
            'source-delete',
            'source-permanent-delete',
            'source-restore',
            'source-export',

            // Brand management
            'brand-list',
            'brand-view',
            'brand-create',
            'brand-edit',
            'brand-delete',
            'brand-permanent-delete',
            'brand-restore',
            'brand-export',

            // `Shareable` Link Management
            'shareable-link-list',
            'shareable-link-create',
            'shareable-link-view',
            'shareable-link-edit',
            'shareable-link-delete',
            'shareable-link-permanent-delete',
            'shareable-link-restore',

            // Meeting management
            'meeting-list',
            'meeting-create',
            'meeting-view',
            'meeting-edit',
            'meeting-delete',
            'meeting-bulk-delete',
            'meeting-permanent-delete',
            'meeting-restore',
            'meeting-status',

            // Team management
            'team-list',
            'team-create',
            'team-view',
            'team-edit',
            'team-delete',
            'team-bulk-delete',
            'team-permanent-delete',
            'team-restore',
            'team-status',
            'team-assign-user',
            'team-remove-user',

            // Equipment Type management
            'equipment-type-list',
            'equipment-type-create',
            'equipment-type-view',
            'equipment-type-edit',
            'equipment-type-delete',
            'equipment-type-bulk-delete',
            'equipment-type-permanent-delete',
            'equipment-type-restore',

            // Equipment Model management
            'equipment-model-list',
            'equipment-model-create',
            'equipment-model-view',
            'equipment-model-edit',
            'equipment-model-delete',
            'equipment-model-bulk-delete',
            'equipment-model-permanent-delete',
            'equipment-model-restore',

            // Manufacturer management
            'manufacturer-list',
            'manufacturer-create',
            'manufacturer-view',
            'manufacturer-edit',
            'manufacturer-delete',
            'manufacturer-bulk-delete',
            'manufacturer-permanent-delete',
            'manufacturer-restore',

            // Equipment management
            'equipment-list',
            'equipment-create',
            'equipment-view',
            'equipment-edit',
            'equipment-delete',
            'equipment-bulk-delete',
            'equipment-permanent-delete',
            'equipment-restore',

            // Attribute Type management
            'attribute-type-list',
            'attribute-type-create',
            'attribute-type-view',
            'attribute-type-edit',
            'attribute-type-delete',
            'attribute-type-bulk-delete',
            'attribute-type-permanent-delete',
            'attribute-type-restore',

            // Dba management
            'dba-list',
            'dba-team',
            'dba-own',
            'dba-pending-list',
            'dba-completed-list',
            'dba-sales-list',
            'dba-create',
            'dba-view',
            'dba-edit',
            'dba-delete',
            'dba-bulk-delete',
            'dba-permanent-delete',
            'dba-restore',
            'dba-export',
            'dba-process-status',
            'dba-status',
            'dba-reassign',

            // Log Activity management
            'log-activity-list',
            'log-activity-create',
            'log-activity-view',
            'log-activity-edit',
            'log-activity-delete',
            'log-activity-bulk-delete',
            'log-activity-permanent-delete',
            'log-activity-restore',

            // Attachment management
            'attachment-list',
            'attachment-create',
            'attachment-view',
            'attachment-edit',
            'attachment-delete',
            'attachment-bulk-delete',
            'attachment-permanent-delete',
            'attachment-restore',
            'attachment-download',
            'attachment-status',
            'attachment-resolved-iuw',
            'attachment-hold-iuw',
            'attachment-upload',

            // Issue management
            'issue-list',
            'issue-create',
            'issue-view',
            'issue-edit',
            'issue-delete',
            'issue-bulk-delete',
            'issue-permanent-delete',
            'issue-restore',
            'issue-export',
            'issue-status',
            'issue-assign-user',
            'issue-assigned-users-list',

            // E-Sign Template management
            'e-sign-template-list',
            'e-sign-template-view',

            // E-Sign Contract management
            'eSignContract-list',
            'eSignContract-create',
            'eSignContract-view',
            'eSignContract-resend',
            'eSignContract-view-pdf',

            // Agent Call Report management
            'agentCallReport-list',
            'agentCallReport-view',
            'agentCallReport-create',
            'agentCallReport-edit',
            'agentCallReport-delete',
            'agentCallReport-permanent-delete',
            'agentCallReport-restore',
            'agentCallReport-import',

            //Report
            'report-calls-counter-summary',
            'report-calls-counter-export',
            'report-leads-comments',
            'report-leads-comments-export',

            // Vendor management
            'vendor-list',
            'vendor-create',
            'vendor-view',
            'vendor-edit',
            'vendor-delete',
            'vendor-bulk-delete',
            'vendor-restore',
            'vendor-export',

            // Call Record Management
            'call-record-list',
            'call-record-create',
            'call-record-view',
            'call-record-edit',
            'call-record-delete',
            'call-record-bulk-delete',
            'call-record-restore',

            // Service management
            'service-list',
            'service-create',
            'service-view',
            'service-edit',
            'service-delete',
            'service-permanent-delete',
            'service-restore',

            // Task Type management
            'task-type-list',
            'task-type-create',
            'task-type-view',
            'task-type-edit',
            'task-type-delete',
            'task-type-permanent-delete',
            'task-type-restore',

            // Task Category management
            'task-category-list',
            'task-category-create',
            'task-category-view',
            'task-category-edit',
            'task-category-delete',
            'task-category-permanent-delete',
            'task-category-restore',

            // Task Category management
            'task-list',
            'task-create',
            'task-view',
            'task-edit',
            'task-delete',
            'task-permanent-delete',
            'task-restore',

            // Task comment management
            'task-comment-list',
            'task-comment-create',
            'task-comment-view',
            'task-comment-edit',
            'task-comment-delete',
            'task-comment-permanent-delete',
            'task-comment-restore',

            // Task template management
            'task-template-list',
            'task-template-create',
            'task-template-view',
            'task-template-edit',
            'task-template-delete',
            'task-template-permanent-delete',
            'task-template-restore',

            // Quick note management
            'quick-note-list',
            'quick-note-create',
            'quick-note-view',
            'quick-note-edit',
            'quick-note-delete',
            'quick-note-restore',
            'quick-note-permanent-delete',

            // Workflow Rule management
            'workflow-rule-list',
            'workflow-rule-create',
            'workflow-rule-view',
            'workflow-rule-edit',
            'workflow-rule-delete',
            'workflow-rule-restore',
            'workflow-rule-permanent-delete',

            // Business category management
            'business-category-list',
            'business-category-create',
            'business-category-view',
            'business-category-edit',
            'business-category-delete',
            'business-category-restore',
            'business-category-permanent-delete',

            // E-Sign Template Type management
            'e-sign-template-type-list',
            'e-sign-template-type-create',
            'e-sign-template-type-view',
            'e-sign-template-type-edit',
            'e-sign-template-type-delete',
            'e-sign-template-type-restore',
            'e-sign-template-type-permanent-delete',

            // Import business management
            'import-business-list-all',
            'import-business-list',
            'import-business-create',
            'import-business-view',
            'import-business-edit',
            'import-business-delete',
            'import-business-restore',
            'import-business-permanent-delete',
            'import-business-status',
            'import-business-assign',
            'import-business-sample-file',

            // Dashboard management
            'dashboard-admin',
            'dashboard-sales',
            'dashboard-closer',
            'dashboard-leadgen',
            'dashboard-qc',
            'dashboard-qa',

            // lease management
            'lease-list',
            'lease-create',
            'lease-view',
            'lease-edit',
            'lease-delete',
            'lease-permanent-delete',
            'lease-restore',
            'lease-export',

            // MerchantServiceProvider management
            'merchant-service-provider-list',
            'merchant-service-provider-create',
            'merchant-service-provider-view',
            'merchant-service-provider-edit',
            'merchant-service-provider-delete',
            'merchant-service-provider-permanent-delete',
            'merchant-service-provider-restore',
            'merchant-service-provider-export',
        ];

        return $generalPermissions;
    }
}

<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Permission;
use App\Models\PermissionRole;
use App\Models\PermissionType;
use App\Models\Role;
use App\Models\UserPermission;
use App\Scopes\CompanyScope;
use Illuminate\Database\Seeder;

class SolarCrmRoleSeeder extends Seeder
{
    private array $rolePresets = [
        'sales-manager' => [
            'display_name' => 'Sales Manager',
            'description' => 'Manages solar sales team, leads, customers, quotations, loans, installation visibility and sales reports.',
            'permissions' => [
                'view_overview_dashboard' => PermissionType::ALL,
                'view_finance_dashboard' => PermissionType::ALL,
                'manage_sales_targets' => PermissionType::ALL,
                'manage_discount_approvals' => PermissionType::ALL,
                'view_lead' => PermissionType::ALL,
                'add_lead' => PermissionType::ALL,
                'edit_lead' => PermissionType::ALL,
                'delete_lead' => PermissionType::ADDED,
                'manage_lead_custom_forms' => PermissionType::NONE,
                'view_lead_sources' => PermissionType::ALL,
                'add_lead_sources' => PermissionType::ALL,
                'edit_lead_sources' => PermissionType::ALL,
                'delete_lead_sources' => PermissionType::ADDED,
                'view_lead_category' => PermissionType::ALL,
                'add_lead_category' => PermissionType::ALL,
                'edit_lead_category' => PermissionType::ALL,
                'delete_lead_category' => PermissionType::ADDED,
                'view_lead_agents' => PermissionType::ALL,
                'add_lead_agent' => PermissionType::ALL,
                'edit_lead_agent' => PermissionType::ALL,
                'delete_lead_agent' => PermissionType::ADDED,
                'view_lead_note' => PermissionType::ALL,
                'add_lead_note' => PermissionType::ALL,
                'edit_lead_note' => PermissionType::ALL,
                'delete_lead_note' => PermissionType::ADDED,
                'view_lead_follow_up' => PermissionType::ALL,
                'add_lead_follow_up' => PermissionType::ALL,
                'edit_lead_follow_up' => PermissionType::ALL,
                'delete_lead_follow_up' => PermissionType::ADDED,
                'view_lead_files' => PermissionType::ALL,
                'add_lead_files' => PermissionType::ALL,
                'delete_lead_files' => PermissionType::ADDED,
                'view_deals' => PermissionType::ALL,
                'add_deals' => PermissionType::ALL,
                'edit_deals' => PermissionType::ALL,
                'delete_deals' => PermissionType::ADDED,
                'view_deal_pipeline' => PermissionType::ALL,
                'add_deal_pipeline' => PermissionType::ALL,
                'edit_deal_pipeline' => PermissionType::ALL,
                'change_deal_stages' => PermissionType::ALL,
                'manage_deal_stages' => PermissionType::ALL,
                'view_deal_note' => PermissionType::ALL,
                'add_deal_note' => PermissionType::ALL,
                'edit_deal_note' => PermissionType::ALL,
                'delete_deal_note' => PermissionType::ADDED,
                'view_lead_proposals' => PermissionType::ALL,
                'add_lead_proposals' => PermissionType::ALL,
                'edit_lead_proposals' => PermissionType::ALL,
                'delete_lead_proposals' => PermissionType::ADDED,
                'manage_proposal_template' => PermissionType::ALL,
                'view_estimates' => PermissionType::ALL,
                'add_estimates' => PermissionType::ALL,
                'edit_estimates' => PermissionType::ALL,
                'delete_estimates' => PermissionType::ADDED,
                'view_invoices' => PermissionType::ALL,
                'view_payments' => PermissionType::ALL,
                'view_product' => PermissionType::ALL,
                'add_product' => PermissionType::ALL,
                'edit_product' => PermissionType::ALL,
                'manage_product_category' => PermissionType::ALL,
                'manage_product_sub_category' => PermissionType::ALL,
                'manage_pricing_rules' => PermissionType::ALL,
                'view_clients' => PermissionType::ALL,
                'add_clients' => PermissionType::ALL,
                'edit_clients' => PermissionType::ALL,
                'view_client_contacts' => PermissionType::ALL,
                'add_client_contacts' => PermissionType::ALL,
                'edit_client_contacts' => PermissionType::ALL,
                'delete_client_contacts' => PermissionType::ADDED,
                'view_client_note' => PermissionType::ALL,
                'add_client_note' => PermissionType::ALL,
                'edit_client_note' => PermissionType::ALL,
                'delete_client_note' => PermissionType::ADDED,
                'view_client_document' => PermissionType::ALL,
                'add_client_document' => PermissionType::ALL,
                'edit_client_document' => PermissionType::ALL,
                'delete_client_document' => PermissionType::ADDED,
                'view_solar_loans' => PermissionType::ALL,
                'add_solar_loans' => PermissionType::ALL,
                'edit_solar_loans' => PermissionType::ALL,
                'delete_solar_loans' => PermissionType::ADDED,
                'view_projects' => PermissionType::ALL,
                'edit_projects' => PermissionType::ALL,
                'view_solar_installation' => PermissionType::ALL,
                'manage_solar_installation' => PermissionType::ALL,
                'view_project_tasks' => PermissionType::ALL,
                'view_project_files' => PermissionType::ALL,
                'view_project_note' => PermissionType::ALL,
                'view_tasks' => PermissionType::ALL,
                'add_tasks' => PermissionType::ALL,
                'edit_tasks' => PermissionType::ALL,
                'delete_tasks' => PermissionType::ADDED,
                'view_task_comments' => PermissionType::ALL,
                'add_task_comments' => PermissionType::ALL,
                'edit_task_comments' => PermissionType::ALL,
                'view_tickets' => PermissionType::ALL,
                'view_finance_report' => PermissionType::ALL,
                'view_lead_report' => PermissionType::ALL,
                'view_sales_report' => PermissionType::ALL,
                'view_task_report' => PermissionType::ALL,
                'view_solar_crm_reports' => PermissionType::ALL,
            ],
        ],
        'sales-executive' => [
            'display_name' => 'Sales Executive',
            'description' => 'Handles assigned solar enquiries, follow-ups, opportunities, customer details and quotations.',
            'permissions' => [
                'view_overview_dashboard' => PermissionType::ALL,
                'view_lead' => PermissionType::BOTH,
                'add_lead' => PermissionType::ADDED,
                'edit_lead' => PermissionType::BOTH,
                'view_lead_sources' => PermissionType::ALL,
                'view_lead_category' => PermissionType::ALL,
                'view_lead_note' => PermissionType::BOTH,
                'add_lead_note' => PermissionType::ALL,
                'edit_lead_note' => PermissionType::ADDED,
                'view_lead_follow_up' => PermissionType::BOTH,
                'add_lead_follow_up' => PermissionType::ALL,
                'edit_lead_follow_up' => PermissionType::ADDED,
                'delete_lead_follow_up' => PermissionType::ADDED,
                'view_lead_files' => PermissionType::BOTH,
                'add_lead_files' => PermissionType::ALL,
                'view_deals' => PermissionType::BOTH,
                'add_deals' => PermissionType::ADDED,
                'edit_deals' => PermissionType::BOTH,
                'change_deal_stages' => PermissionType::ADDED,
                'view_deal_pipeline' => PermissionType::ALL,
                'view_deal_note' => PermissionType::BOTH,
                'add_deal_note' => PermissionType::ALL,
                'edit_deal_note' => PermissionType::ADDED,
                'delete_deal_note' => PermissionType::ADDED,
                'view_lead_proposals' => PermissionType::BOTH,
                'add_lead_proposals' => PermissionType::ADDED,
                'edit_lead_proposals' => PermissionType::ADDED,
                'view_estimates' => PermissionType::BOTH,
                'add_estimates' => PermissionType::ADDED,
                'edit_estimates' => PermissionType::ADDED,
                'view_invoices' => PermissionType::BOTH,
                'view_payments' => PermissionType::BOTH,
                'view_product' => PermissionType::ALL,
                'view_clients' => PermissionType::BOTH,
                'add_clients' => PermissionType::ADDED,
                'edit_clients' => PermissionType::BOTH,
                'view_client_contacts' => PermissionType::BOTH,
                'add_client_contacts' => PermissionType::ALL,
                'view_client_note' => PermissionType::BOTH,
                'add_client_note' => PermissionType::ALL,
                'edit_client_note' => PermissionType::ADDED,
                'view_client_document' => PermissionType::BOTH,
                'add_client_document' => PermissionType::ALL,
                'view_solar_loans' => PermissionType::BOTH,
                'add_solar_loans' => PermissionType::ADDED,
                'edit_solar_loans' => PermissionType::ADDED,
                'view_projects' => PermissionType::BOTH,
                'view_solar_installation' => PermissionType::BOTH,
                'view_project_tasks' => PermissionType::ALL,
                'view_tasks' => PermissionType::BOTH,
                'add_tasks' => PermissionType::ADDED,
                'edit_tasks' => PermissionType::ADDED,
                'view_task_comments' => PermissionType::ALL,
                'add_task_comments' => PermissionType::ALL,
                'view_solar_crm_reports' => PermissionType::ALL,
            ],
        ],
        'customer-support-executive' => [
            'display_name' => 'Customer Support Executive',
            'description' => 'Handles customer profiles, documents, service tickets and support tasks.',
            'permissions' => [
                'view_overview_dashboard' => PermissionType::ALL,
                'view_ticket_dashboard' => PermissionType::ALL,
                'view_clients' => PermissionType::ALL,
                'add_clients' => PermissionType::ADDED,
                'edit_clients' => PermissionType::BOTH,
                'view_client_contacts' => PermissionType::ALL,
                'add_client_contacts' => PermissionType::ALL,
                'edit_client_contacts' => PermissionType::BOTH,
                'view_client_note' => PermissionType::ALL,
                'add_client_note' => PermissionType::ALL,
                'edit_client_note' => PermissionType::ADDED,
                'view_client_document' => PermissionType::ALL,
                'add_client_document' => PermissionType::ALL,
                'edit_client_document' => PermissionType::ADDED,
                'delete_client_document' => PermissionType::ADDED,
                'view_solar_loans' => PermissionType::ALL,
                'edit_solar_loans' => PermissionType::BOTH,
                'view_projects' => PermissionType::ALL,
                'view_solar_installation' => PermissionType::ALL,
                'manage_solar_installation' => PermissionType::BOTH,
                'view_project_files' => PermissionType::ALL,
                'view_project_tasks' => PermissionType::ALL,
                'view_tasks' => PermissionType::BOTH,
                'add_tasks' => PermissionType::ADDED,
                'edit_tasks' => PermissionType::BOTH,
                'view_task_comments' => PermissionType::ALL,
                'add_task_comments' => PermissionType::ALL,
                'view_tickets' => PermissionType::ALL,
                'add_tickets' => PermissionType::ALL,
                'edit_tickets' => PermissionType::ALL,
                'delete_tickets' => PermissionType::ADDED,
                'manage_ticket_agent' => PermissionType::ALL,
                'manage_ticket_groups' => PermissionType::ALL,
                'manage_ticket_type' => PermissionType::ALL,
                'manage_ticket_channel' => PermissionType::ALL,
                'manage_ticket_tags' => PermissionType::ALL,
                'view_product' => PermissionType::ALL,
                'view_invoices' => PermissionType::BOTH,
                'view_payments' => PermissionType::BOTH,
                'view_task_report' => PermissionType::ALL,
                'view_solar_crm_reports' => PermissionType::ALL,
            ],
        ],
    ];

    public function run(?int $companyId = null): void
    {
        $companyIds = $companyId ? [$companyId] : Company::withoutGlobalScopes()->pluck('id')->all();

        foreach ($companyIds as $id) {
            $this->seedCompanyRoles((int) $id);
        }

        cache()->flush();
    }

    private function seedCompanyRoles(int $companyId): void
    {
        $permissions = Permission::with('module')
            ->whereHas('module', fn ($query) => $query->withoutGlobalScopes()->where('is_superadmin', 0))
            ->get()
            ->keyBy('name');
        $managedPermissionIds = $permissions->pluck('id')->all();

        foreach ($this->rolePresets as $name => $preset) {
            $role = Role::withoutGlobalScope(CompanyScope::class)
                ->where('name', $name)
                ->where('company_id', $companyId)
                ->first() ?: new Role();

            $role->name = $name;
            $role->company_id = $companyId;
            $role->display_name = $preset['display_name'];
            $role->description = $preset['description'];
            $role->save();

            $permissionIdsToKeep = $permissions
                ->only(array_keys($preset['permissions']))
                ->pluck('id')
                ->all();

            PermissionRole::where('role_id', $role->id)
                ->whereIn('permission_id', $managedPermissionIds)
                ->whereNotIn('permission_id', $permissionIdsToKeep)
                ->delete();

            foreach ($preset['permissions'] as $permissionName => $permissionTypeId) {
                $permission = $permissions->get($permissionName);

                if (!$permission) {
                    continue;
                }

                PermissionRole::updateOrCreate(
                    [
                        'permission_id' => $permission->id,
                        'role_id' => $role->id,
                    ],
                    [
                        'permission_type_id' => $permissionTypeId,
                    ]
                );
            }

            foreach ($role->users as $user) {
                if ($user->roles()->where('name', 'admin')->exists()) {
                    continue;
                }

                UserPermission::where('user_id', $user->id)
                    ->whereIn('permission_id', $managedPermissionIds)
                    ->whereNotIn('permission_id', $permissionIdsToKeep)
                    ->delete();

                foreach ($preset['permissions'] as $permissionName => $permissionTypeId) {
                    $permission = $permissions->get($permissionName);

                    if (!$permission) {
                        continue;
                    }

                    UserPermission::updateOrCreate(
                        [
                            'permission_id' => $permission->id,
                            'user_id' => $user->id,
                        ],
                        [
                            'permission_type_id' => $permissionTypeId,
                        ]
                    );
                }

                $user->permission_sync = 1;
                $user->saveQuietly();
                cache()->forget('sidebar_user_perms_' . $user->id);
            }
        }
    }
}

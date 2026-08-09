<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Module;
use App\Models\Permission;
use App\Models\PermissionRole;
use App\Models\PermissionType;
use App\Models\Role;
use App\Scopes\CompanyScope;
use App\Scopes\SuperAdminModuleScope;
use Illuminate\Database\Seeder;

class SolarCrmPermissionSeeder extends Seeder
{
    private array $permissions = [
        'clients' => [
            ['name' => 'view_solar_loans', 'display_name' => 'View Solar Loans', 'allowed_permissions' => Permission::ALL_4_ADDED_1_OWNED_2_BOTH_3_NONE_5],
            ['name' => 'add_solar_loans', 'display_name' => 'Add Solar Loans', 'allowed_permissions' => Permission::ALL_ADDED_NONE],
            ['name' => 'edit_solar_loans', 'display_name' => 'Edit Solar Loans', 'allowed_permissions' => Permission::ALL_4_ADDED_1_OWNED_2_BOTH_3_NONE_5],
            ['name' => 'delete_solar_loans', 'display_name' => 'Delete Solar Loans', 'allowed_permissions' => Permission::ALL_4_ADDED_1_OWNED_2_BOTH_3_NONE_5],
        ],
        'leads' => [
            ['name' => 'manage_sales_targets', 'display_name' => 'Manage Sales Targets', 'allowed_permissions' => Permission::ALL_NONE],
            ['name' => 'manage_discount_approvals', 'display_name' => 'Manage Discount Approvals', 'allowed_permissions' => Permission::ALL_NONE],
        ],
        'projects' => [
            ['name' => 'view_solar_installation', 'display_name' => 'View Solar Installation', 'allowed_permissions' => Permission::ALL_4_ADDED_1_OWNED_2_BOTH_3_NONE_5],
            ['name' => 'manage_solar_installation', 'display_name' => 'Manage Solar Installation', 'allowed_permissions' => Permission::ALL_4_ADDED_1_OWNED_2_BOTH_3_NONE_5],
        ],
        'products' => [
            ['name' => 'manage_pricing_rules', 'display_name' => 'Manage Pricing Rules', 'allowed_permissions' => Permission::ALL_NONE],
        ],
        'reports' => [
            ['name' => 'view_solar_crm_reports', 'display_name' => 'View Solar CRM Reports', 'allowed_permissions' => Permission::ALL_NONE],
        ],
    ];

    public function run(): void
    {
        $permissionIds = [];

        foreach ($this->permissions as $moduleName => $permissions) {
            $module = Module::withoutGlobalScope(SuperAdminModuleScope::class)
                ->where('module_name', $moduleName)
                ->firstOrFail();

            foreach ($permissions as $permissionData) {
                $permission = Permission::updateOrCreate(
                    [
                        'module_id' => $module->id,
                        'name' => $permissionData['name'],
                    ],
                    [
                        'display_name' => $permissionData['display_name'],
                        'allowed_permissions' => $permissionData['allowed_permissions'],
                        'is_custom' => 1,
                    ]
                );

                $permissionIds[] = $permission->id;
            }
        }

        $allType = PermissionType::where('name', 'all')->value('id');
        $noneType = PermissionType::where('name', 'none')->value('id');

        Company::withoutGlobalScopes()->select('id')->get()->each(function ($company) use ($permissionIds, $allType, $noneType) {
            Role::withoutGlobalScope(CompanyScope::class)
                ->where('company_id', $company->id)
                ->get()
                ->each(function ($role) use ($permissionIds, $allType, $noneType) {
                    foreach ($permissionIds as $permissionId) {
                        PermissionRole::updateOrCreate(
                            [
                                'permission_id' => $permissionId,
                                'role_id' => $role->id,
                            ],
                            [
                                'permission_type_id' => $role->name === 'admin' ? $allType : $noneType,
                            ]
                        );
                    }
                });
        });

        cache()->flush();
    }
}

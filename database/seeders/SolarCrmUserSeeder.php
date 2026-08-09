<?php

namespace Database\Seeders;

use App\Enums\MaritalStatus;
use App\Models\Company;
use App\Models\Designation;
use App\Models\EmployeeDetails;
use App\Models\Role;
use App\Models\Team;
use App\Models\UniversalSearch;
use App\Models\User;
use App\Models\UserAuth;
use App\Scopes\ActiveScope;
use App\Scopes\CompanyScope;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SolarCrmUserSeeder extends Seeder
{
    private array $users = [
        'sales-manager' => [
            'name' => 'Rajesh',
            'email' => 'rajesh@example.com',
        ],
        'sales-executive' => [
            'name' => 'Rakesh',
            'email' => 'rakesh@example.com',
        ],
        'customer-support-executive' => [
            'name' => 'Rahul',
            'email' => 'rahul@example.com',
        ],
    ];

    /**
     * Run the database seeds.
     *
     * The original implementation accepted an optional `$companyId` argument, but Laravel's
     * seeder contract expects a parameter‑less `run()` method.  To preserve the ability to
     * seed a specific company, the logic is now moved into a private helper that accepts
     * the optional ID.  This keeps the public API compatible while still allowing
     * targeted seeding via a custom command if needed.
     */
    public function run(?int $companyId = null): void
    {
        $companyIds = $companyId ? [$companyId] : Company::withoutGlobalScopes()->pluck('id')->all();

        foreach ($companyIds as $id) {
            $this->seedCompanyUsers((int) $id);
        }

        cache()->flush();
    }

    private function seedCompanyUsers(int $companyId): void
    {
        $employeeRole = Role::withoutGlobalScope(CompanyScope::class)
            ->where('name', 'employee')
            ->where('company_id', $companyId)
            ->firstOrFail();

        foreach ($this->users as $roleName => $userData) {
            $solarRole = Role::withoutGlobalScope(CompanyScope::class)
                ->where('name', $roleName)
                ->where('company_id', $companyId)
                ->firstOrFail();

            $email = $this->companyEmail($userData['email'], $companyId);

            $user = User::withoutGlobalScopes([ActiveScope::class, CompanyScope::class])
                ->where('email', $email)
                ->first() ?: new User();

            $user->name = $userData['name'];
            $user->email = $email;
            $user->company_id = $companyId;
            $user->gender = 'male';
            $user->status = 'active';
            $user->login = 'enable';
            $user->permission_sync = 1;
            $user->save();

            $auth = UserAuth::where('email', $email)->first() ?: new UserAuth();
            $auth->email = $email;
            $auth->password = Hash::make('123456');
            $auth->save();

            $user->user_auth_id = $auth->id;
            $user->saveQuietly();

            $this->ensureEmployeeDetails($user, $companyId);
            $user->roles()->syncWithoutDetaching([$employeeRole->id, $solarRole->id]);
            $user->assignUserRolePermission($solarRole->id);

            cache()->forget('sidebar_user_perms_' . $user->id);
        }
    }

    private function ensureEmployeeDetails(User $user, int $companyId): void
    {
        $employee = EmployeeDetails::withoutGlobalScopes()->firstOrNew(['user_id' => $user->id]);
        $employee->company_id = $companyId;
        $employee->employee_id = $employee->employee_id ?: 'EMP-' . (EmployeeDetails::withoutGlobalScopes()->where('company_id', $companyId)->count() + 1);
        $employee->address = $employee->address ?: 'Demo solar CRM user';
        $employee->about_me = $employee->about_me ?: 'Solar CRM role login';
        $employee->hourly_rate = $employee->hourly_rate ?: 0;
        $employee->department_id = $employee->department_id ?: Team::withoutGlobalScopes()->where('company_id', $companyId)->value('id');
        $employee->designation_id = $employee->designation_id ?: Designation::withoutGlobalScopes()->where('company_id', $companyId)->value('id');
        $employee->joining_date = $employee->joining_date ?: now()->toDateTimeString();
        $employee->calendar_view = $employee->calendar_view ?: 'task,events,holiday,tickets,leaves,follow_ups';
        $employee->marital_status = $employee->marital_status ?: MaritalStatus::Single;
        $employee->save();

        UniversalSearch::firstOrCreate(
            [
                'searchable_id' => $user->id,
                'module_type' => 'employee',
                'company_id' => $companyId,
            ],
            [
                'title' => $user->name,
                'route_name' => 'employees.show',
            ]
        );
    }

    private function companyEmail(string $email, int $companyId): string
    {
        if ($companyId === 1) {
            return $email;
        }

        return str_replace('@', $companyId . '@', $email);
    }
}

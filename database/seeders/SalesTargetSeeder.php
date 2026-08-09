<?php

namespace Database\Seeders;

use App\Models\SalesTarget;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class SalesTargetSeeder extends Seeder
{
    public function run($companyId = null): void
    {
        $companyId = $companyId ?: User::whereNotNull('company_id')->value('company_id');

        if (!$companyId) {
            return;
        }

        $salesUser = User::where('company_id', $companyId)->where('name', 'like', '%Sales%')->first();
        $monthStart = Carbon::now()->startOfMonth()->toDateString();
        $monthEnd = Carbon::now()->endOfMonth()->toDateString();

        foreach ([
            ['target_type' => 'revenue', 'target_value' => 1000000],
            ['target_type' => 'deals', 'target_value' => 10],
            ['target_type' => 'capacity_kw', 'target_value' => 50],
        ] as $target) {
            SalesTarget::updateOrCreate(
                [
                    'company_id' => $companyId,
                    'user_id' => $salesUser?->id,
                    'target_type' => $target['target_type'],
                    'start_date' => $monthStart,
                    'end_date' => $monthEnd,
                ],
                [
                    'target_value' => $target['target_value'],
                    'status' => 'active',
                    'notes' => 'Demo monthly solar sales target.',
                ]
            );
        }
    }
}

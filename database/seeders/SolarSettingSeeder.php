<?php

namespace Database\Seeders;

use App\Models\SolarSetting;
use Illuminate\Database\Seeder;

class SolarSettingSeeder extends Seeder
{
    /**
     * Create default solar settings per company (one row each).
     *
     * @return void
     */
    public function run($companyId)
    {
        SolarSetting::updateOrCreate(
            ['company_id' => $companyId],
            [
                'annual_generation_factor' => 1400,
                'opportunity_value_per_kw' => SolarSetting::DEFAULT_OPPORTUNITY_VALUE_PER_KW,
                'discount_approval_threshold' => 5,
            ]
        );
    }
}

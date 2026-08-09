<?php

namespace App\Models;

use App\Services\SolarQuotationCalculator;
use App\Traits\HasCompany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SolarSetting extends BaseModel
{
    use HasCompany;

    public const DEFAULT_OPPORTUNITY_VALUE_PER_KW = 60000;

    protected $table = 'solar_settings';

    protected $guarded = ['id'];

    protected $casts = [
        'annual_generation_factor' => 'float',
        'opportunity_value_per_kw' => 'float',
        'discount_approval_threshold' => 'float',
        'default_subsidy_percentage' => 'float',
        'gst_rate' => 'float',
        'default_panel_warranty_years' => 'integer',
        'default_inverter_warranty_years' => 'integer',
        'default_installation_warranty_years' => 'integer',
        'meta_lead_enabled' => 'boolean',
        'meta_app_secret' => 'encrypted',
        'meta_page_access_token' => 'encrypted',
        'meta_auto_create_deal' => 'boolean',
        'meta_last_lead_at' => 'datetime',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Fetch (or build default) solar settings for the current company.
     */
    public static function current(): self
    {
        $setting = self::where('company_id', company()->id)->first();

        if ($setting) {
            return $setting;
        }

        return new self([
            'company_id' => company()->id,
            'annual_generation_factor' => SolarQuotationCalculator::ANNUAL_GENERATION_FACTOR,
            'opportunity_value_per_kw' => self::DEFAULT_OPPORTUNITY_VALUE_PER_KW,
            'discount_approval_threshold' => SolarQuotationCalculator::DISCOUNT_APPROVAL_THRESHOLD,
            'meta_lead_enabled' => false,
            'meta_auto_create_deal' => true,
            'meta_duplicate_rule' => 'email_or_mobile',
        ]);
    }
}

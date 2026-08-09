<?php

namespace App\Services;

use App\Models\SolarSetting;
use Illuminate\Database\Eloquent\Model;

class SolarQuotationCalculator
{
    /**
     * Approx. annual units generated per kWp for Indian rooftop solar (~4 units/day).
     * Used as fallback when no company solar setting exists.
     */
    public const ANNUAL_GENERATION_FACTOR = 1400;

    /**
     * Discounts above this percent are routed for manager approval.
     * Used as fallback when no company solar setting exists.
     */
    public const DISCOUNT_APPROVAL_THRESHOLD = 5;

    private float $annualGenerationFactor;

    private float $discountApprovalThreshold;

    public function __construct(?SolarSetting $setting = null)
    {
        if (!$setting && function_exists('company')) {
            $setting = SolarSetting::current();
        }

        $this->annualGenerationFactor = $setting?->annual_generation_factor ?: self::ANNUAL_GENERATION_FACTOR;
        $this->discountApprovalThreshold = $setting?->discount_approval_threshold ?: self::DISCOUNT_APPROVAL_THRESHOLD;
    }

    public function annualGenerationFactor(): float
    {
        return $this->annualGenerationFactor;
    }

    public function discountApprovalThreshold(): float
    {
        return $this->discountApprovalThreshold;
    }

    /**
     * Compute and persist the derived solar metrics for an estimate or proposal.
     */
    public function calculate(Model $model): Model
    {
        $capacity = (float) ($model->solar_capacity_kw ?: 0);
        $tariff = (float) ($model->solar_tariff_rate ?: 0);
        $subsidy = (float) ($model->solar_subsidy_amount ?: 0);
        $total = (float) ($model->total ?: 0);

        $annualGeneration = $capacity > 0 ? round($capacity * $this->annualGenerationFactor, 2) : 0;
        $annualSavings = ($annualGeneration > 0 && $tariff > 0) ? round($annualGeneration * $tariff, 2) : 0;

        $netSystemCost = max($total - $subsidy, 0);
        $paybackYears = ($annualSavings > 0 && $netSystemCost > 0) ? round($netSystemCost / $annualSavings, 2) : null;
        $roiPercentage = ($netSystemCost > 0) ? round(($annualSavings / $netSystemCost) * 100, 2) : 0;

        $model->solar_annual_generation_kwh = $annualGeneration;
        $model->solar_annual_savings = $annualSavings;
        $model->solar_payback_years = $paybackYears;
        $model->solar_roi_percentage = $roiPercentage;

        $model->solar_subsidy_percentage = ($total > 0 && $subsidy > 0)
            ? round(($subsidy / $total) * 100, 2)
            : null;

        return $model;
    }

    public function discountPercentage(Model $model): float
    {
        $subTotal = (float) ($model->sub_total ?: 0);
        $discount = (float) ($model->discount ?: 0);

        if ($subTotal <= 0 || $discount <= 0) {
            return 0;
        }

        if ($model->discount_type === 'percent') {
            return round($discount, 2);
        }

        return round(($discount / $subTotal) * 100, 2);
    }

    public function netSystemCost(Model $model): float
    {
        $total = (float) ($model->total ?: 0);
        $subsidy = (float) ($model->solar_subsidy_amount ?: 0);

        return round(max($total - $subsidy, 0), 2);
    }
}

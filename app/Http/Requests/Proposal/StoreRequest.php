<?php

namespace App\Http\Requests\Proposal;

use App\Http\Requests\CoreRequest;

class StoreRequest extends CoreRequest
{

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $setting = company();
        $today = now()->format($setting->date_format);

        return [
            'valid_till' => 'required|date_format:"' . $setting->date_format . '"|after_or_equal:' . $today,
            'sub_total' => 'required',
            'total' => 'required',
            'deal_id' => 'required',
            'solar_capacity_kw' => 'nullable|numeric|min:0|max:999999.99',
            'solar_system_type' => 'nullable|in:on_grid,off_grid,hybrid',
            'solar_tariff_rate' => 'nullable|numeric|min:0|max:999999.99',
            'solar_subsidy_amount' => 'nullable|numeric|min:0|max:9999999999.99',
            'solar_subsidy_percentage' => 'nullable|numeric|min:0|max:100',
            'solar_subsidy_reference' => 'nullable|string|max:255',
            'discount_approval_status' => 'nullable|in:not_required,pending,approved,rejected',
        ];
    }

}

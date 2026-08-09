<?php

namespace App\Http\Requests\Deal;

use App\Http\Requests\CoreRequest;
use App\Traits\CustomFieldsRequestTrait;

class StoreRequest extends CoreRequest
{
    use CustomFieldsRequestTrait;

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
        $rules = array();

        $rules['lead_contact'] = 'required';
        $rules['name'] = 'required';
        $rules['pipeline'] = 'required';
        $rules['stage_id'] = 'required';
        $rules['close_date'] = 'required';
        $rules['value'] = 'required';
        $rules['customer_site_id'] = 'nullable|integer|exists:customer_sites,id';
        $rules['solar_capacity_kw'] = 'nullable|numeric|min:0|max:999999.99';
        $rules['expected_monthly_generation'] = 'nullable|numeric|min:0|max:999999.99';
        $rules['deal_priority'] = 'nullable|in:low,medium,high,urgent';
        $rules['site_survey_required'] = 'nullable|in:yes,no';
        $rules['solar_notes'] = 'nullable|string|max:2000';

        $rules = $this->customFieldRules($rules);

        return $rules;
    }

    public function attributes()
    {
        $attributes = [];

        $attributes = $this->customFieldsAttributes($attributes);

        $attributes['name'] = __('modules.deal.dealName');
        $attributes['stage_id'] = __('modules.deal.leadStages');
        $attributes['solar_capacity_kw'] = __('app.solarCapacityKw');
        $attributes['expected_monthly_generation'] = __('app.expectedMonthlyGeneration');

        return $attributes;
    }

}

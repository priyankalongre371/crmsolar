<?php

namespace App\Http\Requests\Lead;

use App\Http\Requests\CoreRequest;
use App\Traits\CustomFieldsRequestTrait;

class UpdateRequest extends CoreRequest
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
        \Illuminate\Support\Facades\Validator::extend('check_superadmin', function ($attribute, $value, $parameters, $validator) {
            return !\App\Models\User::withoutGlobalScopes([\App\Scopes\ActiveScope::class, \App\Scopes\CompanyScope::class])
                ->where('email', $value)
                ->where('is_superadmin', 1)
                ->exists();
        });

        $rules = [
            'client_name' => 'required',
            'client_email' => 'required|email:rfc,strict|unique:leads,client_email,'.$this->route('lead_contact').',id,company_id,' . company()->id,
            'mobile' => 'nullable|unique:leads,mobile,'.$this->route('lead_contact').',id,company_id,' . company()->id,
            'office' => 'nullable|unique:leads,office,'.$this->route('lead_contact').',id,company_id,' . company()->id,
            'status_id' => 'nullable|exists:lead_status,id',
            'lead_owner' => 'nullable|exists:users,id',
            'sales_executive_id' => 'nullable|exists:users,id',
            'monthly_bill_amount' => 'nullable|numeric|min:0|max:9999999999.99',
            'sanctioned_load_kw' => 'nullable|numeric|min:0|max:999999.99',
            'required_capacity_kw' => 'nullable|numeric|min:0|max:999999.99',
            'property_type' => 'nullable|string|max:100',
            'roof_type' => 'nullable|string|max:100',
            'site_survey_status' => 'nullable|string|in:pending,scheduled,completed,not_required,Pending,Scheduled,Completed,Not Required',
            'electricity_account_no' => 'nullable|string|max:100',
            'discom' => 'nullable|string|max:150',
            'solar_requirement_notes' => 'nullable|string|max:2000',
            'next_follow_up_date' => 'nullable|string',
            'start_time' => 'required_with:next_follow_up_date|nullable|string',
            'follow_up_remark' => 'nullable|string|max:1000',
        ];

        if (request()->has('create_deal') && request()->create_deal == 'on') {
            $rules['name'] = 'required';
            $rules['pipeline'] = 'required';
            $rules['stage_id'] = 'required';
            $rules['close_date'] = 'required';
            $rules['value'] = 'required';
        }

        $rules = $this->customFieldRules($rules);

        return $rules;
    }

    public function attributes()
    {
        $attributes = [];

        $attributes = $this->customFieldsAttributes($attributes);

        $attributes['client_name'] = __('app.name');
        $attributes['client_email'] = __('app.email');
        $attributes['status_id'] = __('app.status');
        $attributes['lead_owner'] = __('app.owner');
        $attributes['sales_executive_id'] = 'Sales Executive';
        $attributes['monthly_bill_amount'] = __('app.monthlyBillAmount');
        $attributes['sanctioned_load_kw'] = __('app.sanctionedLoadKw');
        $attributes['required_capacity_kw'] = __('app.requiredCapacityKw');
        $attributes['site_survey_status'] = __('app.siteSurveyStatus');
        $attributes['next_follow_up_date'] = __('modules.lead.nextFollowUp');
        $attributes['follow_up_remark'] = __('modules.lead.followUp');
        $attributes['name'] = __('modules.deal.dealName');
        $attributes['stage_id'] = __('modules.deal.leadStages');

        return $attributes;
    }

    public function messages()
    {
        return [
            'client_email.check_superadmin' => __('superadmin.emailAlreadyExist'),
        ];
    }

}

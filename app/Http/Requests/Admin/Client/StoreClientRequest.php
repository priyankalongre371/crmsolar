<?php

namespace App\Http\Requests\Admin\Client;

use App\Http\Requests\CoreRequest;
use App\Traits\CustomFieldsRequestTrait;

class StoreClientRequest extends CoreRequest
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
            'name' => 'required',
            'email' => 'nullable|email:rfc,strict|required_if:login,enable|unique:users,email,null,id,company_id,' . company()->id.'|check_superadmin',
            'slack_username' => 'nullable',
            'website' => 'nullable|url',
            'country' => 'required_with:mobile',
            'mobile' => 'nullable|numeric',
            'customer_type' => 'nullable|in:residential,commercial,industrial,government,other',
            'site_name' => 'nullable|string|max:191',
            'electricity_account_no' => 'nullable|string|max:191',
            'installation_address' => 'nullable|string',
            'site_city' => 'nullable|string|max:191',
            'site_state' => 'nullable|string|max:191',
            'site_pincode' => 'nullable|string|max:20',
            'monthly_bill_amount' => 'nullable|numeric|min:0',
            'sanctioned_load_kw' => 'nullable|numeric|min:0',
            'required_capacity_kw' => 'nullable|numeric|min:0',
            'roof_type' => 'nullable|in:rcc,tin_shed,ground_mounted,other',
            'site_survey_status' => 'nullable|in:pending,scheduled,completed,not_required',
            'discom' => 'nullable|string|max:191',
            'solar_notes' => 'nullable|string',
        ];

        $rules = $this->customFieldRules($rules);

        return $rules;
    }

    public function messages()
    {
        return [
            'email.check_superadmin' => __('superadmin.emailAlreadyExist'),
            'website.url' => 'The website format is invalid. Add https:// or http to url'
        ];
    }

    public function attributes()
    {
        $attributes = [];

        $attributes = $this->customFieldsAttributes($attributes);

        return $attributes;
    }

}

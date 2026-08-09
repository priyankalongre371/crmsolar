<?php

namespace App\Http\Requests\CustomerSite;

use App\Http\Requests\CoreRequest;

class UpdateCustomerSiteRequest extends CoreRequest
{
    public function authorize()
    {
        $site = $this->route('customer_site');
        $permission = user()->permission('edit_clients');

        if (is_object($site)) {
            $clientId = $site->client_id;
        }
        else {
            $clientId = optional(\App\Models\CustomerSite::find($site))->client_id;
        }

        return $permission === 'all'
            || ($permission === 'owned' && $clientId == user()->id)
            || in_array($permission, ['added', 'both']);
    }

    public function rules()
    {
        return [
            'site_name' => 'required|string|max:255',
            'address' => 'nullable|string|max:1000',
            'state' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'pincode' => 'nullable|string|max:20',
            'gps_lat' => 'nullable|numeric|between:-90,90',
            'gps_lng' => 'nullable|numeric|between:-180,180',
            'electricity_account_no' => 'nullable|string|max:100',
            'monthly_bill_amount' => 'nullable|numeric|min:0|max:9999999999.99',
            'sanctioned_load_kw' => 'nullable|numeric|min:0|max:999999.99',
            'required_capacity_kw' => 'nullable|numeric|min:0|max:999999.99',
            'roof_type' => 'nullable|string|max:100',
            'site_survey_status' => 'nullable|string|in:pending,scheduled,completed,not_required',
            'discom' => 'nullable|string|max:150',
            'solar_notes' => 'nullable|string|max:2000',
        ];
    }
}

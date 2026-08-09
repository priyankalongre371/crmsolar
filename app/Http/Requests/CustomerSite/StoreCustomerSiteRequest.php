<?php

namespace App\Http\Requests\CustomerSite;

use App\Http\Requests\CoreRequest;

class StoreCustomerSiteRequest extends CoreRequest
{
    public function authorize()
    {
        return in_array(user()->permission('add_clients'), ['all', 'added', 'both']);
    }

    public function rules()
    {
        return [
            'client_id' => 'required|exists:users,id',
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

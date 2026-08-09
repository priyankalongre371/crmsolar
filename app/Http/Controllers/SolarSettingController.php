<?php

namespace App\Http\Controllers;

use App\Helper\Reply;
use App\Models\LeadSource;
use App\Models\SolarSetting;
use App\Models\User;
use Illuminate\Http\Request;

class SolarSettingController extends AccountBaseController
{
    public function __construct()
    {
        parent::__construct();

        $this->middleware(function ($request, $next) {
            abort_403(user()->permission('manage_company_setting') != 'all');

            return $next($request);
        });
    }

    public function index()
    {
        $this->pageTitle = __('app.menu.solarSettings');
        $this->activeSettingMenu = 'solar_settings';
        $this->setting = SolarSetting::current();
        $this->leadSources = LeadSource::orderBy('type')->get();
        $this->employees = User::allEmployees(null, 'active');

        return view('solar-settings.index', $this->data);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'annual_generation_factor' => 'required|numeric|min:0|max:99999.99',
            'opportunity_value_per_kw' => 'required|numeric|min:0|max:9999999999.99',
            'discount_approval_threshold' => 'required|numeric|min:0|max:100',
            'default_subsidy_percentage' => 'nullable|numeric|min:0|max:100',
            'gst_rate' => 'nullable|numeric|min:0|max:100',
            'quotation_terms' => 'nullable|string|max:5000',
            'default_panel_warranty_years' => 'nullable|integer|min:0|max:100',
            'default_inverter_warranty_years' => 'nullable|integer|min:0|max:100',
            'default_installation_warranty_years' => 'nullable|integer|min:0|max:100',
            'meta_lead_enabled' => 'nullable|boolean',
            'meta_app_id' => 'nullable|string|max:191',
            'meta_app_secret' => 'nullable|string|max:2000',
            'meta_verify_token' => 'nullable|string|max:191',
            'meta_page_id' => 'nullable|string|max:191',
            'meta_page_access_token' => 'nullable|string|max:5000',
            'meta_default_source_id' => 'nullable|integer|exists:lead_sources,id',
            'meta_default_lead_owner_id' => 'nullable|integer|exists:users,id',
            'meta_auto_create_deal' => 'nullable|boolean',
            'meta_duplicate_rule' => 'nullable|in:email_or_mobile,email,mobile,none',
        ]);

        $data['meta_lead_enabled'] = $request->boolean('meta_lead_enabled');
        $data['meta_auto_create_deal'] = $request->boolean('meta_auto_create_deal');
        $data['meta_duplicate_rule'] = $data['meta_duplicate_rule'] ?? 'email_or_mobile';

        $setting = SolarSetting::updateOrCreate(
            ['company_id' => company()->id],
            $data
        );

        return Reply::successWithData(__('messages.updateSuccess'), ['setting' => $setting]);
    }
}

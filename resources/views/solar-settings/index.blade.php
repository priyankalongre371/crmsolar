@extends('layouts.app')

@section('content')

    <!-- SETTINGS START -->
    <div class="w-100 d-flex ">

        <x-setting-sidebar :activeMenu="$activeSettingMenu"/>

        <x-setting-card method="POST">
            <x-slot name="header">
                <div class="s-b-n-header" id="tabs">
                    <h2 class="mb-0 p-20 f-21 font-weight-normal  border-bottom-grey">
                        @lang($pageTitle)</h2>
                </div>
            </x-slot>

            <div class="col-lg-12 col-md-12 ntfcn-tab-content-left w-100 p-4 ">
                <div class="row">
                    <div class="col-lg-6">
                        <x-forms.text class="mr-0 mr-lg-2 mr-md-2"
                            :fieldLabel="__('app.annualGenerationFactor')"
                            :fieldPlaceholder="__('placeholders.annualGenerationFactor')"
                            fieldName="annual_generation_factor"
                            fieldId="annual_generation_factor"
                            :fieldHelp="__('app.annualGenerationFactorHelp')"
                            :fieldValue="$setting->annual_generation_factor" />
                    </div>
                    <div class="col-lg-6">
                        <x-forms.text class="mr-0 mr-lg-2 mr-md-2"
                            :fieldLabel="__('app.opportunityValuePerKw')"
                            :fieldPlaceholder="__('placeholders.opportunityValuePerKw')"
                            fieldName="opportunity_value_per_kw"
                            fieldId="opportunity_value_per_kw"
                            :fieldHelp="__('app.opportunityValuePerKwHelp')"
                            :fieldValue="$setting->opportunity_value_per_kw ?? \App\Models\SolarSetting::DEFAULT_OPPORTUNITY_VALUE_PER_KW" />
                    </div>
                    <div class="col-lg-6">
                        <x-forms.text class="mr-0 mr-lg-2 mr-md-2"
                            :fieldLabel="__('app.discountApprovalThreshold')"
                            :fieldPlaceholder="__('placeholders.discountApprovalThreshold')"
                            fieldName="discount_approval_threshold"
                            fieldId="discount_approval_threshold"
                            :fieldValue="$setting->discount_approval_threshold" />
                    </div>
                </div>

                <h4 class="f-16 f-w-500 mb-2 mt-4">@lang('app.defaults')</h4>
                <div class="row">
                    <div class="col-lg-6">
                        <x-forms.text class="mr-0 mr-lg-2 mr-md-2"
                            :fieldLabel="__('app.defaultSubsidyPercentage')"
                            :fieldPlaceholder="__('placeholders.subsidyPercentage')"
                            fieldName="default_subsidy_percentage"
                            fieldId="default_subsidy_percentage"
                            :fieldValue="$setting->default_subsidy_percentage" />
                    </div>
                    <div class="col-lg-6">
                        <x-forms.text class="mr-0 mr-lg-2 mr-md-2"
                            :fieldLabel="__('app.gstRate')"
                            :fieldPlaceholder="__('placeholders.gstRate')"
                            fieldName="gst_rate"
                            fieldId="gst_rate"
                            :fieldValue="$setting->gst_rate" />
                    </div>
                    <div class="col-lg-4">
                        <x-forms.number class="mr-0 mr-lg-2 mr-md-2"
                            :fieldLabel="__('app.panelWarrantyYears')"
                            fieldName="default_panel_warranty_years"
                            fieldId="default_panel_warranty_years"
                            :fieldValue="$setting->default_panel_warranty_years" fieldRequired="false" />
                    </div>
                    <div class="col-lg-4">
                        <x-forms.number class="mr-0 mr-lg-2 mr-md-2"
                            :fieldLabel="__('app.inverterWarrantyYears')"
                            fieldName="default_inverter_warranty_years"
                            fieldId="default_inverter_warranty_years"
                            :fieldValue="$setting->default_inverter_warranty_years" fieldRequired="false" />
                    </div>
                    <div class="col-lg-4">
                        <x-forms.number class="mr-0 mr-lg-2 mr-md-2"
                            :fieldLabel="__('app.installationWarrantyYears')"
                            fieldName="default_installation_warranty_years"
                            fieldId="default_installation_warranty_years"
                            :fieldValue="$setting->default_installation_warranty_years" fieldRequired="false" />
                    </div>
                </div>

                <div class="row mt-3">
                    <div class="col-md-12">
                        <x-forms.textarea class="mr-0 mr-lg-2 mr-md-2"
                            :fieldLabel="__('app.quotationTerms')"
                            fieldName="quotation_terms"
                            fieldId="quotation_terms"
                            :fieldValue="$setting->quotation_terms"
                            :fieldPlaceholder="__('placeholders.quotationTerms')" />
                    </div>
                </div>

                {{--
                <h4 class="f-16 f-w-500 mb-2 mt-4">Meta Lead Ads</h4>
                <div class="row">
                    <div class="col-lg-4">
                        <x-forms.select fieldId="meta_lead_enabled" fieldName="meta_lead_enabled" fieldLabel="Enable Meta Leads">
                            <option value="0" @selected(!$setting->meta_lead_enabled)>@lang('app.no')</option>
                            <option value="1" @selected($setting->meta_lead_enabled)>@lang('app.yes')</option>
                        </x-forms.select>
                    </div>
                    <div class="col-lg-4">
                        <x-forms.select fieldId="meta_auto_create_deal" fieldName="meta_auto_create_deal" fieldLabel="Auto Create Deal">
                            <option value="1" @selected($setting->meta_auto_create_deal)>@lang('app.yes')</option>
                            <option value="0" @selected(!$setting->meta_auto_create_deal)>@lang('app.no')</option>
                        </x-forms.select>
                    </div>
                    <div class="col-lg-4">
                        <x-forms.select fieldId="meta_duplicate_rule" fieldName="meta_duplicate_rule" fieldLabel="Duplicate Rule">
                            <option value="email_or_mobile" @selected(($setting->meta_duplicate_rule ?: 'email_or_mobile') == 'email_or_mobile')>Email or Mobile</option>
                            <option value="email" @selected($setting->meta_duplicate_rule == 'email')>Email Only</option>
                            <option value="mobile" @selected($setting->meta_duplicate_rule == 'mobile')>Mobile Only</option>
                            <option value="none" @selected($setting->meta_duplicate_rule == 'none')>Allow Duplicate</option>
                        </x-forms.select>
                    </div>
                    <div class="col-lg-6">
                        <x-forms.text :fieldLabel="'Meta App ID'" fieldName="meta_app_id"
                            fieldId="meta_app_id" :fieldValue="$setting->meta_app_id" />
                    </div>
                    <div class="col-lg-6">
                        <x-forms.password :fieldLabel="'Meta App Secret'" fieldName="meta_app_secret"
                            fieldId="meta_app_secret" fieldPlaceholder="Meta App Secret"
                            :fieldValue="$setting->meta_app_secret" />
                    </div>
                    <div class="col-lg-6">
                        <x-forms.text :fieldLabel="'Webhook Verify Token'" fieldName="meta_verify_token"
                            fieldId="meta_verify_token" :fieldValue="$setting->meta_verify_token" />
                    </div>
                    <div class="col-lg-6">
                        <x-forms.text :fieldLabel="'Meta Page ID'" fieldName="meta_page_id"
                            fieldId="meta_page_id" :fieldValue="$setting->meta_page_id" />
                    </div>
                    <div class="col-md-12">
                        <x-forms.textarea :fieldLabel="'Long-Lived Page Access Token'"
                            fieldName="meta_page_access_token" fieldId="meta_page_access_token"
                            :fieldValue="$setting->meta_page_access_token" />
                    </div>
                    <div class="col-lg-6">
                        <x-forms.select fieldId="meta_default_source_id" fieldName="meta_default_source_id" fieldLabel="Default Lead Source">
                            <option value="">--</option>
                            @foreach ($leadSources as $source)
                                <option value="{{ $source->id }}" @selected($setting->meta_default_source_id == $source->id)>{{ $source->type }}</option>
                            @endforeach
                        </x-forms.select>
                    </div>
                    <div class="col-lg-6">
                        <x-forms.select fieldId="meta_default_lead_owner_id" fieldName="meta_default_lead_owner_id" fieldLabel="Default Lead Owner">
                            <option value="">--</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}" @selected($setting->meta_default_lead_owner_id == $employee->id)>{{ $employee->name }}</option>
                            @endforeach
                        </x-forms.select>
                    </div>
                    <div class="col-md-12">
                        <x-alert type="info" class="mt-3">
                            Webhook URL: {{ url('/meta-lead-webhook') }}
                        </x-alert>
                    </div>
                </div>
                --}}
            </div>

            <x-slot name="action">
                <div class="w-100 border-top-grey">
                    <x-setting-form-actions>
                        <x-forms.button-primary id="save-form" class="mr-3" icon="check">@lang('app.save')
                        </x-forms.button-primary>
                    </x-setting-form-actions>
                </div>
            </x-slot>

        </x-setting-card>

    </div>
    <!-- SETTINGS END -->
@endsection

@push('scripts')
    <script>
        $('#save-form').click(function () {
            var url = "{{ route('solar-settings.update') }}";

            $.easyAjax({
                url: url,
                container: '#editSettings',
                type: "POST",
                disableButton: true,
                blockUI: true,
                buttonSelector: "#save-form",
                data: $('#editSettings').serialize(),
            })
        });
    </script>
@endpush

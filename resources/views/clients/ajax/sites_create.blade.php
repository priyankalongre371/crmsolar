<div class="row">
    <div class="col-sm-12">
        <x-form id="save-site-data-form" method="POST" :action="route('customer-sites.store')">
            <input type="hidden" name="client_id" value="{{ $client->id ?? request('client') }}">

            <div class="row">
                <div class="col-lg-6 col-md-6">
                    <x-forms.text :fieldLabel="__('app.siteName')" fieldName="site_name"
                        fieldId="site_name" :fieldPlaceholder="__('placeholders.name')" fieldRequired="true" />
                </div>

                <div class="col-lg-6 col-md-6">
                    <x-forms.text :fieldLabel="__('app.electricityAccountNo')" fieldName="electricity_account_no"
                        fieldId="electricity_account_no" :fieldPlaceholder="__('placeholders.electricityAccountNo')" />
                </div>

                <div class="col-lg-12 col-md-12">
                    <x-forms.textarea :fieldLabel="__('app.installationAddress')" fieldName="address"
                        fieldId="address" :fieldPlaceholder="__('placeholders.address')" rows="3">
                    </x-forms.textarea>
                </div>

                <div class="col-lg-4 col-md-6">
                    <x-forms.text :fieldLabel="__('modules.client.city')" fieldName="city"
                        fieldId="city" :fieldPlaceholder="__('placeholders.city')" />
                </div>

                <div class="col-lg-4 col-md-6">
                    <x-forms.text :fieldLabel="__('modules.client.state')" fieldName="state"
                        fieldId="state" :fieldPlaceholder="__('placeholders.state')" />
                </div>

                <div class="col-lg-4 col-md-6">
                    <x-forms.text :fieldLabel="__('modules.client.postalCode')" fieldName="pincode"
                        fieldId="pincode" :fieldPlaceholder="__('placeholders.postalCode')" />
                </div>

                <div class="col-lg-4 col-md-6">
                    <x-forms.text :fieldLabel="__('app.gpsCoordinates') . ' (Lat)'" fieldName="gps_lat"
                        fieldId="gps_lat" :fieldPlaceholder="__('placeholders.latitude')" />
                </div>

                <div class="col-lg-4 col-md-6">
                    <x-forms.text :fieldLabel="__('app.gpsCoordinates') . ' (Lng)'" fieldName="gps_lng"
                        fieldId="gps_lng" :fieldPlaceholder="__('placeholders.longitude')" />
                </div>

                <div class="col-12">
                    <h5 class="mt-4 mb-0">@lang('app.solarDetails')</h5>
                </div>

                <div class="col-lg-4 col-md-6">
                    <x-forms.text :fieldLabel="__('app.monthlyBillAmount')" fieldName="monthly_bill_amount"
                        fieldId="monthly_bill_amount" :fieldPlaceholder="__('placeholders.monthlyBillAmount')" />
                </div>

                <div class="col-lg-4 col-md-6">
                    <x-forms.text :fieldLabel="__('app.sanctionedLoadKw')" fieldName="sanctioned_load_kw"
                        fieldId="sanctioned_load_kw" :fieldPlaceholder="__('placeholders.sanctionedLoadKw')" />
                </div>

                <div class="col-lg-4 col-md-6">
                    <x-forms.text :fieldLabel="__('app.requiredCapacityKw')" fieldName="required_capacity_kw"
                        fieldId="required_capacity_kw" :fieldPlaceholder="__('placeholders.requiredCapacityKw')" />
                </div>

                <div class="col-lg-4 col-md-6">
                    <x-forms.select fieldId="roof_type" fieldName="roof_type" :fieldLabel="__('app.roofType')">
                        <option value="">--</option>
                        <option value="rcc">@lang('app.roofTypes.rcc')</option>
                        <option value="tin_shed">@lang('app.roofTypes.tin_shed')</option>
                        <option value="ground_mounted">@lang('app.roofTypes.ground_mounted')</option>
                        <option value="other">@lang('app.roofTypes.other')</option>
                    </x-forms.select>
                </div>

                <div class="col-lg-4 col-md-6">
                    <x-forms.select fieldId="site_survey_status" fieldName="site_survey_status" :fieldLabel="__('app.siteSurveyStatus')">
                        <option value="pending">@lang('app.siteSurveyStatuses.pending')</option>
                        <option value="scheduled">@lang('app.siteSurveyStatuses.scheduled')</option>
                        <option value="completed">@lang('app.siteSurveyStatuses.completed')</option>
                        <option value="not_required">@lang('app.siteSurveyStatuses.not_required')</option>
                    </x-forms.select>
                </div>

                <div class="col-lg-4 col-md-6">
                    <x-forms.text :fieldLabel="__('app.discom')" fieldName="discom"
                        fieldId="discom" :fieldPlaceholder="__('placeholders.discom')" />
                </div>

                <div class="col-lg-12 col-md-12">
                    <x-forms.textarea :fieldLabel="__('app.solarNotes')" fieldName="solar_notes"
                        fieldId="solar_notes" :fieldPlaceholder="__('placeholders.solarNotes')" rows="3">
                    </x-forms.textarea>
                </div>
            </div>

            <x-form-actions>
                <x-forms.button-primary id="save-site-form" class="mr-3" icon="check">@lang('app.save')
                </x-forms.button-primary>
                <x-forms.button-cancel data-dismiss="modal" class="border-0">@lang('app.cancel')
                </x-forms.button-cancel>
            </x-form-actions>
        </x-form>
    </div>
</div>

<script>
    $('#save-site-data-form').off('submit').on('submit', function(e) {
        e.preventDefault();
        saveSite('save-site-data-form', '#save-site-form', "{{ route('customer-sites.store') }}");
    });

    $('#save-site-form').off('click').on('click', function(e) {
        e.preventDefault();
        $('#save-site-data-form').trigger('submit');
    });
</script>

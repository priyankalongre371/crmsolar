<div class="row">
    <div class="col-sm-12">
        <x-form id="update-site-data-form" method="POST" :action="route('customer-sites.update', $site->id)">
            <input type="hidden" name="_method" value="PUT">

            <div class="row">
                <div class="col-lg-6 col-md-6">
                    <x-forms.text :fieldLabel="__('app.siteName')" fieldName="site_name"
                        fieldId="site_name" :fieldPlaceholder="__('placeholders.name')" fieldRequired="true"
                        :fieldValue="$site->site_name" />
                </div>

                <div class="col-lg-6 col-md-6">
                    <x-forms.text :fieldLabel="__('app.electricityAccountNo')" fieldName="electricity_account_no"
                        fieldId="electricity_account_no" :fieldPlaceholder="__('placeholders.electricityAccountNo')"
                        :fieldValue="$site->electricity_account_no" />
                </div>

                <div class="col-lg-12 col-md-12">
                    <x-forms.textarea :fieldLabel="__('app.installationAddress')" fieldName="address"
                        fieldId="address" :fieldPlaceholder="__('placeholders.address')" rows="3"
                        :fieldValue="$site->address">
                    </x-forms.textarea>
                </div>

                <div class="col-lg-4 col-md-6">
                    <x-forms.text :fieldLabel="__('modules.client.city')" fieldName="city"
                        fieldId="city" :fieldPlaceholder="__('placeholders.city')"
                        :fieldValue="$site->city" />
                </div>

                <div class="col-lg-4 col-md-6">
                    <x-forms.text :fieldLabel="__('modules.client.state')" fieldName="state"
                        fieldId="state" :fieldPlaceholder="__('placeholders.state')"
                        :fieldValue="$site->state" />
                </div>

                <div class="col-lg-4 col-md-6">
                    <x-forms.text :fieldLabel="__('modules.client.postalCode')" fieldName="pincode"
                        fieldId="pincode" :fieldPlaceholder="__('placeholders.postalCode')"
                        :fieldValue="$site->pincode" />
                </div>

                <div class="col-lg-4 col-md-6">
                    <x-forms.text :fieldLabel="__('app.gpsCoordinates') . ' (Lat)'" fieldName="gps_lat"
                        fieldId="gps_lat" :fieldPlaceholder="__('placeholders.latitude')"
                        :fieldValue="$site->gps_lat" />
                </div>

                <div class="col-lg-4 col-md-6">
                    <x-forms.text :fieldLabel="__('app.gpsCoordinates') . ' (Lng)'" fieldName="gps_lng"
                        fieldId="gps_lng" :fieldPlaceholder="__('placeholders.longitude')"
                        :fieldValue="$site->gps_lng" />
                </div>

                <div class="col-12">
                    <h5 class="mt-4 mb-0">@lang('app.solarDetails')</h5>
                </div>

                <div class="col-lg-4 col-md-6">
                    <x-forms.text :fieldLabel="__('app.monthlyBillAmount')" fieldName="monthly_bill_amount"
                        fieldId="monthly_bill_amount" :fieldPlaceholder="__('placeholders.monthlyBillAmount')"
                        :fieldValue="$site->monthly_bill_amount" />
                </div>

                <div class="col-lg-4 col-md-6">
                    <x-forms.text :fieldLabel="__('app.sanctionedLoadKw')" fieldName="sanctioned_load_kw"
                        fieldId="sanctioned_load_kw" :fieldPlaceholder="__('placeholders.sanctionedLoadKw')"
                        :fieldValue="$site->sanctioned_load_kw" />
                </div>

                <div class="col-lg-4 col-md-6">
                    <x-forms.text :fieldLabel="__('app.requiredCapacityKw')" fieldName="required_capacity_kw"
                        fieldId="required_capacity_kw" :fieldPlaceholder="__('placeholders.requiredCapacityKw')"
                        :fieldValue="$site->required_capacity_kw" />
                </div>

                <div class="col-lg-4 col-md-6">
                    <x-forms.select fieldId="roof_type" fieldName="roof_type" :fieldLabel="__('app.roofType')">
                        <option value="">--</option>
                        <option @selected($site->roof_type == 'rcc') value="rcc">@lang('app.roofTypes.rcc')</option>
                        <option @selected($site->roof_type == 'tin_shed') value="tin_shed">@lang('app.roofTypes.tin_shed')</option>
                        <option @selected($site->roof_type == 'ground_mounted') value="ground_mounted">@lang('app.roofTypes.ground_mounted')</option>
                        <option @selected($site->roof_type == 'other') value="other">@lang('app.roofTypes.other')</option>
                    </x-forms.select>
                </div>

                <div class="col-lg-4 col-md-6">
                    <x-forms.select fieldId="site_survey_status" fieldName="site_survey_status" :fieldLabel="__('app.siteSurveyStatus')">
                        <option @selected($site->site_survey_status == 'pending') value="pending">@lang('app.siteSurveyStatuses.pending')</option>
                        <option @selected($site->site_survey_status == 'scheduled') value="scheduled">@lang('app.siteSurveyStatuses.scheduled')</option>
                        <option @selected($site->site_survey_status == 'completed') value="completed">@lang('app.siteSurveyStatuses.completed')</option>
                        <option @selected($site->site_survey_status == 'not_required') value="not_required">@lang('app.siteSurveyStatuses.not_required')</option>
                    </x-forms.select>
                </div>

                <div class="col-lg-4 col-md-6">
                    <x-forms.text :fieldLabel="__('app.discom')" fieldName="discom"
                        fieldId="discom" :fieldPlaceholder="__('placeholders.discom')"
                        :fieldValue="$site->discom" />
                </div>

                <div class="col-lg-12 col-md-12">
                    <x-forms.textarea :fieldLabel="__('app.solarNotes')" fieldName="solar_notes"
                        fieldId="solar_notes" :fieldPlaceholder="__('placeholders.solarNotes')" rows="3"
                        :fieldValue="$site->solar_notes">
                    </x-forms.textarea>
                </div>
            </div>

            <x-form-actions>
                <x-forms.button-primary id="update-site-form" class="mr-3" icon="check">@lang('app.update')
                </x-forms.button-primary>
                <x-forms.button-cancel data-dismiss="modal" class="border-0">@lang('app.cancel')
                </x-forms.button-cancel>
            </x-form-actions>
        </x-form>
    </div>
</div>

<script>
    $('#update-site-data-form').off('submit').on('submit', function(e) {
        e.preventDefault();
        updateSite('update-site-data-form', '#update-site-form', "{{ route('customer-sites.update', $site->id) }}");
    });

    $('#update-site-form').off('click').on('click', function(e) {
        e.preventDefault();
        $('#update-site-data-form').trigger('submit');
    });
</script>

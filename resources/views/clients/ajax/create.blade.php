<div class="row">
    <div class="col-sm-12">
        <x-form id="save-client-data-form">
            <input type="hidden" name="login" value="disable">
            <input type="hidden" name="sendMail" value="no">
            <input type="hidden" name="locale" value="{{ user()->locale ?: 'en' }}">
            <input type="hidden" name="add_more" value="false" id="add_more">

            @if (isset($lead->id))
                <input type="hidden" name="lead" value="{{ $lead->id }}">
            @endif

            <input type="hidden" name="address" id="address" value="{{ $lead->address ?? '' }}">
            <input type="hidden" name="city" id="city" value="{{ $lead->city ?? '' }}">
            <input type="hidden" name="state" id="state" value="{{ $lead->state ?? '' }}">
            <input type="hidden" name="postal_code" id="postal_code" value="{{ $lead->postal_code ?? '' }}">

            <div class="add-client bg-white rounded">
                <h4 class="mb-0 p-20 f-21 font-weight-normal border-bottom-grey">Customer Details</h4>

                <div class="row p-20">
                    <div class="col-md-4">
                        <x-forms.text fieldId="name" fieldLabel="Customer Name" fieldName="name"
                            fieldRequired="true" :fieldPlaceholder="__('placeholders.name')"
                            :fieldValue="$lead->client_name ?? ''" />
                    </div>

                    <div class="col-md-4">
                        <x-forms.email fieldId="email" :fieldLabel="__('app.email')" fieldName="email"
                            :fieldPlaceholder="__('placeholders.email')" :fieldValue="$lead->client_email ?? ''" />
                    </div>

                    <div class="col-md-4">
                        <x-forms.label class="my-3" fieldId="mobile" :fieldLabel="__('app.mobile')" />
                        <x-forms.input-group style="margin-top:-4px">
                            <x-forms.select fieldId="country_phonecode" fieldName="country_phonecode" search="true">
                                @foreach ($countries as $item)
                                    <option data-country-iso="{{ $item->iso }}" data-content="{{ $item->flagSpanCountryCode() }}"
                                        @selected((isset($lead) && $item->nicename == $lead->country) || (!isset($lead) && $item->phonecode == defaultPhoneCode()))
                                        value="{{ $item->phonecode }}">{{ $item->phonecode }}</option>
                                @endforeach
                            </x-forms.select>
                            <input type="tel" class="form-control height-35 f-14" placeholder="@lang('placeholders.mobile')"
                                name="mobile" id="mobile" value="{{ $lead->mobile ?? '' }}">
                        </x-forms.input-group>
                    </div>

                    <div class="col-md-4">
                        <x-forms.select fieldId="country" :fieldLabel="__('app.country')" fieldName="country" search="true">
                            @foreach ($countries as $item)
                                <option data-phonecode="{{ $item->phonecode }}" data-iso="{{ $item->iso }}"
                                    data-content="<span class='flag-icon flag-icon-{{ strtolower($item->iso) }} flag-icon-squared'></span> {{ $item->nicename }}"
                                    @selected((isset($lead) && $item->nicename == $lead->country) || (!isset($lead) && $item->id == (user()->country_id ?: defaultCountryId())))
                                    value="{{ $item->id }}">{{ $item->nicename }}</option>
                            @endforeach
                        </x-forms.select>
                    </div>

                    <div class="col-md-4">
                        <x-forms.select fieldId="customer_type" fieldName="customer_type" fieldLabel="Customer Type">
                            <option value="residential">Residential</option>
                            <option value="commercial">Commercial</option>
                            <option value="industrial">Industrial</option>
                            <option value="government">Government</option>
                            <option value="other">Other</option>
                        </x-forms.select>
                    </div>

                    <div class="col-md-4">
                        <x-forms.text fieldId="company_name" fieldLabel="Company / Consumer Name"
                            fieldName="company_name" :fieldPlaceholder="__('placeholders.company')"
                            :fieldValue="$lead->company_name ?? ''" />
                    </div>

                    <div class="col-md-4">
                        <x-forms.text fieldId="aadhaar_number" :fieldLabel="__('app.aadhaar')"
                            fieldName="aadhaar_number" :fieldPlaceholder="__('placeholders.aadhaar')" />
                    </div>

                    <div class="col-md-4">
                        <x-forms.text fieldId="pan_number" :fieldLabel="__('app.pan')"
                            fieldName="pan_number" :fieldPlaceholder="__('placeholders.pan')" />
                    </div>

                    <div class="col-md-4">
                        <x-forms.text fieldId="gst_number" :fieldLabel="__('app.gstNumber')"
                            fieldName="gst_number" :fieldPlaceholder="__('placeholders.gstNumber')" />
                    </div>
                </div>

                <h4 class="mb-0 p-20 f-21 font-weight-normal border-top-grey">Primary Installation Site</h4>

                <div class="row p-20">
                    <div class="col-md-4">
                        <x-forms.text fieldId="site_name" :fieldLabel="__('app.siteName')" fieldName="site_name"
                            :fieldPlaceholder="__('placeholders.name')" fieldValue="Primary Site" />
                    </div>

                    <div class="col-md-4">
                        <x-forms.text fieldId="electricity_account_no" :fieldLabel="__('app.electricityAccountNo')"
                            fieldName="electricity_account_no" :fieldPlaceholder="__('placeholders.electricityAccountNo')"
                            :fieldValue="$lead->electricity_account_no ?? ''" />
                    </div>

                    <div class="col-md-4">
                        <x-forms.text fieldId="discom" :fieldLabel="__('app.discom')" fieldName="discom"
                            :fieldPlaceholder="__('placeholders.discom')" :fieldValue="$lead->discom ?? ''" />
                    </div>

                    <div class="col-md-12">
                        <x-forms.textarea fieldId="installation_address" :fieldLabel="__('app.installationAddress')"
                            fieldName="installation_address" :fieldPlaceholder="__('placeholders.address')"
                            :fieldValue="$lead->address ?? ''" />
                    </div>

                    <div class="col-md-4">
                        <x-forms.text fieldId="site_city" :fieldLabel="__('modules.client.city')" fieldName="site_city"
                            :fieldPlaceholder="__('placeholders.city')" :fieldValue="$lead->city ?? ''" />
                    </div>

                    <div class="col-md-4">
                        <x-forms.text fieldId="site_state" :fieldLabel="__('modules.client.state')" fieldName="site_state"
                            :fieldPlaceholder="__('placeholders.state')" :fieldValue="$lead->state ?? ''" />
                    </div>

                    <div class="col-md-4">
                        <x-forms.text fieldId="site_pincode" :fieldLabel="__('modules.client.postalCode')"
                            fieldName="site_pincode" :fieldPlaceholder="__('placeholders.postalCode')"
                            :fieldValue="$lead->postal_code ?? ''" />
                    </div>

                    <div class="col-md-4">
                        <x-forms.text fieldId="monthly_bill_amount" :fieldLabel="__('app.monthlyBillAmount')"
                            fieldName="monthly_bill_amount" :fieldPlaceholder="__('placeholders.monthlyBillAmount')"
                            :fieldValue="$lead->monthly_bill_amount ?? ''" />
                    </div>

                    <div class="col-md-4">
                        <x-forms.text fieldId="sanctioned_load_kw" :fieldLabel="__('app.sanctionedLoadKw')"
                            fieldName="sanctioned_load_kw" :fieldPlaceholder="__('placeholders.sanctionedLoadKw')" />
                    </div>

                    <div class="col-md-4">
                        <x-forms.text fieldId="required_capacity_kw" :fieldLabel="__('app.requiredCapacityKw')"
                            fieldName="required_capacity_kw" :fieldPlaceholder="__('placeholders.requiredCapacityKw')"
                            :fieldValue="$lead->required_capacity_kw ?? ''" />
                    </div>

                    <div class="col-md-4">
                        <x-forms.select fieldId="roof_type" fieldName="roof_type" :fieldLabel="__('app.roofType')">
                            <option value="">--</option>
                            <option value="rcc" @selected(($lead->roof_type ?? '') == 'rcc')>@lang('app.roofTypes.rcc')</option>
                            <option value="tin_shed" @selected(($lead->roof_type ?? '') == 'tin_shed')>@lang('app.roofTypes.tin_shed')</option>
                            <option value="ground_mounted" @selected(($lead->roof_type ?? '') == 'ground_mounted')>@lang('app.roofTypes.ground_mounted')</option>
                            <option value="other" @selected(($lead->roof_type ?? '') == 'other')>@lang('app.roofTypes.other')</option>
                        </x-forms.select>
                    </div>

                    <div class="col-md-4">
                        <x-forms.select fieldId="site_survey_status" fieldName="site_survey_status" :fieldLabel="__('app.siteSurveyStatus')">
                            <option value="pending">@lang('app.siteSurveyStatuses.pending')</option>
                            <option value="scheduled">@lang('app.siteSurveyStatuses.scheduled')</option>
                            <option value="completed">@lang('app.siteSurveyStatuses.completed')</option>
                            <option value="not_required">@lang('app.siteSurveyStatuses.not_required')</option>
                        </x-forms.select>
                    </div>

                    <div class="col-md-12">
                        <x-forms.textarea fieldId="solar_notes" :fieldLabel="__('app.solarNotes')"
                            fieldName="solar_notes" :fieldPlaceholder="__('placeholders.solarNotes')"
                            :fieldValue="$lead->solar_requirement_notes ?? ''" />
                    </div>
                </div>

                <x-forms.custom-field :fields="$fields"></x-forms.custom-field>

                <x-form-actions>
                    <x-forms.button-primary id="save-client-form" class="mr-3" icon="check">@lang('app.save')</x-forms.button-primary>
                    <x-forms.button-secondary class="mr-3" id="save-more-client-form" icon="check-double">@lang('app.saveAddMore')</x-forms.button-secondary>
                    <x-forms.button-cancel :link="route('clients.index')" class="border-0">@lang('app.cancel')</x-forms.button-cancel>
                </x-form-actions>
            </div>
        </x-form>
    </div>
</div>

<script>
    $(document).ready(function() {
        function updatePhoneCode() {
            var phonecode = $('#country').find(':selected').data('phonecode');
            var iso = $('#country').find(':selected').data('iso');

            $('#country_phonecode').find('option').each(function () {
                if ($(this).data('country-iso') === iso) {
                    $(this).val(phonecode);
                    $(this).prop('selected', true);
                }
            });

            $('.select-picker').selectpicker('refresh');
        }

        $('#country').change(updatePhoneCode);
        updatePhoneCode();

        $('#installation_address').on('keyup change', function () {
            $('#address').val($(this).val());
        });

        $('#site_city').on('keyup change', function () {
            $('#city').val($(this).val());
        });

        $('#site_state').on('keyup change', function () {
            $('#state').val($(this).val());
        });

        $('#site_pincode').on('keyup change', function () {
            $('#postal_code').val($(this).val());
        });

        $('#save-more-client-form').click(function () {
            $('#add_more').val(true);
            saveClient($('#save-client-data-form').serialize(), "{{ route('clients.store') }}?add_more=true", "#save-more-client-form");
        });

        $('#save-client-form').click(function() {
            $('#add_more').val(false);
            saveClient($('#save-client-data-form').serialize(), "{{ route('clients.store') }}", "#save-client-form");
        });

        function saveClient(data, url, buttonSelector) {
            $.easyAjax({
                url: url,
                container: '#save-client-data-form',
                type: "POST",
                disableButton: true,
                blockUI: true,
                buttonSelector: buttonSelector,
                data: data,
                success: function(response) {
                    if (response.status == 'success') {
                        if ($(MODAL_XL).hasClass('show')) {
                            $(MODAL_XL).modal('hide');
                            window.location.reload();
                        } else if (typeof response.redirectUrl !== 'undefined') {
                            window.location.href = response.redirectUrl;
                        } else if (response.add_more == true) {
                            var right_modal_content = $.trim($(RIGHT_MODAL_CONTENT).html());
                            if (right_modal_content.length) {
                                $(RIGHT_MODAL_CONTENT).html(response.html.html);
                                $('#add_more').val(false);
                            } else {
                                $('.content-wrapper').html(response.html.html);
                                init('.content-wrapper');
                                $('#add_more').val(false);
                            }
                        }

                        if (typeof showTable !== 'undefined' && typeof showTable === 'function') {
                            showTable();
                        }
                    }
                }
            });
        }

        init(RIGHT_MODAL);
    });
</script>

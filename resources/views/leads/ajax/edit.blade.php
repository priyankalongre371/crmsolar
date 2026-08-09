@php
$viewLeadAgentPermission = user()->permission('view_lead_agents');
$viewLeadSourcesPermission = user()->permission('view_lead_sources');
$addLeadAgentPermission = user()->permission('add_lead_agent');
$addLeadSourcesPermission = user()->permission('add_lead_sources');
$addProductPermission = user()->permission('add_product');
$changeDealStagesPermission = user()->permission('change_deal_stages');

@endphp

<link rel="stylesheet" href="{{ asset('vendor/css/dropzone.min.css') }}">

<div class="row">
    <div class="col-sm-12">
        <x-form id="save-lead-data-form" method="PUT">
            <div class="add-client bg-white rounded">
                <h4 class="mb-0 p-20 f-21 font-weight-normal  border-bottom-grey">
                    @lang('modules.deal.dealDetails')</h4>

                <div class="row p-20">
                    {{-- <div class="col-lg-4 ">
                        <x-forms.select fieldId="lead_contact" :fieldLabel="__('modules.leadContact.leadContacts')" fieldName="lead_contact" fieldRequired="true">
                            <option value="">--</option>
                            @foreach ($leadContacts as $leadContact)
                                <option @if($leadContact->id == $deal->lead_id) selected @endif value="{{ $leadContact->id }}">
                                    {{ $leadContact->client_name_salutation }}</option>
                            @endforeach
                        </x-forms.select>
                    </div> --}}


                    <div class="col-lg-4 col-md-6">
                        <x-forms.text :fieldLabel="__('app.name')" fieldName="name"
                            fieldId="name" fieldPlaceholder="" fieldRequired="true"
                            :fieldValue="$deal->name" />
                    </div>

                    <div class="col-lg-4">
                        <x-forms.select fieldId="editPipeline" :fieldLabel="__('modules.deal.pipeline')" fieldName="pipeline" fieldRequired="true">
                            @foreach ($leadPipelines as $pipeline)
                                <option @selected($pipeline->id == $deal->lead_pipeline_id) value="{{ $pipeline->id }}">
                                    {{ $pipeline->name }}</option>
                            @endforeach
                        </x-forms.select>
                    </div>
                    <div class="col-lg-4">
                        <x-forms.select fieldId="stages" :fieldLabel="__('modules.deal.stages')" fieldName="stage_id" fieldRequired="true" changeDealStage="{{$changeDealStagesPermission}}">
                            @foreach ($stages as $stage)
                                <option @selected($stage->id == $deal->pipeline_stage_id) value="{{ $stage->id }}"   >
                                    {{ $stage->name }}</option>
                            @endforeach
                        </x-forms.select>
                    </div>

                    <div class="col-lg-4 col-md-6 mt-4">
                        <x-forms.label fieldId="value" :fieldLabel="__('modules.deal.dealValue')">
                        </x-forms.label>
                        <x-forms.input-group>
                            <x-slot name="prepend">
                                <span
                                    class="input-group-text f-14">{{!is_null($deal->currency_id) ? $deal->currency->currency_code : company()->currency->currency_code}} ( {{ !is_null($deal->currency_id) ? $deal->currency->currency_symbol : company()->currency->currency_symbol }} )</span>
                            </x-slot>
                            <input type="number" name="value" id="value" class="form-control height-35 f-14" value="{{$deal->value}}"/>
                        </x-forms.input-group>
                    </div>
                    <div class="col-md-5 col-lg-4 dueDateBox mt-1">
                        <x-forms.datepicker fieldId="close_date" class="custom-date-picker" fieldRequired="true" :fieldLabel="__('modules.deal.closeDate')"
                                fieldName="close_date" :fieldPlaceholder="__('placeholders.date')"
                                :fieldValue="(($deal->close_date) ? $deal->close_date->format(company()->date_format) : '')"/>
                    </div>

                    <div class="col-lg-12 mt-3">
                        <h4 class="mb-0 f-16 font-weight-normal border-bottom-grey pb-2">
                            @lang('app.solarOpportunityDetails')
                        </h4>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.text :fieldLabel="__('app.solarCapacityKw')" fieldName="solar_capacity_kw"
                                      fieldId="solar_capacity_kw" :fieldPlaceholder="__('placeholders.requiredCapacityKw')"
                                      :fieldValue="$deal->solar_capacity_kw"/>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.text :fieldLabel="__('app.expectedMonthlyGeneration')" fieldName="expected_monthly_generation"
                                      fieldId="expected_monthly_generation" :fieldPlaceholder="__('placeholders.expectedMonthlyGeneration')"
                                      :fieldValue="$deal->expected_monthly_generation"/>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.select fieldId="deal_priority" :fieldLabel="__('app.dealPriority')" fieldName="deal_priority">
                            <option @selected($deal->deal_priority == 'low') value="low">@lang('app.low')</option>
                            <option @selected($deal->deal_priority == 'medium' || is_null($deal->deal_priority)) value="medium">@lang('app.medium')</option>
                            <option @selected($deal->deal_priority == 'high') value="high">@lang('app.high')</option>
                            <option @selected($deal->deal_priority == 'urgent') value="urgent">@lang('app.urgent')</option>
                        </x-forms.select>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.select fieldId="site_survey_required" :fieldLabel="__('app.siteSurveyRequired')"
                                        fieldName="site_survey_required">
                            <option @selected($deal->site_survey_required == 'yes' || is_null($deal->site_survey_required)) value="yes">@lang('app.yes')</option>
                            <option @selected($deal->site_survey_required == 'no') value="no">@lang('app.no')</option>
                        </x-forms.select>
                    </div>

                    <div class="col-md-12">
                        <x-forms.textarea :fieldLabel="__('app.solarNotes')" fieldName="solar_notes"
                                          fieldId="solar_notes" :fieldPlaceholder="__('placeholders.solarNotes')"
                                          :fieldValue="$deal->solar_notes"/>
                    </div>

                </div>

                <x-forms.custom-field :fields="$fields" :model="$deal"></x-forms.custom-field>

                <x-form-actions>
                    <x-forms.button-primary id="save-lead-form" class="mr-3" icon="check">@lang('app.save')
                    </x-forms.button-primary>
                    <x-forms.button-cancel :link="route('deals.index')" class="border-0">@lang('app.cancel')
                    </x-forms.button-cancel>
                </x-form-actions>

            </div>
        </x-form>

    </div>
</div>


<script>
    $(document).ready(function() {

        $('#close_date').each(function(ind, el) {
            datepicker(el, {
                position: 'bl',
                ...datepickerConfig
            });
        });

        $('#save-lead-form').click(function() {

            const tab = "{{ $tab }}";
            const url = tab != null ? "{{ route('deals.update', [$deal->id]) }}?tab=" + tab : "{{ route('deals.update', [$deal->id]) }}";

            $.easyAjax({
                url: url,
                container: '#save-lead-data-form',
                type: "POST",
                disableButton: true,
                blockUI: true,
                file: true,
                buttonSelector: "#save-lead-form",
                data: $('#save-lead-data-form').serialize(),
                success: function(response) {
                    window.location.href = response.redirectUrl;
                }
            });
        });

        $('#editPipeline').on("change", function (e) {
            let pipelineId = $(this).val();
            getStages(pipelineId)
        });

        getStages($('#editPipeline').val());
        var selectedStageId = {{ $deal->pipeline_stage_id }};
         // GET STAGES
        function getStages(pipelineId) {
            var url = "{{ route('deals.get-stage', ':id') }}";
            url = url.replace(':id', pipelineId);

            $.easyAjax({
                url: url,
                type: "GET",
                success: function (response) {
                    if (response.status == 'success') {
                        var options = [];
                        var rData = [];
                        rData = response.data;
                        $.each(rData, function (index, value) {
                            var selectData = '';
                            var selected = value.id == selectedStageId ? 'selected' : '';
                            selectData = `<option data-content="<i class='fa fa-circle' style='color: ${value.label_color}'></i> ${value.name} " value="${value.id}" ${selected}> ${value.name}</option>`;
                            options.push(selectData);
                        });

                        $('#stages').html(options);
                        $('#stages').selectpicker('refresh');
                    }
                }
            })
        }

        <x-forms.custom-field-filejs/>

        init(RIGHT_MODAL);
    });

</script>

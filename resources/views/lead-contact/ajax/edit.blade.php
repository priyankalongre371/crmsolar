@php
$viewLeadCategoryPermission = user()->permission('view_lead_category');
$viewLeadSourcesPermission = user()->permission('view_lead_sources');
$addLeadSourcesPermission = user()->permission('add_lead_sources');
$addLeadCategoryPermission = user()->permission('add_lead_category');
$addProductPermission = user()->permission('add_product');
$addLeadAgentPermission = user()->permission('add_lead_agent');
$viewLeadAgentPermission = user()->permission('view_lead_agents');
$addDealPermission = user()->permission('add_deals');
$selectedProductIds = $deal ? \App\Models\LeadProduct::where('deal_id', $deal->id)->pluck('product_id')->toArray() : [];
$dealIds = \App\Models\Deal::where('lead_id', $leadContact->id)->pluck('id');
$latestPendingFollowUp = \App\Models\DealFollowUp::where('status', 'pending')
    ->where(function ($query) use ($leadContact, $dealIds) {
        $query->where('lead_id', $leadContact->id)
            ->orWhereIn('deal_id', $dealIds);
    })
    ->orderBy('next_follow_up_date')
    ->first();
@endphp

<link rel="stylesheet" href="{{ asset('vendor/css/dropzone.min.css') }}">

<div class="row">
    <div class="col-sm-12">
        <x-form id="save-lead-data-form" method="PUT">
            <div class="add-client bg-white rounded">
                <h4 class="mb-0 p-20 f-21 font-weight-normal  border-bottom-grey">
                    @lang('modules.leadContact.leadDetails')</h4>

                <div class="row p-20">
                    <div class="col-lg-4 col-md-6">
                        <x-forms.select fieldId="salutation" :fieldLabel="__('modules.client.salutation')"
                            fieldName="salutation">
                            <option value="">--</option>
                            @foreach ($salutations as $salutation)
                                <option value="{{ $salutation->value }}" @selected($leadContact->salutation == $salutation)>{{ $salutation->label() }}</option>
                            @endforeach
                        </x-forms.select>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.text :fieldLabel="__('app.name')" fieldName="client_name"
                            fieldId="client_name" fieldPlaceholder="" fieldRequired="true"
                            :fieldValue="$leadContact->client_name" />
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.email fieldId="client_email" :fieldLabel="__('app.email')"
                            fieldName="client_email" :fieldPlaceholder="__('placeholders.email')"
                            :fieldValue="$leadContact->client_email" :fieldHelp="__('modules.lead.leadEmailInfo')"
                            :fieldRequired="true">
                        </x-forms.email>
                        <small id="client_email_duplicate" class="text-red f-12 d-none"></small>
                    </div>

                    @if ($viewLeadSourcesPermission != 'none')
                        <div class="col-lg-4 col-md-6">
                            <x-forms.label class="my-3" fieldId="source_id" :fieldLabel="__('modules.lead.leadSource')">
                            </x-forms.label>
                            <x-forms.input-group>
                                <select class="form-control select-picker" name="source_id" id="source_id"
                                    data-live-search="true">
                                    <option value="">--</option>
                                    @foreach ($sources as $source)
                                        <option @if ($leadContact->source_id == $source->id) selected @endif value="{{ $source->id }}">
                                            {{ $source->type }}</option>
                                    @endforeach
                                </select>

                                @if ($addLeadSourcesPermission == 'all' || $addLeadSourcesPermission == 'added')
                                    <x-slot name="append">
                                        <button type="button"
                                            class="btn btn-outline-secondary border-grey add-lead-source"
                                            data-toggle="tooltip" data-original-title="{{ __('app.add').' '.__('modules.lead.leadSource') }}">@lang('app.add')</button>
                                    </x-slot>
                                @endif
                            </x-forms.input-group>
                        </div>
                    @endif

                    <div class="col-lg-4 col-md-6">
                        <x-forms.select fieldId="status_id" :fieldLabel="__('app.status')" fieldName="status_id">
                            <option value="">--</option>
                            @foreach ($statuses as $status)
                                <option @selected($leadContact->status_id == $status->id) value="{{ $status->id }}">
                                    {{ $status->type }}
                                </option>
                            @endforeach
                        </x-forms.select>
                    </div>

                    @if ($canManageLeadAssignment)
                        <div class="col-lg-4 col-md-6">
                            <x-forms.select fieldId="lead_owner" :fieldLabel="__('app.owner')" fieldName="lead_owner">
                                <option value="">--</option>
                                @foreach ($employees as $item)
                                    @php
                                        $roleText = \App\Models\Role::join('role_user', 'role_user.role_id', '=', 'roles.id')
                                            ->where('role_user.user_id', $item->id)
                                            ->pluck('roles.display_name', 'roles.name')
                                            ->map(fn ($displayName, $name) => $displayName ?: $name)
                                            ->implode(', ');
                                    @endphp
                                    <x-user-option :user="$item" :selected="($leadContact->lead_owner == $item->id)" :additionalText="$roleText" />
                                @endforeach
                            </x-forms.select>
                        </div>

                        <div class="col-lg-4 col-md-6">
                            <x-forms.select fieldId="sales_executive_id" fieldLabel="Sales Executive" fieldName="sales_executive_id">
                                <option value="">--</option>
                                @foreach ($salesExecutives as $item)
                                    @php
                                        $roleText = \App\Models\Role::join('role_user', 'role_user.role_id', '=', 'roles.id')
                                            ->where('role_user.user_id', $item->id)
                                            ->pluck('roles.display_name', 'roles.name')
                                            ->map(fn ($displayName, $name) => $displayName ?: $name)
                                            ->implode(', ');
                                    @endphp
                                    <x-user-option :user="$item" :selected="($leadContact->sales_executive_id == $item->id)" :additionalText="$roleText" />
                                @endforeach
                            </x-forms.select>
                        </div>
                    @else
                        <div class="col-lg-4 col-md-6">
                            <x-forms.label class="my-3" fieldId="lead_owner_readonly" :fieldLabel="__('app.owner')" />
                            <p class="mb-0 f-14 text-dark-grey">{{ $leadContact->leadOwner?->name_salutation ?: '--' }}</p>
                            <small class="text-lightest f-12">Only Admin/Sales Manager can change lead owner.</small>
                        </div>

                        <div class="col-lg-4 col-md-6">
                            <x-forms.label class="my-3" fieldId="sales_executive_readonly" fieldLabel="Sales Executive" />
                            <p class="mb-0 f-14 text-dark-grey">{{ $leadContact->salesExecutive?->name_salutation ?: '--' }}</p>
                            <small class="text-lightest f-12">Only Admin/Sales Manager can assign sales executive.</small>
                        </div>
                    @endif

                    <div class="col-lg-4 col-md-6">
                        <x-forms.label class="my-3" fieldId="mobile" :fieldLabel="__('modules.lead.mobile')" />
                        <x-forms.input-group style="margin-top:-4px">
                            <x-forms.select fieldId="country_phonecode" fieldName="country_phonecode" search="true">
                                @foreach ($countries as $item)
                                    <option data-country-iso="{{ $item->iso }}" data-content="{{ $item->flagSpanCountryCode() }}"
                                        @selected((!empty($leadContact->country) && $item->nicename == $leadContact->country) || (empty($leadContact->country) && $item->phonecode == defaultPhoneCode()))
                                        value="{{ $item->phonecode }}">{{ $item->phonecode }}</option>
                                @endforeach
                            </x-forms.select>
                            <input type="tel" class="form-control height-35 f-14" placeholder="@lang('placeholders.mobile')"
                                name="mobile" id="mobile" value="{{ $leadContact->mobile }}">
                        </x-forms.input-group>
                        <small id="mobile_duplicate" class="text-red f-12 d-none"></small>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.select fieldId="country" :fieldLabel="__('app.country')" fieldName="country"
                            search="true">
                            <option value="">--</option>
                            @foreach ($countries as $item)
                                <option @selected((!empty($leadContact->country) && $leadContact->country == $item->nicename) || (empty($leadContact->country) && $item->id == (user()->country_id ?: defaultCountryId())))
                                    data-tokens="{{ $item->iso3 }}"
                                    data-phonecode="{{ $item->phonecode }}" data-iso="{{ $item->iso }}"
                                    data-content="<span class='flag-icon flag-icon-{{ strtolower($item->iso) }} flag-icon-squared'></span> {{ $item->nicename }}"
                                    value="{{ $item->nicename }}">{{ $item->nicename }}</option>
                            @endforeach
                        </x-forms.select>
                    </div>

                    <div class="col-lg-12">
                        <x-forms.textarea class="mr-0 mr-lg-2 mr-md-2" :fieldLabel="__('app.address')"
                            fieldName="address" fieldId="address" :fieldPlaceholder="__('placeholders.address')"
                            :fieldValue="$leadContact->address">
                        </x-forms.textarea>
                    </div>

                </div>

                <h4 class="mb-0 p-20 f-21 font-weight-normal border-top-grey">
                    Follow-up & Next Action</h4>

                <div class="row p-20">
                    <div class="col-lg-4 col-md-6">
                        <x-forms.datepicker fieldId="next_follow_up_date"
                            :fieldLabel="__('modules.lead.nextFollowUp')" fieldName="next_follow_up_date"
                            :fieldPlaceholder="__('placeholders.date')"
                            :fieldValue="$latestPendingFollowUp?->next_follow_up_date?->translatedFormat(company()->date_format)" />
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <div class="bootstrap-timepicker timepicker">
                            <x-forms.text fieldLabel="Follow-up Time" fieldName="start_time"
                                fieldId="start_time" :fieldPlaceholder="__('placeholders.hours')"
                                :fieldValue="$latestPendingFollowUp?->next_follow_up_date?->format(company()->time_format)" />
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-12">
                        <x-forms.text fieldLabel="Next Action / Call Remark" fieldName="follow_up_remark"
                            fieldId="follow_up_remark" fieldPlaceholder="Call, site visit, quotation discussion..."
                            :fieldValue="$latestPendingFollowUp?->remark" />
                    </div>
                </div>

                <h4 class="mb-0 p-20 f-21 font-weight-normal border-top-grey">
                    @lang('app.solarEnquiryDetails')</h4>

                <div class="row p-20">
                    <div class="col-lg-3 col-md-6">
                        <x-forms.text :fieldLabel="__('app.monthlyBillAmount')" fieldName="monthly_bill_amount"
                            fieldId="monthly_bill_amount" :fieldPlaceholder="__('placeholders.monthlyBillAmount')"
                            :fieldValue="$leadContact->monthly_bill_amount" />
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <x-forms.text :fieldLabel="__('app.sanctionedLoadKw')" fieldName="sanctioned_load_kw"
                            fieldId="sanctioned_load_kw" :fieldPlaceholder="__('placeholders.sanctionedLoadKw')"
                            :fieldValue="$leadContact->sanctioned_load_kw" />
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <x-forms.text :fieldLabel="__('app.requiredCapacityKw')" fieldName="required_capacity_kw"
                            fieldId="required_capacity_kw" :fieldPlaceholder="__('placeholders.requiredCapacityKw')"
                            :fieldValue="$leadContact->required_capacity_kw" />
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <x-forms.select fieldId="property_type" fieldName="property_type" :fieldLabel="__('app.propertyType')">
                            <option value="">--</option>
                            <option @selected($leadContact->property_type == 'residential') value="residential">@lang('app.propertyTypes.residential')</option>
                            <option @selected($leadContact->property_type == 'commercial') value="commercial">@lang('app.propertyTypes.commercial')</option>
                            <option @selected($leadContact->property_type == 'industrial') value="industrial">@lang('app.propertyTypes.industrial')</option>
                            <option @selected($leadContact->property_type == 'institutional') value="institutional">@lang('app.propertyTypes.institutional')</option>
                            <option @selected($leadContact->property_type == 'other') value="other">@lang('app.propertyTypes.other')</option>
                        </x-forms.select>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <x-forms.select fieldId="roof_type" fieldName="roof_type" :fieldLabel="__('app.roofType')">
                            <option value="">--</option>
                            <option @selected($leadContact->roof_type == 'rcc') value="rcc">@lang('app.roofTypes.rcc')</option>
                            <option @selected($leadContact->roof_type == 'tin_shed') value="tin_shed">@lang('app.roofTypes.tin_shed')</option>
                            <option @selected($leadContact->roof_type == 'asbestos') value="asbestos">@lang('app.roofTypes.asbestos')</option>
                            <option @selected($leadContact->roof_type == 'tile_concrete') value="tile_concrete">@lang('app.roofTypes.tile_concrete')</option>
                            <option @selected($leadContact->roof_type == 'ground_mounted') value="ground_mounted">@lang('app.roofTypes.ground_mounted')</option>
                            <option @selected($leadContact->roof_type == 'other') value="other">@lang('app.roofTypes.other')</option>
                        </x-forms.select>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.text :fieldLabel="__('app.electricityAccountNo')" fieldName="electricity_account_no"
                            fieldId="electricity_account_no" :fieldPlaceholder="__('placeholders.electricityAccountNo')"
                            :fieldValue="$leadContact->electricity_account_no" />
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.text :fieldLabel="__('app.discom')" fieldName="discom"
                            fieldId="discom" :fieldPlaceholder="__('placeholders.discom')"
                            :fieldValue="$leadContact->discom" />
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.select fieldId="site_survey_status" fieldName="site_survey_status" :fieldLabel="__('app.siteSurveyStatus')">
                            <option value="">--</option>
                            <option @selected($leadContact->site_survey_status == 'pending') value="pending">@lang('app.siteSurveyStatuses.pending')</option>
                            <option @selected($leadContact->site_survey_status == 'scheduled') value="scheduled">@lang('app.siteSurveyStatuses.scheduled')</option>
                            <option @selected($leadContact->site_survey_status == 'completed') value="completed">@lang('app.siteSurveyStatuses.completed')</option>
                            <option @selected($leadContact->site_survey_status == 'not_required') value="not_required">@lang('app.siteSurveyStatuses.not_required')</option>
                        </x-forms.select>
                    </div>

                    <div class="col-lg-12">
                        <x-forms.textarea :fieldLabel="__('app.solarNotes')" fieldName="solar_requirement_notes"
                            fieldId="solar_requirement_notes" :fieldPlaceholder="__('placeholders.solarRequirementNotes')" rows="3"
                            :fieldValue="$leadContact->solar_requirement_notes">
                        </x-forms.textarea>
                    </div>
                </div>

                <div class="row p-20">
                    @if (in_array($addDealPermission, ['all', 'added']))
                        <div class="col-lg-2 col-md-6">
                            <div class="form-group">
                                <div class="mt-2 d-flex">
                                    <x-forms.checkbox fieldId="create_deal"
                                                    :fieldLabel="__('app.create') .' '. __('modules.deal.title')"
                                                    fieldName="create_deal" :checked="(bool) $deal"/>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="col-lg-4 col-md-6">
                        <div class="form-group">
                            <div class="mt-2 d-flex">
                                <x-forms.checkbox fieldId="create_client"
                                                fieldLabel="Auto convert to customer when deal stage is set to Win"
                                                fieldName="create_client" :checked="isset($deal) && $deal->create_client == 1"/>
                            </div>
                        </div>
                    </div>
                </div>

                @if (in_array($addDealPermission, ['all', 'added']))
                    <div class="row p-20 {{ $deal ? '' : 'd-none' }}" id="add_deal">
                        <div class="col-lg-4 col-md-6">
                            <x-forms.text :fieldLabel="__('modules.deal.dealName')" fieldName="name"
                                          fieldId="name" :fieldPlaceholder="__('placeholders.name')" fieldRequired="true"
                                          :fieldValue="$deal->name ?? $leadContact->client_name"
                                          :popover="__('modules.deal.dealnameInfo')"/>
                        </div>
                        <div class="col-lg-4">
                            <x-forms.select fieldId="pipelineData" :fieldLabel="__('modules.deal.pipeline')"
                                            fieldName="pipeline" fieldRequired="true"
                                            :popover="__('modules.lead.pipelineInfo')">
                                @foreach ($leadPipelines as $pipeline)
                                    <option @selected(($deal->lead_pipeline_id ?? null) == $pipeline->id) value="{{ $pipeline->id }}">{{ $pipeline->name }}</option>
                                @endforeach
                            </x-forms.select>
                        </div>
                        <div class="col-lg-4">
                            <x-forms.select fieldId="stages" :fieldLabel="__('modules.deal.stages')" fieldName="stage_id"
                                            fieldRequired="true">

                            </x-forms.select>
                        </div>
                        <div class="col-lg-4 col-md-6">
                            <x-forms.label class="my-3" fieldId="value" :fieldLabel="__('modules.deal.dealValue')"
                                           fieldRequired="true">
                            </x-forms.label>
                            <x-forms.input-group>
                                <x-slot name="prepend">
                                    <span
                                        class="input-group-text f-14">{{company()->currency->currency_code }} ({{ company()->currency->currency_symbol }})</span>
                                </x-slot>
                                <input type="number" name="value" id="value" class="form-control height-35 f-14" value="{{ $deal->value ?? 0 }}"/>
                            </x-forms.input-group>
                        </div>
                        <div class="col-md-5 col-lg-4 dueDateBox mt-1">
                            <x-forms.datepicker fieldId="close_date" fieldRequired="true"
                                                :fieldLabel="__('modules.deal.closeDate')"
                                                fieldName="close_date" :fieldPlaceholder="__('placeholders.date')"
                                                :fieldValue="$deal?->close_date ? $deal->close_date->translatedFormat(company()->date_format) : now(company()->timezone)->addDays(30)->translatedFormat(company()->date_format)"/>
                        </div>
                        @if ($viewLeadCategoryPermission != 'none')
                            <div class="col-lg-4 col-md-6">
                                <x-forms.label class="my-3" fieldId="category_id" :fieldLabel="__('modules.deal.dealCategory')">
                                </x-forms.label>
                                <x-forms.input-group>
                                    <select class="form-control select-picker" name="category_id" id="category_id"
                                        data-live-search="true">
                                        @foreach ($categories as $category)
                                            <option @selected(($deal->category_id ?? $leadContact->category_id) == $category->id) value="{{ $category->id }}">{{ $category->category_name }}
                                            </option>
                                        @endforeach
                                    </select>

                                    @if ($addLeadCategoryPermission == 'all' || $addLeadCategoryPermission == 'added')
                                        <x-slot name="append">
                                            <button type="button"
                                                class="btn btn-outline-secondary border-grey add-lead-category"
                                                data-toggle="tooltip" data-original-title="{{ __('app.add').' '.__('modules.lead.leadCategory') }}">
                                                @lang('app.add')</button>
                                        </x-slot>
                                    @endif
                                </x-forms.input-group>
                            </div>
                        @endif
                        @if ($viewLeadAgentPermission != 'none')
                            <div class="col-lg-4 col-md-6">
                                <x-forms.label class="mt-3" fieldId="deal_agent_id" :fieldLabel="__('modules.deal.dealAgent')">
                                </x-forms.label>
                                <x-forms.input-group>
                                    <select class="form-control select-picker" name="agent_id" id="deal_agent_id"
                                            data-live-search="true">
                                        <option value="">--</option>
                                    </select>

                                    @if ($addLeadAgentPermission == 'all' || $addLeadAgentPermission == 'added')
                                        <x-slot name="append">
                                            <button type="button"
                                                    class="btn btn-outline-secondary border-grey add-lead-agent"
                                                    data-toggle="tooltip"
                                                    data-original-title="{{ __('app.add').'  '.__('app.new').' '.__('modules.tickets.agents') }}">@lang('app.add')</button>
                                        </x-slot>
                                    @endif
                                </x-forms.input-group>
                            </div>
                        @elseif(in_array(user()->id, $leadAgentArray) && !empty($myAgentId))
                            <input type="hidden" value="{{ $myAgentId }}" name="agent_id">
                        @endif

                        @if(in_array('products', user_modules()) || in_array('purchase', user_modules()))
                            <div class="col-lg-4 mt-3">
                                <div class="form-group">
                                    <x-forms.label fieldId="selectProduct" :fieldLabel="__('app.menu.products')">
                                    </x-forms.label>
                                    <x-forms.input-group>
                                        <select class="form-control select-picker" data-live-search="true" data-size="8"
                                                name="product_id[]" multiple id="add-products"
                                                title="{{ __('app.menu.selectProduct') }}">
                                            @foreach ($products as $item)
                                                <option @selected(in_array($item->id, $selectedProductIds)) data-content="{{ $item->name }}" value="{{ $item->id }}">
                                                    {{ $item->name }}</option>
                                            @endforeach
                                        </select>
                                    </x-forms.input-group>
                                </div>
                            </div>
                        @endif

                        <div class="col-lg-4 col-md-6">
                            <x-forms.select fieldId="deal_watcher" :fieldLabel="__('app.dealWatcher')"
                                            fieldName="deal_watcher">
                                <option value="">--</option>
                                @foreach ($employees as $item)
                                    <x-user-option :user="$item" :selected="(($deal->deal_watcher ?? user()->id) == $item->id)"/>
                                @endforeach
                            </x-forms.select>
                        </div>
                    </div>
                @endif

                <h4 class="mb-0 p-20 f-21 font-weight-normal  border-top-grey">
                    <a href="javascript:;" class="text-dark toggle-other-details"><i class="fa fa-chevron-down"></i>
                        @lang('modules.client.companyDetails')</a>
                </h4>


                <div class="row p-20 d-none" id="other-details">

                    <div class="col-lg-3 col-md-6">
                        <x-forms.text :fieldLabel="__('modules.lead.companyName')" fieldName="company_name"
                            fieldId="company_name" :fieldPlaceholder="__('placeholders.company')"
                            :fieldValue="$leadContact->company_name" />
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <x-forms.text :fieldLabel="__('modules.lead.website')" fieldName="website" fieldId="website"
                            :fieldPlaceholder="__('placeholders.website')" :fieldValue="$leadContact->website" />
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <x-forms.text :fieldLabel="__('modules.client.officePhoneNumber')" fieldName="office"
                             fieldId="office" fieldPlaceholder="" :fieldValue="$leadContact->office" />
                        <small id="office_duplicate" class="text-red f-12 d-none"></small>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <x-forms.text :fieldLabel="__('modules.stripeCustomerAddress.state')" fieldName="state"
                            fieldId="state" :fieldPlaceholder="__('placeholders.state')" :fieldValue="$leadContact->state" />
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <x-forms.text :fieldLabel="__('modules.stripeCustomerAddress.city')" fieldName="city" :fieldValue="$leadContact->city"
                            fieldId="city" :fieldPlaceholder="__('placeholders.city')" />
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <x-forms.text :fieldLabel="__('modules.stripeCustomerAddress.postalCode')"
                            fieldName="postal_code" fieldId="postal_code" :fieldPlaceholder="__('placeholders.postalCode')"
                            :fieldValue="$leadContact->postal_code" />
                    </div>

                </div>
                    <x-forms.custom-field :fields="$fields" :model="$leadContact"></x-forms.custom-field>
                <x-form-actions>
                    <x-forms.button-primary id="save-lead-form" class="mr-3" icon="check">@lang('app.save')
                    </x-forms.button-primary>
                    <x-forms.button-cancel :link="route('lead-contact.index')" class="border-0">@lang('app.cancel')
                    </x-forms.button-cancel>
                </x-form-actions>

            </div>
        </x-form>

    </div>
</div>


<script>
    $(document).ready(function() {

        $('.custom-date-picker').each(function(ind, el) {
            datepicker(el, {
                position: 'bl',
                ...datepickerConfig
            });
        });

        datepicker('#next_follow_up_date', {
            position: 'bl',
            ...datepickerConfig
        });

        $('#start_time').timepicker({
            @if (company()->time_format == 'H:i')
                showMeridian: false,
            @endif
        });

        $('#client_email').on('blur', function() {
            checkDuplicateField('client_email', $(this).val(), '{{ $leadContact->id }}');
        });

        $('#mobile').on('blur', function() {
            checkDuplicateField('mobile', $(this).val(), '{{ $leadContact->id }}');
        });

        $('#office').on('blur', function() {
            checkDuplicateField('office', $(this).val(), '{{ $leadContact->id }}');
        });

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

        function checkDuplicateField(type, value, leadId) {
            if (value === '') {
                $('#' + type + '_duplicate').addClass('d-none').text('');
                return;
            }

            $.easyAjax({
                url: "{{ route('lead-contact.check-duplicate') }}",
                type: "POST",
                data: {
                    type: type,
                    value: value,
                    lead_id: leadId,
                    _token: "{{ csrf_token() }}"
                },
                success: function(response) {
                    if (response.status === 'error') {
                        $('#' + type + '_duplicate').removeClass('d-none').text(response.message);
                    } else {
                        $('#' + type + '_duplicate').addClass('d-none').text('');
                    }
                }
            });
        }

        $('#save-lead-form').click(function() {
            const url = "{{ route('lead-contact.update', [$leadContact->id]) }}";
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

        $('body').on('click', '.add-lead-source', function() {
            const url = '{{ route('lead-source-settings.create') }}';
            $(MODAL_LG + ' ' + MODAL_HEADING).html('...');
            $.ajaxModal(MODAL_LG, url);
        });

        $('body').on('click', '.add-lead-category', function() {
            var url = '{{ route('leadCategory.create') }}';
            $(MODAL_LG + ' ' + MODAL_HEADING).html('...');
            $.ajaxModal(MODAL_LG, url);
        });

        $('#create_deal').change(function () {
            $('#add_deal').toggleClass('d-none');
        });

        function getAgents(categoryId){
            var url = "{{ route('deals.get_agents', ':id')}}";
            url = url.replace(':id', categoryId);
            $.easyAjax({
                url: url,
                type: "GET",
                success: function(response)
                {
                    var options = [];
                    var rData = [];
                    if($.isArray(response.data))
                    {
                        rData = response.data;
                        $.each(rData, function(index, value) {
                            options.push(value);
                        });

                        $('#deal_agent_id').html('<option value="">--</option>' + options);

                    }
                    else
                    {
                        $('#deal_agent_id').html(response.data);
                    }

                    $('#deal_agent_id').selectpicker('refresh');
                }
            });
        }

        var selectedStageId = "{{ $deal->pipeline_stage_id ?? '' }}";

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
                            var selected = selectedStageId == value.id ? 'selected' : '';
                            var selectData = `<option ${selected} data-content="<i class='fa fa-circle' style='color: ${value.label_color}'></i> ${value.name} " value="${value.id}"> ${value.name}</option>`;
                            options.push(selectData);
                        });
                        $('#stages').html(options);
                        $('#stages').selectpicker('refresh');
                    }
                }
            });
        }

        if ($('#close_date').length) {
            datepicker('#close_date', {
                position: 'bl',
                ...datepickerConfig
            });
        }

        if ($('#pipelineData').length) {
            getStages($('#pipelineData').val());

            $('#pipelineData').on("change", function () {
                selectedStageId = '';
                getStages($(this).val());
            });
        }

        if ($('#category_id').length && $('#category_id').val() != '') {
            getAgents($('#category_id').val());
        }

        $('#category_id').change(function(){
            if($(this).val() != '')
            {
                getAgents($(this).val());
            }
        });

        $('body').on('click', '.add-lead-agent', function () {
            var categoryId = $('#category_id').val();
            var url = "{{ route('lead-agent-settings.create').'?categoryId='}}"+categoryId;
            $(MODAL_LG + ' ' + MODAL_HEADING).html('...');
            $.ajaxModal(MODAL_LG, url);
        });

        $('#create_task_category').click(function() {
            const url = "{{ route('taskCategory.create') }}";
            $(MODAL_LG + ' ' + MODAL_HEADING).html('...');
            $.ajaxModal(MODAL_LG, url);
        });

        $('#department-setting').click(function() {
            const url = "{{ route('departments.create') }}";
            $(MODAL_LG + ' ' + MODAL_HEADING).html('...');
            $.ajaxModal(MODAL_LG, url);
        });

        $('#client_view_task').change(function() {
            $('#clientNotification').toggleClass('d-none');
        });

        $('#set_time_estimate').change(function() {
            $('#set-time-estimate-fields').toggleClass('d-none');
        });

        $('.toggle-other-details').click(function() {
            $(this).find('svg').toggleClass('fa-chevron-down fa-chevron-up');
            $('#other-details').toggleClass('d-none');
        });

        $('#createTaskLabel').click(function() {
            const url = "{{ route('task-label.create') }}";
            $(MODAL_XL + ' ' + MODAL_HEADING).html('...');
            $.ajaxModal(MODAL_XL, url);
        });

        $('#add-project').click(function() {
            $(MODAL_XL).modal('show');
            const url = "{{ route('projects.create') }}";
            $.easyAjax({
                url: url,
                blockUI: true,
                container: MODAL_XL,
                success: function(response) {
                    if (response.status == "success") {
                        $(MODAL_XL + ' .modal-body').html(response.html);
                        $(MODAL_XL + ' .modal-title').html(response.title);
                        init(MODAL_XL);
                    }
                }
            });
        });

        $('#add-employee').click(function() {
            $(MODAL_XL).modal('show');

            const url = "{{ route('employees.create') }}";

            $.easyAjax({
                url: url,
                blockUI: true,
                container: MODAL_XL,
                success: function(response) {
                    if (response.status == "success") {
                        $(MODAL_XL + ' .modal-body').html(response.html);
                        $(MODAL_XL + ' .modal-title').html(response.title);
                        init(MODAL_XL);
                    }
                }
            });
        });

        <x-forms.custom-field-filejs/>

        init(RIGHT_MODAL);
    });

    function checkboxChange(parentClass, id){
        let checkedData = '';
        $('.'+parentClass).find("input[type= 'checkbox']:checked").each(function () {
            checkedData = (checkedData !== '') ? checkedData+', '+$(this).val() : $(this).val();
        });
        $('#'+id).val(checkedData);
    }
</script>

@php
    $addDealPermission = user()->permission('add_deals');
    // $addProposalPermission = user()->permission('add_lead_proposals');
    $addEstimatePermission = user()->permission('add_estimates');
    $latestDeal = \App\Models\Deal::where('lead_id', $leadContact->id)->latest()->first();
    $dealIds = \App\Models\Deal::where('lead_id', $leadContact->id)->pluck('id');
    $latestPendingFollowUp = \App\Models\DealFollowUp::where('status', 'pending')
        ->where(function ($query) use ($leadContact, $dealIds) {
            $query->where('lead_id', $leadContact->id)
                ->orWhereIn('deal_id', $dealIds);
        })
        ->orderBy('next_follow_up_date')
        ->first();
    $latestDealStageSlug = $latestDeal?->leadStage?->slug;
    $leadPhoneCode = $leadContact->country
        ? \App\Models\Country::where('nicename', $leadContact->country)->value('phonecode')
        : null;
    $leadMobile = $leadContact->mobile
        ? ($leadPhoneCode ? '+' . $leadPhoneCode . ' ' : '') . $leadContact->mobile
        : '--';
    $nextAction = match (true) {
        !$latestDeal => 'Create deal/opportunity after first qualification.',
        $latestDealStageSlug === 'lost' => 'Lead is lost. Review lost reason or reopen only if customer responds.',
        $latestDealStageSlug === 'win' => 'Deal won. Continue payment/loan and installation process.',
        !$latestPendingFollowUp => 'Add next follow-up date so the lead does not go idle.',
        default => 'Next follow-up is scheduled. Complete call/site visit and update status after response.',
    };
@endphp

<!-- ROW START -->
<div class="row">
    <!--  USER CARDS START -->
    <div class="col-xl-12 col-lg-12 col-md-12 mb-4 mb-xl-0 mb-lg-4 mb-md-0">

        <x-cards.data :title="__('modules.client.profileInfo')">

            <x-slot name="action">
                <div class="dropdown">
                    <button class="btn f-14 px-0 py-0 text-dark-grey dropdown-toggle" type="button"
                        data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="fa fa-ellipsis-h"></i>
                    </button>

                    <div class="dropdown-menu dropdown-menu-right border-grey rounded b-shadow-4 p-0"
                        aria-labelledby="dropdownMenuLink" tabindex="0">

                        @if (
                            $editLeadPermission == 'all'
                            || $editLeadPermission == 'both' && (user()->id == $leadContact->added_by || user()->id == $leadContact->lead_owner || user()->id == $leadContact->sales_executive_id)
                            || ($editLeadPermission == 'owned' && (user()->id == $leadContact->lead_owner || user()->id == $leadContact->sales_executive_id))
                            || ($editLeadPermission == 'added' && user()->id == $leadContact->added_by))
                        <a class="dropdown-item openRightModal"
                            href="{{ route('lead-contact.edit', $leadContact->id) }}">@lang('app.edit')</a>
                        @endif

                        @if (
                            $deleteLeadPermission == 'all'
                            || ($deleteLeadPermission == 'added' && user()->id == $leadContact->added_by)
                            || ($deleteLeadPermission == 'owned' && (user()->id == $leadContact->lead_owner || user()->id == $leadContact->sales_executive_id))
                            || ($deleteLeadPermission == 'both' && (user()->id == $leadContact->added_by
                                    || user()->id == $leadContact->lead_owner || user()->id == $leadContact->sales_executive_id)))
                            <a class="dropdown-item delete-table-row" href="javascript:;" data-id="{{ $leadContact->id }}">
                                    @lang('app.delete')
                                </a>
                        @endif

                        @if ($leadContact->client_id == null || $leadContact->client_id == '')
                            <a class="dropdown-item" href="{{route('clients.create') . '?lead=' . $leadContact->id }}">
                                @lang('modules.lead.changeToClient')
                            </a>
                        @endif

                        @if ($addDealPermission == 'all' || $addDealPermission == 'added')
                            <a class="dropdown-item openRightModal" href="{{ route('deals.create').'?contact_id='.$leadContact->id }}" data-redirect-url="{{ route('lead-contact.show', $leadContact->id).'?tab=deal' }}">
                                @lang('modules.deal.addDeal')
                            </a>
                        @endif

                        @if ($latestDeal && $leadContact->client_id && ($addEstimatePermission == 'all' || $addEstimatePermission == 'added'))
                            <a class="dropdown-item" href="{{ route('estimates.create').'?deal_id='.$latestDeal->id }}">
                                @lang('app.createQuotation')
                            </a>
                        @endif

                        {{-- Proposal action disabled for Solar CRM flow.
                        @if ($latestDeal && ($addProposalPermission == 'all' || $addProposalPermission == 'added'))
                            <a class="dropdown-item" href="{{ route('proposals.create').'?deal_id='.$latestDeal->id }}">
                                @lang('modules.proposal.createProposal')
                            </a>
                        @endif
                        --}}
                    </div>
                </div>
            </x-slot>

            <div class="mb-3 d-flex flex-wrap">
                @if ($addDealPermission == 'all' || $addDealPermission == 'added')
                    <x-forms.link-primary :link="route('deals.create').'?contact_id='.$leadContact->id" class="mr-2 mb-2 openRightModal" icon="plus" data-redirect-url="{{ route('lead-contact.show', $leadContact->id).'?tab=deal' }}">
                        @lang('modules.deal.addDeal')
                    </x-forms.link-primary>
                @endif

                @if ($latestDeal && $leadContact->client_id && ($addEstimatePermission == 'all' || $addEstimatePermission == 'added'))
                    <x-forms.link-secondary :link="route('estimates.create').'?deal_id='.$latestDeal->id" class="mr-2 mb-2" icon="file-invoice">
                        @lang('app.createQuotation')
                    </x-forms.link-secondary>
                @elseif ($leadContact->client_id == null || $leadContact->client_id == '')
                    <x-forms.link-secondary :link="route('clients.create') . '?lead=' . $leadContact->id" class="mr-2 mb-2" icon="user-plus">
                        @lang('modules.lead.changeToClient')
                    </x-forms.link-secondary>
                @endif

                {{-- Proposal action disabled for Solar CRM flow.
                @if ($latestDeal && ($addProposalPermission == 'all' || $addProposalPermission == 'added'))
                    <x-forms.link-secondary :link="route('proposals.create').'?deal_id='.$latestDeal->id" class="mr-2 mb-2" icon="file">
                        @lang('modules.proposal.createProposal')
                    </x-forms.link-secondary>
                @endif
                --}}
            </div>

            <div class="mb-3 p-3 rounded border">
                <p class="mb-1 text-lightest f-12 text-uppercase">Next Action</p>
                <p class="mb-2 f-14 text-dark-grey">{{ $nextAction }}</p>

                <div class="row">
                    <div class="col-md-6">
                        <x-cards.data-row :label="__('modules.lead.nextFollowUp')" :value="$latestPendingFollowUp?->next_follow_up_date ? $latestPendingFollowUp->next_follow_up_date->translatedFormat(company()->date_format . ' ' . company()->time_format) : '--'" />
                    </div>
                    <div class="col-md-6">
                        <x-cards.data-row label="Follow-up Remark" :value="$latestPendingFollowUp?->remark ?: '--'" />
                    </div>
                </div>
            </div>

            <x-cards.data-row :label="__('app.name')" :value="$leadContact->client_name_salutation ?? '--'" />

            <x-cards.data-row :label="__('app.email')" :value="$leadContact->client_email ?? '--'" />

            @if(!is_null($leadContact->added_by))
                <div class="col-12 px-0 pb-3 d-block d-lg-flex d-md-flex">
                    <p class="mb-0 text-lightest f-14 w-30 d-inline-block ">
                        @lang('app.addedBy')</p>
                    <p class="mb-0 text-dark-grey f-14 ">
                        <x-employee :user="$leadContact->addedBy" />
                    </p>
                </div>
            @endif

            @if(!is_null($leadContact->lead_owner))
                <div class="col-12 px-0 pb-3 d-block d-lg-flex d-md-flex">
                    <p class="mb-0 text-lightest f-14 w-30 d-inline-block ">
                        @lang('app.owner')</p>
                    <p class="mb-0 text-dark-grey f-14 ">
                        <x-employee :user="$leadContact->leadOwner" />
                    </p>
                </div>
            @else
            <x-cards.data-row :label="__('app.owner')" :value="'--'" />
            @endif

            @if(!is_null($leadContact->sales_executive_id))
                <div class="col-12 px-0 pb-3 d-block d-lg-flex d-md-flex">
                    <p class="mb-0 text-lightest f-14 w-30 d-inline-block ">
                        Sales Executive</p>
                    <p class="mb-0 text-dark-grey f-14 ">
                        <x-employee :user="$leadContact->salesExecutive" />
                    </p>
                </div>
            @else
            <x-cards.data-row label="Sales Executive" :value="'--'" />
            @endif

            <x-cards.data-row :label="__('modules.lead.source')" :value="$leadContact->leadSource ? $leadContact->leadSource->type : '--'" />

            @if($leadContact->leadStatus)
                <div class="col-12 px-0 pb-3 d-block d-lg-flex d-md-flex">
                    <p class="mb-0 text-lightest f-14 w-30 d-inline-block ">@lang('app.status')</p>
                    <p class="mb-0 text-dark-grey f-14 ">
                        <x-status :value="$leadContact->leadStatus->type" :style="'color:'.$leadContact->leadStatus->label_color" />
                    </p>
                </div>
            @else
                <x-cards.data-row :label="__('app.status')" :value="'--'" />
            @endif

            <x-cards.data-row :label="__('app.monthlyBillAmount')" :value="$leadContact->monthly_bill_amount ? currency_format($leadContact->monthly_bill_amount) : '--'" />

            <x-cards.data-row :label="__('app.sanctionedLoadKw')" :value="$leadContact->sanctioned_load_kw ? $leadContact->sanctioned_load_kw . ' kW' : '--'" />

            <x-cards.data-row :label="__('app.requiredCapacityKw')" :value="$leadContact->required_capacity_kw ? $leadContact->required_capacity_kw . ' kW' : '--'" />

            <x-cards.data-row :label="__('app.propertyType')" :value="$leadContact->property_type ? __('app.propertyTypes.' . $leadContact->property_type) : '--'" />

            <x-cards.data-row :label="__('app.roofType')" :value="$leadContact->roof_type ? __('app.roofTypes.' . $leadContact->roof_type) : '--'" />

            <x-cards.data-row :label="__('app.electricityAccountNo')" :value="$leadContact->electricity_account_no ?? '--'" />

            <x-cards.data-row :label="__('app.discom')" :value="$leadContact->discom ?? '--'" />

            <x-cards.data-row :label="__('app.siteSurveyStatus')" :value="$leadContact->site_survey_status ? __('app.siteSurveyStatuses.' . $leadContact->site_survey_status) : '--'" />

            <x-cards.data-row :label="__('app.solarNotes')" :value="$leadContact->solar_requirement_notes ?? '--'" />

            <x-cards.data-row :label="__('modules.lead.companyName')" :value="!empty($leadContact->company_name) ? $leadContact->company_name : '--'" />

            <x-cards.data-row :label="__('modules.lead.website')" :value="$leadContact->website ?? '--'" />

            <x-cards.data-row :label="__('modules.lead.mobile')" :value="$leadMobile" />

            <x-cards.data-row :label="__('modules.client.officePhoneNumber')" :value="$leadContact->office ?? '--'" />

            <x-cards.data-row :label="__('app.country')" :value="$leadContact->country ?? '--'" />

            <x-cards.data-row :label="__('modules.stripeCustomerAddress.state')" :value="$leadContact->state ?? '--'" />

            <x-cards.data-row :label="__('modules.stripeCustomerAddress.city')" :value="$leadContact->city ?? '--'" />

            <x-cards.data-row :label="__('modules.stripeCustomerAddress.postalCode')" :value="$leadContact->postal_code ?? '--'" />

            <x-cards.data-row :label="__('modules.lead.address')" :value="$leadContact->address ?? '--'" />

            {{-- Custom fields data --}}
            <x-forms.custom-field-show :fields="$fields" :model="$leadContact"></x-forms.custom-field-show>

        </x-cards.data>
    </div>
    <!--  USER CARDS END -->
</div>
<!-- ROW END -->

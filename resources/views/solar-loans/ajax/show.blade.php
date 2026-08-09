<div class="row">
    <div class="col-sm-12">
        <div class="add-client bg-white rounded">
            <h4 class="mb-0 p-20 f-21 font-weight-normal border-bottom-grey">@lang('app.solarLoan')</h4>

            <div class="row p-20">
                <div class="col-md-3 mb-3">
                    <x-cards.widget :title="__('app.status')" :value="__('app.loanStatuses.' . $loan->status)" icon="university" />
                </div>
                <div class="col-md-3 mb-3">
                    <x-cards.widget :title="__('app.loanAmount')" :value="$loan->requested_amount ? currency_format($loan->requested_amount, company()->currency_id) : '--'" icon="money-bill" />
                </div>
                <div class="col-md-3 mb-3">
                    <x-cards.widget :title="__('app.documentStatus')" :value="__('app.loanDocumentStatuses.' . $loan->document_status)" icon="file-alt" />
                </div>
                <div class="col-md-3 mb-3">
                    <x-cards.widget :title="__('app.nextFollowUp')" :value="$loan->next_follow_up_date ? $loan->next_follow_up_date->translatedFormat(company()->date_format) : '--'" icon="calendar" />
                </div>

                <div class="col-md-12">
                    <x-cards.data :title="__('app.loanApplicationDetails')">
                        <div class="row">
                            <div class="col-md-4 mb-3"><h5 class="text-lightest f-14 font-weight-normal">@lang('app.customer')</h5><p class="f-15 mb-0">{{ $loan->client?->name ?: '--' }}</p></div>
                            <div class="col-md-4 mb-3"><h5 class="text-lightest f-14 font-weight-normal">@lang('app.applicationNumber')</h5><p class="f-15 mb-0">{{ $loan->application_number ?: '--' }}</p></div>
                            <div class="col-md-4 mb-3"><h5 class="text-lightest f-14 font-weight-normal">@lang('app.applicationDate')</h5><p class="f-15 mb-0">{{ $loan->application_date ? $loan->application_date->translatedFormat(company()->date_format) : '--' }}</p></div>
                            <div class="col-md-4 mb-3"><h5 class="text-lightest f-14 font-weight-normal">@lang('app.loanPurpose')</h5><p class="f-15 mb-0">{{ __('app.loanPurposes.' . $loan->loan_purpose) }}</p></div>
                            <div class="col-md-4 mb-3"><h5 class="text-lightest f-14 font-weight-normal">@lang('app.project')</h5><p class="f-15 mb-0">{{ $loan->project?->project_name ?: '--' }}</p></div>
                            <div class="col-md-4 mb-3"><h5 class="text-lightest f-14 font-weight-normal">@lang('app.loanCoordinator')</h5><p class="f-15 mb-0">{{ $loan->assignedEmployee?->name ?: '--' }}</p></div>
                        </div>
                    </x-cards.data>
                </div>

                <div class="col-md-6 mt-4">
                    <x-cards.data :title="__('app.bankInformation')">
                        <p class="mb-2"><strong>@lang('app.bankName'):</strong> {{ $loan->bank_name ?: '--' }}</p>
                        <p class="mb-2"><strong>@lang('app.branchName'):</strong> {{ $loan->branch_name ?: '--' }}</p>
                        <p class="mb-2"><strong>@lang('app.bankReferenceNumber'):</strong> {{ $loan->bank_reference_number ?: '--' }}</p>
                        <p class="mb-0"><strong>@lang('app.contactPerson'):</strong> {{ $loan->bank_contact_person ?: '--' }}</p>
                    </x-cards.data>
                </div>

                <div class="col-md-6 mt-4">
                    <x-cards.data :title="__('app.emiDetails')">
                        <p class="mb-2"><strong>@lang('app.approvedAmount'):</strong> {{ $loan->approved_amount ? currency_format($loan->approved_amount, company()->currency_id) : '--' }}</p>
                        <p class="mb-2"><strong>@lang('app.tenureMonths'):</strong> {{ $loan->tenure_months ?: '--' }}</p>
                        <p class="mb-2"><strong>@lang('app.interestRate'):</strong> {{ $loan->interest_rate ? $loan->interest_rate . '%' : '--' }}</p>
                        <p class="mb-0"><strong>@lang('app.emiAmount'):</strong> {{ $loan->emi_amount ? currency_format($loan->emi_amount, company()->currency_id) : '--' }}</p>
                    </x-cards.data>
                </div>

                <div class="col-md-12 mt-4">
                    <x-cards.data :title="__('app.documentVerification')">
                        <div class="table-responsive">
                            <table class="table table-bordered mb-0">
                                <thead>
                                    <tr>
                                        <th>@lang('app.documentType')</th>
                                        <th>@lang('app.status')</th>
                                        <th>@lang('app.file')</th>
                                        <th>@lang('app.remarks')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($loan->documents as $document)
                                        <tr>
                                            <td>{{ __('app.loanDocuments.' . $document->document_type) }}</td>
                                            <td>{{ __('app.loanDocumentItemStatuses.' . $document->status) }}</td>
                                            <td>
                                                @if ($document->hashname)
                                                    @if (in_array(strtolower(pathinfo($document->filename, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp']))
                                                        <a href="{{ $document->doc_url }}" target="_blank">
                                                            <img src="{{ $document->doc_url }}" alt="{{ $document->filename }}"
                                                                class="rounded border" style="height: 70px; width: 90px; object-fit: cover;">
                                                        </a>
                                                    @else
                                                        <span class="text-dark-grey">
                                                            <i class="fa {{ $document->icon }} mr-1"></i>{{ $document->filename }}
                                                        </span>
                                                    @endif
                                                @else
                                                    --
                                                @endif
                                            </td>
                                            <td>{{ $document->remarks ?: '--' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </x-cards.data>
                </div>

                <div class="col-md-12 mt-4">
                    <x-cards.data :title="__('app.remarks')">
                        <p class="mb-0">{{ $loan->remarks ?: '--' }}</p>
                    </x-cards.data>
                </div>
            </div>
        </div>
    </div>
</div>

@php
$documentMap = $loan->documents->keyBy('document_type');
@endphp

<div class="row">
    <div class="col-sm-12">
        <x-form id="save-solar-loan-form">
            @csrf
            @if ($method === 'PUT')
                @method('PUT')
            @endif

            <div class="add-client bg-white rounded">
                <h4 class="mb-0 p-20 f-21 font-weight-normal border-bottom-grey">
                    {{ $method === 'PUT' ? __('app.editSolarLoan') : __('app.addSolarLoan') }}
                </h4>

                <div class="row p-20">
                    <div class="col-lg-12">
                        <h4 class="f-16 f-w-500 mb-2">@lang('app.loanApplicationDetails')</h4>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.select fieldId="client_id" :fieldLabel="__('app.customer')" fieldName="client_id" search="true" fieldRequired="true">
                            <option value="">--</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}" @selected($loan->client_id == $client->id)>{{ $client->name }}</option>
                            @endforeach
                        </x-forms.select>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.text fieldId="application_number" :fieldLabel="__('app.applicationNumber')" fieldName="application_number" :fieldValue="$loan->application_number" />
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.datepicker fieldId="application_date" :fieldLabel="__('app.applicationDate')" fieldName="application_date"
                            :fieldValue="$loan->application_date ? $loan->application_date->translatedFormat(company()->date_format) : ''"
                            :fieldPlaceholder="__('placeholders.date')" />
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.select fieldId="loan_purpose" :fieldLabel="__('app.loanPurpose')" fieldName="loan_purpose" fieldRequired="true">
                            @foreach ($purposes as $purpose)
                                <option value="{{ $purpose }}" @selected(($loan->loan_purpose ?: 'residential_solar') == $purpose)>{{ __('app.loanPurposes.' . $purpose) }}</option>
                            @endforeach
                        </x-forms.select>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.select fieldId="project_id" :fieldLabel="__('app.project')" fieldName="project_id" search="true">
                            <option value="">--</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}" @selected($loan->project_id == $project->id)>{{ $project->project_name }}{{ $project->client ? ' - ' . $project->client->name : '' }}</option>
                            @endforeach
                        </x-forms.select>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.select fieldId="estimate_id" :fieldLabel="__('app.menu.estimates')" fieldName="estimate_id" search="true">
                            <option value="">--</option>
                            @foreach ($estimates as $estimate)
                                <option value="{{ $estimate->id }}" @selected($loan->estimate_id == $estimate->id)>{{ $estimate->estimate_number ?: ('#' . $estimate->id) }}{{ $estimate->client ? ' - ' . $estimate->client->name : '' }}</option>
                            @endforeach
                        </x-forms.select>
                    </div>

                  {{--  <div class="col-lg-4 col-md-6">
                        <x-forms.select fieldId="proposal_id" :fieldLabel="__('app.menu.proposal')" fieldName="proposal_id" search="true">
                            <option value="">--</option>
                            @foreach ($proposals as $proposal)
                                <option value="{{ $proposal->id }}" @selected($loan->proposal_id == $proposal->id)>#{{ $proposal->id }} - {{ $proposal->deal?->name ?: __('app.menu.proposal') }}</option>
                            @endforeach
                        </x-forms.select>
                    </div> --}}

                    <div class="col-lg-4 col-md-6">
                        <x-forms.number fieldId="project_amount" :fieldLabel="__('app.projectAmount')" fieldName="project_amount" :fieldValue="$loan->project_amount" />
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.number fieldId="requested_amount" :fieldLabel="__('app.requestedLoanAmount')" fieldName="requested_amount" :fieldValue="$loan->requested_amount" />
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.number fieldId="down_payment" :fieldLabel="__('app.downPayment')" fieldName="down_payment" :fieldValue="$loan->down_payment" />
                    </div>

                    <div class="col-lg-12 mt-4">
                        <h4 class="f-16 f-w-500 mb-2">@lang('app.bankInformation')</h4>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.text fieldId="bank_name" :fieldLabel="__('app.bankName')" fieldName="bank_name" :fieldValue="$loan->bank_name" />
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.text fieldId="branch_name" :fieldLabel="__('app.branchName')" fieldName="branch_name" :fieldValue="$loan->branch_name" />
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.text fieldId="bank_reference_number" :fieldLabel="__('app.bankReferenceNumber')" fieldName="bank_reference_number" :fieldValue="$loan->bank_reference_number" />
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.text fieldId="bank_contact_person" :fieldLabel="__('app.contactPerson')" fieldName="bank_contact_person" :fieldValue="$loan->bank_contact_person" />
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.text fieldId="bank_contact_phone" :fieldLabel="__('app.phone')" fieldName="bank_contact_phone" :fieldValue="$loan->bank_contact_phone" />
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.email fieldId="bank_contact_email" :fieldLabel="__('app.email')" fieldName="bank_contact_email"
                            :fieldValue="$loan->bank_contact_email" :fieldPlaceholder="__('placeholders.email')" />
                    </div>

                    <div class="col-lg-12 mt-4">
                        <h4 class="f-16 f-w-500 mb-2">@lang('app.loanStatusTracking')</h4>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.select fieldId="status" :fieldLabel="__('app.status')" fieldName="status" fieldRequired="true">
                            @foreach ($statuses as $status)
                                <option value="{{ $status }}" @selected(($loan->status ?: 'pending') == $status)>{{ __('app.loanStatuses.' . $status) }}</option>
                            @endforeach
                        </x-forms.select>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.datepicker fieldId="status_date" :fieldLabel="__('app.statusDate')" fieldName="status_date"
                            :fieldValue="$loan->status_date ? $loan->status_date->translatedFormat(company()->date_format) : ''"
                            :fieldPlaceholder="__('placeholders.date')" />
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.datepicker fieldId="next_follow_up_date" :fieldLabel="__('app.nextFollowUp')" fieldName="next_follow_up_date"
                            :fieldValue="$loan->next_follow_up_date ? $loan->next_follow_up_date->translatedFormat(company()->date_format) : ''"
                            :fieldPlaceholder="__('placeholders.date')" />
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.select fieldId="assigned_to" :fieldLabel="__('app.loanCoordinator')" fieldName="assigned_to" search="true">
                            <option value="">--</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}" @selected($loan->assigned_to == $employee->id)>{{ $employee->name }}</option>
                            @endforeach
                        </x-forms.select>
                    </div>

                    <div class="col-lg-12 mt-4">
                        <h4 class="f-16 f-w-500 mb-2">@lang('app.approvalMonitoring')</h4>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.number fieldId="approved_amount" :fieldLabel="__('app.approvedAmount')" fieldName="approved_amount" :fieldValue="$loan->approved_amount" />
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.datepicker fieldId="approval_date" :fieldLabel="__('app.approvalDate')" fieldName="approval_date"
                            :fieldValue="$loan->approval_date ? $loan->approval_date->translatedFormat(company()->date_format) : ''"
                            :fieldPlaceholder="__('placeholders.date')" />
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.datepicker fieldId="disbursement_date" :fieldLabel="__('app.disbursementDate')" fieldName="disbursement_date"
                            :fieldValue="$loan->disbursement_date ? $loan->disbursement_date->translatedFormat(company()->date_format) : ''"
                            :fieldPlaceholder="__('placeholders.date')" />
                    </div>

                    <div class="col-lg-4 col-md-6 mt-5">
                        <input type="hidden" name="sanction_letter_received" value="0">
                        <x-forms.checkbox :checked="$loan->sanction_letter_received" :fieldLabel="__('app.sanctionLetterReceived')" fieldName="sanction_letter_received" fieldId="sanction_letter_received" fieldValue="1" />
                    </div>

                    <div class="col-lg-8 col-md-12">
                        <x-forms.textarea fieldId="rejection_reason" :fieldLabel="__('app.rejectionReason')" fieldName="rejection_reason" :fieldValue="$loan->rejection_reason" />
                    </div>

                    <div class="col-lg-12 mt-4">
                        <h4 class="f-16 f-w-500 mb-2">@lang('app.emiDetails')</h4>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <x-forms.number fieldId="tenure_months" :fieldLabel="__('app.tenureMonths')" fieldName="tenure_months" :fieldValue="$loan->tenure_months" />
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <x-forms.number fieldId="interest_rate" :fieldLabel="__('app.interestRate')" fieldName="interest_rate" :fieldValue="$loan->interest_rate" />
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <x-forms.number fieldId="emi_amount" :fieldLabel="__('app.emiAmount')" fieldName="emi_amount" :fieldValue="$loan->emi_amount" />
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <x-forms.datepicker fieldId="emi_start_date" :fieldLabel="__('app.emiStartDate')" fieldName="emi_start_date"
                            :fieldValue="$loan->emi_start_date ? $loan->emi_start_date->translatedFormat(company()->date_format) : ''"
                            :fieldPlaceholder="__('placeholders.date')" />
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <x-forms.number fieldId="processing_fee" :fieldLabel="__('app.processingFee')" fieldName="processing_fee" :fieldValue="$loan->processing_fee" />
                    </div>

                    <div class="col-lg-8 col-md-12">
                        <x-forms.textarea fieldId="subsidy_note" :fieldLabel="__('app.subsidyNote')" fieldName="subsidy_note" :fieldValue="$loan->subsidy_note" />
                    </div>

                    <div class="col-lg-12 mt-4">
                        <h4 class="f-16 f-w-500 mb-2">@lang('app.documentVerification')</h4>
                        <div class="table-responsive">
                            <table class="table table-bordered mb-0">
                                <thead>
                                    <tr>
                                        <th>@lang('app.documentType')</th>
                                        <th>@lang('app.status')</th>
                                        <th>@lang('modules.projects.uploadFile')</th>
                                        <th>@lang('app.uploadedFile')</th>
                                        <th>@lang('app.remarks')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($documentTypes as $documentType)
                                        @php
                                            $document = $documentMap->get($documentType);
                                        @endphp
                                        <tr>
                                            <td>{{ __('app.loanDocuments.' . $documentType) }}</td>
                                            <td>
                                                <select class="form-control select-picker" name="documents[{{ $documentType }}][status]">
                                                    @foreach ($documentItemStatuses as $documentItemStatus)
                                                        <option value="{{ $documentItemStatus }}" @selected(($document?->status ?: 'pending') == $documentItemStatus)>{{ __('app.loanDocumentItemStatuses.' . $documentItemStatus) }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td>
                                                <x-forms.file :fieldLabel="''" fieldName="documents[{{ $documentType }}][file]"
                                                    fieldId="loan_document_{{ $documentType }}"
                                                    allowedFileExtensions="txt pdf doc xls xlsx docx rtf png jpg jpeg"
                                                    fieldHeight="60" />
                                            </td>
                                            <td>
                                                @if ($document?->hashname)
                                                    @if (in_array(strtolower(pathinfo($document->filename, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp']))
                                                        <a href="{{ $document->doc_url }}" target="_blank" class="d-block mb-2">
                                                            <img src="{{ $document->doc_url }}" alt="{{ $document->filename }}"
                                                                class="rounded border" style="height: 70px; width: 90px; object-fit: cover;">
                                                        </a>
                                                    @else
                                                        <span class="text-dark-grey d-block mb-2">
                                                            <i class="fa {{ $document->icon }} mr-1"></i>{{ $document->filename }}
                                                        </span>
                                                    @endif
                                                @else
                                                    --
                                                @endif
                                            </td>
                                            <td>
                                                <input type="text" class="form-control height-35 f-14" name="documents[{{ $documentType }}][remarks]" value="{{ $document?->remarks }}">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="col-lg-12 mt-4">
                        <x-forms.textarea fieldId="remarks" :fieldLabel="__('app.remarks')" fieldName="remarks" :fieldValue="$loan->remarks" />
                    </div>
                </div>

                <x-form-actions>
                    <x-forms.button-primary id="save-solar-loan" class="mr-3" icon="check">@lang('app.save')</x-forms.button-primary>
                    <x-forms.button-cancel :link="route('solar-loans.index')" class="border-0">@lang('app.cancel')</x-forms.button-cancel>
                </x-form-actions>
            </div>
        </x-form>
    </div>
</div>

<script>
    $(document).ready(function() {
        ['#application_date', '#status_date', '#next_follow_up_date', '#approval_date', '#disbursement_date', '#emi_start_date'].forEach(function(field) {
            datepicker(field, {
                position: 'bl',
                ...datepickerConfig
            });
        });

        $('#save-solar-loan').click(function() {
            $.easyAjax({
                url: "{{ $action }}",
                container: '#save-solar-loan-form',
                type: "POST",
                disableButton: true,
                blockUI: true,
                buttonSelector: "#save-solar-loan",
                file: true,
                data: $('#save-solar-loan-form').serialize(),
                success: function(response) {
                    if (response.redirectUrl) {
                        window.location.href = response.redirectUrl;
                    }
                }
            });
        });

        init(RIGHT_MODAL);
    });
</script>

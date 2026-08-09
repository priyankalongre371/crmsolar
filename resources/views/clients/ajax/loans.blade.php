<div class="row pb-5">
    <div class="col-lg-12 col-md-12">
        <x-cards.data :title="__('app.menu.solarLoans')">
            <div class="table-responsive">
                <table class="table table-hover border-0 w-100">
                    <thead>
                        <tr>
                            <th>@lang('app.applicationNumber')</th>
                            <th>@lang('app.project')</th>
                            <th>@lang('app.bank')</th>
                            <th>@lang('app.loanAmount')</th>
                            <th>@lang('app.status')</th>
                            <th>@lang('app.documentStatus')</th>
                            <th>@lang('app.emiAmount')</th>
                            <th>@lang('app.nextFollowUp')</th>
                            <th>@lang('app.action')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($solarLoans as $loan)
                            <tr>
                                <td>{{ $loan->application_number ?: '#' . $loan->id }}</td>
                                <td>{{ $loan->project?->project_name ?: '--' }}</td>
                                <td>{{ $loan->bank_name ?: '--' }}</td>
                                <td>{{ $loan->requested_amount ? currency_format($loan->requested_amount, company()->currency_id) : '--' }}</td>
                                <td><span class="badge badge-light border">{{ __('app.loanStatuses.' . $loan->status) }}</span></td>
                                <td>{{ __('app.loanDocumentStatuses.' . $loan->document_status) }}</td>
                                <td>{{ $loan->emi_amount ? currency_format($loan->emi_amount, company()->currency_id) : '--' }}</td>
                                <td>{{ $loan->next_follow_up_date ? $loan->next_follow_up_date->translatedFormat(company()->date_format) : '--' }}</td>
                                <td>
                                    <a href="{{ route('solar-loans.show', $loan->id) }}" class="btn btn-outline-secondary btn-sm openRightModal"
                                        data-toggle="tooltip" data-original-title="@lang('app.view')">
                                        <i class="fa fa-eye"></i>
                                    </a>
                                    <a href="{{ route('solar-loans.edit', $loan->id) }}" class="btn btn-outline-secondary btn-sm openRightModal"
                                        data-toggle="tooltip" data-original-title="@lang('app.edit')">
                                        <i class="fa fa-pen"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center p-4">@lang('messages.noRecordsFound')</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-cards.data>
    </div>
</div>

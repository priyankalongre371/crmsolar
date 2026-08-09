@php
    use \Carbon\Carbon;
    $addEstimatePermission = user()->permission('add_estimates');
    $editEstimatePermission = user()->permission('edit_estimates');
    $viewEstimatePermission = user()->permission('view_estimates');
@endphp

<div class="tab-pane fade show active" role="tabpanel">
    @if ($addEstimatePermission == 'all' || $addEstimatePermission == 'added')
        <div class="row p-20">
            <div class="col-md-12">
                @if ($deal->contact?->client_id)
                    <a class="f-15 f-w-500" target="_blank" data-redirect-url="{{ url()->full() }}"
                       href="{{ route('estimates.create').'?deal_id='.$deal->id }}" id="add-estimate">
                        <i class="icons icon-plus font-weight-bold mr-1"></i>@lang('app.createQuotation')
                    </a>
                @else
                    <span class="text-lightest f-13">
                        Quotation banane se pehle lead ko client me convert karein.
                    </span>
                    <a class="ml-2 f-13" href="{{ route('clients.create') . '?lead=' . $deal->contact->id }}">
                        @lang('modules.lead.changeToClient')
                    </a>
                @endif
            </div>
        </div>
    @endif

    <div class="d-flex flex-wrap p-20">
        @if (in_array($viewEstimatePermission, ['all', 'added', 'owned', 'both']))
            <x-table headType="thead-light">
                <x-slot name="thead">
                    <th>@lang('modules.estimates.estimatesNumber')</th>
                    <th>@lang('app.total')</th>
                    <th>@lang('app.date')</th>
                    <th>@lang('modules.estimates.validTill')</th>
                    <th>@lang('app.status')</th>
                    <th class="text-right">@lang('app.action')</th>
                </x-slot>

                @forelse ($estimates as $estimate)
                    <tr>
                        <td>
                            <a href="{{ route('estimates.show', $estimate->id) }}" target="_blank" class="text-darkest-grey">
                                {{ $estimate->estimate_number }}
                            </a>
                        </td>
                        <td>{{ currency_format($estimate->total, $estimate->currency_id) }}</td>
                        <td>{{ Carbon::parse($estimate->created_at)->translatedFormat(company()->date_format) }}</td>
                        <td>{{ Carbon::parse($estimate->valid_till)->translatedFormat(company()->date_format) }}</td>
                        <td>
                            <i class="fa fa-circle mr-1 f-10
                                @if ($estimate->status == 'accepted') text-dark-green
                                @elseif ($estimate->status == 'declined') text-red
                                @else text-yellow @endif"></i>
                            @lang('app.'.$estimate->status)
                            @if (!$estimate->send_status)
                                <span class="badge badge-secondary">@lang('modules.invoices.notSent')</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <div class="dropdown ml-auto file-action">
                                <button class="btn btn-lg f-14 p-0 text-lightest rounded dropdown-toggle"
                                        type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="fa fa-ellipsis-h"></i>
                                </button>
                                <div class="dropdown-menu dropdown-menu-right border-grey rounded b-shadow-4 p-0">
                                    <a class="cursor-pointer d-block text-dark-grey f-13 py-1 px-3" target="_blank"
                                       href="{{ route('estimates.show', $estimate->id) }}">@lang('app.view')</a>
                                    <a class="cursor-pointer d-block text-dark-grey f-13 py-1 px-3"
                                       href="{{ route('estimates.download', [$estimate->id]) }}">@lang('app.download')</a>
                                    @if ($editEstimatePermission == 'all' || in_array($editEstimatePermission, ['added', 'owned', 'both']))
                                        <a class="cursor-pointer d-block text-dark-grey f-13 py-1 px-3" target="_blank"
                                           href="{{ route('estimates.edit', $estimate->id) }}">@lang('app.edit')</a>
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <x-cards.no-record :message="__('messages.noRecordFound')" icon="clipboard" />
                        </td>
                    </tr>
                @endforelse
            </x-table>
        @endif
    </div>
</div>

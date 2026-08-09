@extends('layouts.app')

@section('content')
    <div class="content-wrapper">
        <div class="d-flex flex-column w-tables rounded bg-white table-responsive">
            <table class="table table-hover border-0">
                <thead>
                    <tr>
                        <th>@lang('app.type')</th>
                        <th>@lang('app.customer')</th>
                        <th>@lang('app.total')</th>
                        <th>@lang('app.discount')</th>
                        <th>@lang('app.createdAt')</th>
                        <th class="text-right">@lang('app.action')</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($estimates as $estimate)
                        <tr>
                            <td>@lang('app.quotation')</td>
                            <td>{{ $estimate->client?->name }}</td>
                            <td>{{ currency_format($estimate->total, $estimate->currency_id ?? company()->currency_id) }}</td>
                            <td>{{ $estimate->discount_type === 'percent' ? $estimate->discount . '%' : currency_format($estimate->discount, $estimate->currency_id ?? company()->currency_id) }}</td>
                            <td>{{ $estimate->created_at->translatedFormat(company()->date_format) }}</td>
                            <td class="text-right">
                                <x-forms.button-primary class="approval-action" data-url="{{ route('discount-approvals.approve', ['type' => 'estimate', 'id' => $estimate->id]) }}" icon="check">@lang('app.approve')</x-forms.button-primary>
                                <x-forms.button-secondary class="approval-action" data-url="{{ route('discount-approvals.reject', ['type' => 'estimate', 'id' => $estimate->id]) }}" icon="times">@lang('app.reject')</x-forms.button-secondary>
                            </td>
                        </tr>
                    @empty
                    @endforelse

                    @forelse ($proposals as $proposal)
                        <tr>
                            <td>@lang('app.proposal')</td>
                            <td>{{ $proposal->deal?->contact?->client_name ?? $proposal->deal?->name }}</td>
                            <td>{{ currency_format($proposal->total, $proposal->currency_id ?? company()->currency_id) }}</td>
                            <td>{{ $proposal->discount_type === 'percent' ? $proposal->discount . '%' : currency_format($proposal->discount, $proposal->currency_id ?? company()->currency_id) }}</td>
                            <td>{{ $proposal->created_at->translatedFormat(company()->date_format) }}</td>
                            <td class="text-right">
                                <x-forms.button-primary class="approval-action" data-url="{{ route('discount-approvals.approve', ['type' => 'proposal', 'id' => $proposal->id]) }}" icon="check">@lang('app.approve')</x-forms.button-primary>
                                <x-forms.button-secondary class="approval-action" data-url="{{ route('discount-approvals.reject', ['type' => 'proposal', 'id' => $proposal->id]) }}" icon="times">@lang('app.reject')</x-forms.button-secondary>
                            </td>
                        </tr>
                    @empty
                    @endforelse

                    @if ($estimates->isEmpty() && $proposals->isEmpty())
                        <tr>
                            <td colspan="6">
                                <x-cards.no-record icon="check" :message="__('messages.noRecordFound')" />
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $('.approval-action').click(function () {
            $.easyAjax({
                url: $(this).data('url'),
                type: "POST",
                blockUI: true,
                data: {
                    _token: "{{ csrf_token() }}",
                },
            });
        });
    </script>
@endpush

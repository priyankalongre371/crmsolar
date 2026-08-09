@extends('layouts.app')

@push('styles')
    <style>
        .solar-report-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 16px;
        }

        .solar-report-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            padding: 12px;
            border: 1px solid #e8eef3;
            border-radius: 6px;
            background: #fff;
        }

        .solar-report-tabs .p-sub-menu {
            border: 1px solid #dfe7ef !important;
            border-radius: 4px;
            padding: 8px 12px !important;
            background: #f8fafc;
            line-height: 1.2;
            white-space: nowrap;
        }

        .solar-report-tabs .p-sub-menu.active-tab {
            border-color: #1d82f5 !important;
            background: #edf6ff;
            color: #1d4f8f !important;
            font-weight: 600;
        }

        .solar-report-card {
            min-height: 108px;
            border: 1px solid #e8eef3;
            border-radius: 6px;
            background: #fff;
            padding: 18px;
        }

        .solar-report-value {
            font-size: 26px;
            line-height: 1.2;
            font-weight: 600;
            color: #1d252d;
        }

        .solar-status-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 86px;
            gap: 12px;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #eef2f6;
        }

        .solar-status-row:last-child {
            border-bottom: 0;
        }

        @media (max-width: 767.98px) {
            .solar-report-tabs {
                flex-wrap: nowrap;
                overflow-x: auto;
                padding-bottom: 10px;
            }

            .solar-report-value {
                font-size: 22px;
            }
        }
    </style>
@endpush

@section('filter-section')
    <x-filters.filter-box>
        <div class="select-box d-flex pr-2 border-right-grey border-right-grey-sm-0">
            <p class="mb-0 pr-2 f-14 text-dark-grey d-flex align-items-center">@lang('app.duration')</p>
            <div class="select-status d-flex">
                <input type="text"
                       class="position-relative text-dark form-control border-0 p-2 text-left f-14 f-w-500 border-additional-grey"
                       id="datatableRange2" placeholder="@lang('placeholders.dateRange')">
            </div>
        </div>

        <div class="select-box d-flex py-1 px-lg-2 px-md-2 px-0">
            <x-forms.button-secondary class="btn-xs" id="apply-filters" icon="filter">
                @lang('app.apply')
            </x-forms.button-secondary>
        </div>

        <div class="select-box d-flex py-1 px-lg-2 px-md-2 px-0">
            <x-forms.button-secondary class="btn-xs" id="reset-filters" icon="times-circle">
                @lang('app.clearFilters')
            </x-forms.button-secondary>
        </div>
    </x-filters.filter-box>
@endsection

@section('content')
    @php
        $dateParams = [
            'startDate' => $fromDate->format(company()->date_format),
            'endDate' => $toDate->format(company()->date_format),
        ];
        $statusLabel = fn ($value) => ucwords(str_replace('_', ' ', (string) ($value ?: __('app.notAvailable'))));
    @endphp

    <div class="content-wrapper">
        <div class="mb-4">
            <div class="solar-report-tabs">
                @foreach ($reportTabs as $key => $label)
                    <x-tab :href="route('solar-crm-report.index', array_merge(['tab' => $key], $dateParams))"
                           :text="$label"
                           ajax="false"
                           class="{{ $activeTab === $key ? 'active-tab' : '' }}" />
                @endforeach
            </div>
        </div>

        <div class="d-flex align-items-center justify-content-between flex-wrap mb-4">
            <div>
                <h4 class="mb-1 f-21 font-weight-normal text-capitalize">{{ $reportTabs[$activeTab] }}</h4>
                <p class="mb-0 text-lightest f-14">
                    {{ $fromDate->translatedFormat(company()->date_format) }} - {{ $toDate->translatedFormat(company()->date_format) }}
                </p>
            </div>
        </div>

        <div class="solar-report-grid mb-4">
            @foreach ($report['cards'] as $card)
                <div class="solar-report-card">
                    <p class="mb-2 text-lightest f-14">{{ $card['label'] }}</p>
                    <div class="solar-report-value">{{ $card['value'] }}</div>
                </div>
            @endforeach
        </div>

        <div class="row">
            @foreach ($report['tables'] as $table)
                <div class="col-xl-4 col-lg-6 col-md-6 mb-4">
                    <x-cards.data :title="$table['title']">
                        @forelse ($table['rows'] as $label => $total)
                            <div class="solar-status-row">
                                <span class="text-dark-grey f-14">{{ $statusLabel($label) }}</span>
                                <strong class="text-right">{{ $total }}</strong>
                            </div>
                        @empty
                            <x-cards.no-record icon="list" :message="__('messages.noRecordFound')" />
                        @endforelse
                    </x-cards.data>
                </div>
            @endforeach
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function() {
            var start = moment('{{ $fromDate->format('Y-m-d') }}');
            var end = moment('{{ $toDate->format('Y-m-d') }}');

            $('#datatableRange2').daterangepicker({
                locale: daterangeLocale,
                linkedCalendars: false,
                startDate: start,
                endDate: end,
                ranges: daterangeConfig
            });

            $('#apply-filters').click(function() {
                var dateRangePicker = $('#datatableRange2').data('daterangepicker');
                var url = new URL(window.location.href);

                url.searchParams.set('tab', '{{ $activeTab }}');
                url.searchParams.set('startDate', dateRangePicker.startDate.format('{{ company()->moment_date_format }}'));
                url.searchParams.set('endDate', dateRangePicker.endDate.format('{{ company()->moment_date_format }}'));

                window.location.href = url.toString();
            });

            $('#reset-filters').click(function() {
                window.location.href = '{{ route('solar-crm-report.index', ['tab' => $activeTab]) }}';
            });
        });
    </script>
@endpush

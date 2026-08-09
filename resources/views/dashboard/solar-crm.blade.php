@extends('layouts.app')

@push('styles')
    <style>
        .solar-dashboard-actions {
            gap: 8px;
        }

        .solar-dashboard-actions .btn {
            font-size: 12px;
            font-weight: 500;
        }

        .solar-summary-card {
            min-height: 94px;
        }

        .solar-summary-card .summary-label {
            color: #616e80;
            font-size: 13px;
            font-weight: 500;
        }

        .solar-summary-card .summary-value {
            color: #1d82f5;
            font-size: 18px;
            font-weight: 700;
            margin-top: 8px;
            word-break: break-word;
        }

        .solar-sales-row {
            display: grid;
            grid-template-columns: 60px 1fr 120px;
            gap: 12px;
            align-items: center;
            min-height: 34px;
            margin-bottom: 12px;
        }

        .solar-sales-label,
        .solar-sales-value,
        .solar-queue-meta {
            color: #99a5b5;
            font-size: 12px;
        }

        .solar-sales-value {
            text-align: right;
            font-weight: 600;
            color: #28313c;
        }

        .solar-sales-track,
        .solar-status-bar {
            height: 8px;
            background: #eef2f7;
            border-radius: 8px;
            overflow: hidden;
        }

        .solar-sales-fill {
            height: 100%;
            background: #1d82f5;
            border-radius: 8px;
        }

        .solar-queue-item {
            display: grid;
            grid-template-columns: 36px 1fr auto;
            gap: 12px;
            align-items: center;
            border-bottom: 1px solid #f1f3f6;
            padding: 12px 20px;
        }

        .solar-queue-item:last-child {
            border-bottom: 0;
        }

        .solar-queue-icon {
            width: 34px;
            height: 34px;
            border-radius: 4px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #1d82f5;
            background: #eef6ff;
        }

        .solar-queue-title {
            color: #28313c;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 3px;
        }

        .solar-status-row {
            display: grid;
            grid-template-columns: 1fr 54px;
            gap: 12px;
            align-items: center;
            margin-bottom: 14px;
        }

        .solar-status-name {
            color: #28313c;
            font-size: 13px;
            text-transform: capitalize;
        }

        .solar-status-count {
            color: #28313c;
            font-size: 13px;
            font-weight: 700;
            text-align: right;
        }

        .solar-status-bar {
            grid-column: 1 / -1;
        }

        .solar-status-fill {
            height: 100%;
            background: #00b5ff;
            border-radius: 8px;
        }

        @media (max-width: 767px) {
            .solar-sales-row {
                grid-template-columns: 48px 1fr;
            }

            .solar-sales-value {
                grid-column: 2;
                text-align: left;
            }
        }
    </style>
@endpush

@section('filter-section')
    <div class="d-flex filter-box project-header bg-white dashboard-header">
        <div class="mobile-close-overlay w-100 h-100" id="close-client-overlay"></div>
        <div class="project-menu d-lg-flex" id="mob-client-detail">
            <a class="d-none close-it" href="javascript:;" id="close-client-detail">
                <i class="fa fa-times"></i>
            </a>

            <x-tab :href="route('dashboard')" :text="__('app.menu.solarDashboard')" class="active" ajax="false"/>
            @if (in_array('admin', user_roles()))
                <x-tab :href="route('dashboard.advanced')" :text="__('app.menu.advanceDashboard')" ajax="false"/>
            @endif
        </div>

        <div class="ml-auto d-flex align-items-center justify-content-center pr-3 solar-dashboard-actions">
            @if ($canAddLead)
                <a href="{{ route('lead-contact.create') }}" class="btn btn-primary btn-sm">
                    <i class="fa fa-plus mr-1"></i> @lang('app.addLead')
                </a>
            @endif
            @if ($canAddEstimate)
                <a href="{{ route('estimates.create') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fa fa-file-invoice mr-1"></i> @lang('app.createQuotation')
                </a>
            @endif
            {{-- Proposal action disabled for Solar CRM flow.
            @if ($canAddProposal)
                <a href="{{ route('proposals.create') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fa fa-file-signature mr-1"></i> @lang('app.createProposal')
                </a>
            @endif
            --}}
        </div>

        <a class="mb-0 d-block d-lg-none text-dark-grey mr-2 border-left-grey border-bottom-0"
           onclick="openClientDetailSidebar()"><i class="fa fa-ellipsis-v"></i></a>
    </div>
@endsection

@section('content')
    <div class="px-4 py-0 py-lg-3 border-top-0 admin-dashboard">
        <div class="row">
            @foreach ($dashboardSummary as $summary)
                <div class="col-xl-4 col-lg-4 col-md-6 mb-3">
                    <a href="{{ $summary['route'] ?: 'javascript:;' }}">
                        <div class="bg-white p-3 rounded b-shadow-4 solar-summary-card d-flex justify-content-between align-items-center">
                            <div>
                                <div class="summary-label">{{ $summary['label'] }}</div>
                                <div class="summary-value">{{ $summary['value'] }}</div>
                            </div>
                            @if ($summary['route'])
                                <i class="fa fa-chevron-right text-lightest f-16"></i>
                            @endif
                        </div>
                    </a>
                </div>
            @endforeach
        </div>

        <div class="row">
            @foreach ($solarDashboardCards as $card)
                <div class="col-xl-3 col-lg-6 col-md-6 mb-3">
                    <x-cards.widget :title="$card['label']" :value="$card['value']" :icon="$card['icon']" :info="$card['meta']"/>
                </div>
            @endforeach
        </div>

        <div class="row">
            <div class="col-sm-12 col-lg-8 mt-3">
                <x-cards.data :title="__('app.monthlySalesGraph')">
                    @foreach ($monthlySales as $sale)
                        <div class="solar-sales-row">
                            <div class="solar-sales-label">{{ $sale['label'] }}</div>
                            <div class="solar-sales-track">
                                <div class="solar-sales-fill" style="width: {{ max(4, ($sale['amount'] / $monthlySalesMax) * 100) }}%"></div>
                            </div>
                            <div class="solar-sales-value">{{ currency_format($sale['amount'], company()->currency_id) }}</div>
                        </div>
                    @endforeach
                    @if ($canViewPayments)
                        <div class="text-right mt-3">
                            <a href="{{ route('payments.index') }}" class="text-darkest-grey f-12 f-w-500">@lang('app.viewPayments')</a>
                        </div>
                    @endif
                </x-cards.data>
            </div>

            <div class="col-sm-12 col-lg-4 mt-3">
                <x-cards.data :title="__('app.menu.notifications')" padding="false">
                    @forelse ($dashboardNotifications as $notification)
                        <div class="solar-queue-item">
                            <div class="solar-queue-icon"><i class="fa fa-bell"></i></div>
                            <div>
                                <div class="solar-queue-title">
                                    {{ $notification->data['heading'] ?? $notification->data['title'] ?? __('app.menu.notifications') }}
                                </div>
                                <div class="solar-queue-meta">{{ $notification->created_at->diffForHumans() }}</div>
                            </div>
                        </div>
                    @empty
                        <x-cards.no-record icon="bell" :message="__('messages.noRecordFound')"/>
                    @endforelse
                </x-cards.data>
            </div>
        </div>

        <div class="row">
            <div class="col-sm-12 col-lg-4 mt-4">
                <x-cards.data :title="__('app.upcomingFollowUps')" padding="false">
                    @forelse ($upcomingFollowUps as $followUp)
                        <div class="solar-queue-item">
                            <div class="solar-queue-icon"><i class="fa fa-phone"></i></div>
                            <div>
                                <div class="solar-queue-title">{{ $followUp->lead?->name ?? __('app.notAvailable') }}</div>
                                <div class="solar-queue-meta">{{ $followUp->remark ?: __('app.nextFollowUp') }}</div>
                            </div>
                            <div class="solar-queue-meta">{{ $followUp->next_follow_up_date?->timezone(company()->timezone)->format(company()->date_format) }}</div>
                        </div>
                    @empty
                        <x-cards.no-record icon="phone" :message="__('messages.noRecordFound')"/>
                    @endforelse
                </x-cards.data>
            </div>

            <div class="col-sm-12 col-lg-4 mt-4">
                <x-cards.data :title="__('app.upcomingInstallations')" padding="false">
                    @forelse ($upcomingInstallations as $installation)
                        <div class="solar-queue-item">
                            <div class="solar-queue-icon"><i class="fa fa-tools"></i></div>
                            <div>
                                <div class="solar-queue-title">{{ $installation->project?->project_name ?? __('app.project') }}</div>
                                <div class="solar-queue-meta">{{ ucfirst(str_replace('_', ' ', $installation->installation_status)) }}</div>
                            </div>
                            <div class="solar-queue-meta">{{ $installation->scheduled_date?->timezone(company()->timezone)->format(company()->date_format) ?? '--' }}</div>
                        </div>
                    @empty
                        <x-cards.no-record icon="tools" :message="__('messages.noRecordFound')"/>
                    @endforelse
                </x-cards.data>
            </div>

            <div class="col-sm-12 col-lg-4 mt-4">
                <x-cards.data :title="__('app.statusSnapshot')">
                    <div class="mb-4">
                        <div class="f-12 text-lightest mb-2">@lang('app.installationStatus')</div>
                        @php($installationMax = max($installationStatusSummary->max('total'), 1))
                        @forelse ($installationStatusSummary as $status)
                            <div class="solar-status-row">
                                <div class="solar-status-name">{{ str_replace('_', ' ', $status->installation_status) }}</div>
                                <div class="solar-status-count">{{ $status->total }}</div>
                                <div class="solar-status-bar">
                                    <div class="solar-status-fill" style="width: {{ max(6, ($status->total / $installationMax) * 100) }}%"></div>
                                </div>
                            </div>
                        @empty
                            <x-cards.no-record icon="tools" :message="__('messages.noRecordFound')"/>
                        @endforelse
                    </div>

                    <div>
                        <div class="f-12 text-lightest mb-2">@lang('app.serviceStatus')</div>
                        @php($serviceMax = max($serviceStatusSummary->max('total'), 1))
                        @forelse ($serviceStatusSummary as $status)
                            <div class="solar-status-row">
                                <div class="solar-status-name">{{ str_replace('_', ' ', $status->status) }}</div>
                                <div class="solar-status-count">{{ $status->total }}</div>
                                <div class="solar-status-bar">
                                    <div class="solar-status-fill" style="width: {{ max(6, ($status->total / $serviceMax) * 100) }}%"></div>
                                </div>
                            </div>
                        @empty
                            <x-cards.no-record icon="ticket-alt" :message="__('messages.noRecordFound')"/>
                        @endforelse
                    </div>
                </x-cards.data>
            </div>
        </div>
    </div>
@endsection

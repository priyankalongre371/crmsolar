<style>
    .site-actions {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        white-space: nowrap;
    }

    .site-action-btn {
        width: 32px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0;
        border-radius: 4px;
    }
</style>

<div class="table-responsive">
    <table class="table table-hover border-0 w-100">
        <thead>
            <tr>
                <th>@lang('app.siteName')</th>
                <th>@lang('app.address')</th>
                <th>@lang('modules.client.city')</th>
                <th>@lang('app.electricityAccountNo')</th>
                <th>@lang('app.requiredCapacityKw')</th>
                <th>@lang('app.siteSurveyStatus')</th>
                <th>@lang('app.action')</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($sites as $site)
                <tr>
                    <td>{{ $site->site_name }}</td>
                    <td>{{ $site->address ?? '-' }}</td>
                    <td>{{ $site->city ?? '-' }}</td>
                    <td>{{ $site->electricity_account_no ?? '-' }}</td>
                    <td>{{ $site->required_capacity_kw ? $site->required_capacity_kw . ' kW' : '-' }}</td>
                    <td>
                        <span class="badge badge-light border">
                            @lang('app.siteSurveyStatuses.' . ($site->site_survey_status ?: 'pending'))
                        </span>
                    </td>
                    <td class="text-right">
                        <div class="site-actions">
                        @if ($site->gps_lat && $site->gps_lng)
                            <a href="https://www.google.com/maps?q={{ $site->gps_lat }},{{ $site->gps_lng }}" target="_blank" class="btn btn-light site-action-btn" data-toggle="tooltip" data-original-title="@lang('app.viewOnMap')">
                                <i class="fa fa-map-marker-alt"></i>
                            </a>
                        @endif
                        <button type="button" class="edit-site-btn btn btn-light site-action-btn" data-id="{{ $site->id }}" data-toggle="tooltip" data-original-title="@lang('app.edit')">
                            <i class="fa fa-pen"></i>
                        </button>
                        <button type="button" class="site-documents-btn btn btn-light site-action-btn" data-id="{{ $site->id }}" data-toggle="tooltip" data-original-title="@lang('app.siteDocuments')">
                            <i class="fa fa-folder-open"></i>
                        </button>
                        <button type="button" class="delete-site-btn btn btn-light text-danger site-action-btn" data-id="{{ $site->id }}" data-toggle="tooltip" data-original-title="@lang('app.delete')">
                            <i class="fa fa-trash-alt"></i>
                        </button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center p-4">@lang('messages.noRecordsFound')</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

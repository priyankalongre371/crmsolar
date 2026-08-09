<div class="row pb-5">
    <div class="col-lg-12 col-md-12 mb-4">
        <x-cards.data :title="__('app.warrantyDetails')">
            <div class="alert alert-light border mb-3">
                @lang('app.warrantyDetails') installation complete hone ke baad active hoti hai. Documents/photos upload karne ke liye action column me file ya site document button use karein.
            </div>
            <div class="table-responsive">
                <table class="table table-hover border-0 w-100">
                    <thead>
                        <tr>
                            <th>@lang('app.project')</th>
                            <th>@lang('app.customerSite')</th>
                            <th>@lang('app.installationStatus')</th>
                            <th>@lang('app.warrantyStartDate')</th>
                            <th>@lang('app.panelWarrantyYears')</th>
                            <th>@lang('app.inverterWarrantyYears')</th>
                            <th>@lang('app.installationWarrantyYears')</th>
                            <th>@lang('app.warrantyExpiryDate')</th>
                            <th>@lang('app.action')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($warrantyInstallations as $installation)
                            <tr>
                                <td>
                                    @if ($installation->project)
                                        <a href="{{ route('projects.show', $installation->project->id) }}">
                                            {{ $installation->project->project_name }}
                                        </a>
                                    @else
                                        --
                                    @endif
                                </td>
                                <td>{{ $installation->customerSite->site_name ?? '--' }}</td>
                                <td>
                                    <span class="badge badge-light border">
                                        @lang('app.installationStatuses.' . ($installation->installation_status ?: 'scheduled'))
                                    </span>
                                </td>
                                <td>{{ $installation->warranty_start_date ? $installation->warranty_start_date->translatedFormat(company()->date_format) : '--' }}</td>
                                <td>{{ $installation->panel_warranty_years ? $installation->panel_warranty_years . ' ' . __('app.years') : '--' }}</td>
                                <td>{{ $installation->inverter_warranty_years ? $installation->inverter_warranty_years . ' ' . __('app.years') : '--' }}</td>
                                <td>{{ $installation->installation_warranty_years ? $installation->installation_warranty_years . ' ' . __('app.years') : '--' }}</td>
                                <td>{{ $installation->warranty_expiry_date ? $installation->warranty_expiry_date->translatedFormat(company()->date_format) : '--' }}</td>
                                <td>
                                    <div class="d-flex flex-wrap">
                                        @if ($installation->project)
                                            <a href="{{ route('projects.show', $installation->project->id).'?tab=installation' }}"
                                                class="btn btn-outline-secondary btn-sm mr-1 mb-1" data-toggle="tooltip"
                                                data-original-title="@lang('app.installation')">
                                                <i class="fa fa-tools"></i>
                                            </a>
                                            <a href="{{ route('projects.show', $installation->project->id).'?tab=files' }}"
                                                class="btn btn-outline-secondary btn-sm mr-1 mb-1" data-toggle="tooltip"
                                                data-original-title="@lang('app.upload') / @lang('app.file')">
                                                <i class="fa fa-upload"></i>
                                            </a>
                                        @endif

                                        @if ($installation->customerSite)
                                            <button type="button" class="btn btn-outline-secondary btn-sm mb-1 warranty-site-documents"
                                                data-id="{{ $installation->customerSite->id }}" data-toggle="tooltip"
                                                data-original-title="@lang('app.siteDocuments')">
                                                <i class="fa fa-folder-open"></i>
                                            </button>
                                        @endif
                                    </div>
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

    <div class="col-lg-12 col-md-12">
        <x-cards.data :title="__('app.warrantyCases')">
            <div class="table-responsive">
                <table class="table table-hover border-0 w-100">
                    <thead>
                        <tr>
                            <th>@lang('modules.tickets.ticket')</th>
                            <th>@lang('app.status')</th>
                            <th>@lang('app.warrantyDetails')</th>
                            <th>@lang('app.date')</th>
                            <th>@lang('app.action')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($warrantyTickets as $ticket)
                            <tr>
                                <td>{{ $ticket->subject }}</td>
                                <td>{{ ucfirst($ticket->status) }}</td>
                                <td>{{ ucfirst(str_replace('_', ' ', $ticket->warranty_status)) }}</td>
                                <td>{{ $ticket->created_at ? $ticket->created_at->timezone(company()->timezone)->translatedFormat(company()->date_format . ' ' . company()->time_format) : '--' }}</td>
                                <td>
                                    <a href="{{ route('tickets.edit', $ticket->id) }}" class="btn btn-outline-secondary btn-sm">
                                        <i class="fa fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center p-4">@lang('messages.noRecordsFound')</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-cards.data>
    </div>
</div>

<div class="modal fade" id="warranty-site-document-modal" tabindex="-1" role="dialog" aria-labelledby="warrantySiteDocumentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="warrantySiteDocumentModalLabel">@lang('app.siteDocuments')</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="warranty-site-document-modal-body"></div>
        </div>
    </div>
</div>

<script>
    $(document).off('click.clientWarranty', '.warranty-site-documents').on('click.clientWarranty', '.warranty-site-documents', function(e) {
        e.preventDefault();

        var id = $(this).data('id');
        var url = "{{ route('customer-site-documents.index', ':id') }}".replace(':id', id);

        $.easyAjax({
            url: url,
            blockUI: true,
            container: '#warranty-site-document-modal-body',
            success: function(response) {
                if (response.status == 'success') {
                    $('#warranty-site-document-modal-body').html(response.html);
                    init('#warranty-site-document-modal-body');
                    $('#warranty-site-document-modal').modal('show');
                    $('#warrantySiteDocumentModalLabel').text(response.title);
                }
            }
        });
    });
</script>

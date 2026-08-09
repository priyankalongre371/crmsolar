@php
$addClientPermission = user()->permission('add_clients');
@endphp

<!-- ROW START -->
<div class="row pb-5">
    <div class="col-lg-12 col-md-12 mb-4 mb-xl-0 mb-lg-4">
        <!-- Add Task Export Buttons Start -->
        <div class="d-flex justify-content-between action-bar">
            <div id="table-actions" class="d-flex align-items-center">
                @if ($addClientPermission == 'all' || $addClientPermission == 'added' || $addClientPermission == 'both')
                    <x-forms.link-primary link="javascript:;" id="add-site-btn"
                        class="mr-3" icon="plus">
                        @lang('app.addSite')
                    </x-forms.link-primary>
                @endif
            </div>
        </div>
        <!-- Add Task Export Buttons End -->
        <!-- Task Box Start -->
        <div class="d-flex flex-column w-tables rounded mt-3 bg-white">
            <div id="sites-list-container">
                @include('clients.ajax.sites_list', ['sites' => $sites ?? collect()])
            </div>
        </div>
        <!-- Task Box End -->
    </div>
</div>

<div class="modal fade" id="site-modal" tabindex="-1" role="dialog" aria-labelledby="siteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="siteModalLabel">@lang('app.addSite')</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="site-modal-body">
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="site-document-modal" tabindex="-1" role="dialog" aria-labelledby="siteDocumentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="siteDocumentModalLabel">@lang('app.siteDocuments')</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="site-document-modal-body">
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
    var siteCreateUrl = "{{ route('customer-sites.create', ['client' => $client->id]) }}";
    var siteEditUrl = "{{ route('customer-sites.edit', ':id') }}";
    var siteDeleteUrl = "{{ route('customer-sites.destroy', ':id') }}";
    var siteDocumentsUrl = "{{ route('customer-site-documents.index', ':id') }}";

    function refreshSitesList(html) {
        $('#sites-list-container').html(html);
        init('#sites-list-container');
    }

    $(document).off('click.customerSites', '#add-site-btn').on('click.customerSites', '#add-site-btn', function(e) {
        e.preventDefault();

        $.easyAjax({
            url: siteCreateUrl,
            blockUI: true,
            container: '#site-modal-body',
            success: function(response) {
                if (response.status == "success") {
                    $('#site-modal-body').html(response.html);
                    init('#site-modal-body');
                    $('#site-modal').modal('show');
                    $('#siteModalLabel').text("@lang('app.addSite')");
                }
            }
        });
    });

    function saveSite(formId, buttonSelector, url) {
        $.easyAjax({
            url: url,
            container: '#' + formId,
            type: "POST",
            blockUI: true,
            buttonSelector: buttonSelector,
            data: $('#' + formId).serialize(),
            success: function(response) {
                if (response.status == "success") {
                    $('#site-modal').modal('hide');
                    refreshSitesList(response.view);
                }
            }
        });
    }

    function updateSite(formId, buttonSelector, url) {
        $.easyAjax({
            url: url,
            container: '#' + formId,
            type: "POST",
            blockUI: true,
            buttonSelector: buttonSelector,
            data: $('#' + formId).serialize(),
            success: function(response) {
                if (response.status == "success") {
                    $('#site-modal').modal('hide');
                    refreshSitesList(response.view);
                }
            }
        });
    }

    $(document).off('click.customerSites', '.edit-site-btn').on('click.customerSites', '.edit-site-btn', function(e) {
        e.preventDefault();

        var id = $(this).data('id');
        var url = siteEditUrl.replace(':id', id);

        $.easyAjax({
            url: url,
            blockUI: true,
            container: '#site-modal-body',
            success: function(response) {
                if (response.status == "success") {
                    $('#site-modal-body').html(response.html);
                    init('#site-modal-body');
                    $('#site-modal').modal('show');
                    $('#siteModalLabel').text("@lang('app.editSite')");
                }
            }
        });
    });

    $(document).off('click.customerSites', '.delete-site-btn').on('click.customerSites', '.delete-site-btn', function(e) {
        e.preventDefault();

        var id = $(this).data('id');
        var url = siteDeleteUrl.replace(':id', id);

        Swal.fire({
            title: "@lang('messages.sweetAlertTitle')",
            text: "@lang('messages.recoverRecord')",
            icon: 'warning',
            showCancelButton: true,
            focusConfirm: false,
            confirmButtonText: "@lang('messages.confirmDelete')",
            cancelButtonText: "@lang('app.cancel')",
            customClass: {
                confirmButton: 'btn btn-primary mr-3',
                cancelButton: 'btn btn-secondary'
            },
            showClass: {
                popup: 'swal2-noanimation',
                backdrop: 'swal2-noanimation'
            },
            buttonsStyling: false
        }).then((result) => {
            if (result.isConfirmed) {
                $.easyAjax({
                    type: 'POST',
                    url: url,
                    data: {
                        '_token': '{{ csrf_token() }}',
                        '_method': 'DELETE'
                    },
                    success: function(response) {
                        if (response.status == "success") {
                            refreshSitesList(response.view);
                        }
                    }
                });
            }
        });
    });

    $(document).off('click.customerSites', '.site-documents-btn').on('click.customerSites', '.site-documents-btn', function(e) {
        e.preventDefault();

        var id = $(this).data('id');
        var url = siteDocumentsUrl.replace(':id', id);

        $.easyAjax({
            url: url,
            blockUI: true,
            container: '#site-document-modal-body',
            success: function(response) {
                if (response.status == 'success') {
                    $('#site-document-modal-body').html(response.html);
                    init('#site-document-modal-body');
                    $('#site-document-modal').modal('show');
                    $('#siteDocumentModalLabel').text(response.title);
                }
            }
        });
    });
    })();
</script>

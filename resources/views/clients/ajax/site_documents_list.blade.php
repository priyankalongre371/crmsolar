<div class="table-responsive">
    <table class="table table-hover border-0 w-100">
        <thead>
            <tr>
                <th>@lang('app.documentType')</th>
                <th>@lang('modules.projects.fileName')</th>
                <th>@lang('app.file')</th>
                <th>@lang('app.remarks')</th>
                <th>@lang('app.action')</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($site->documents as $document)
                <tr>
                    <td>@lang('app.siteDocumentTypes.' . $document->document_type)</td>
                    <td>{{ $document->name ?: '-' }}</td>
                    <td>
                        <a href="{{ $document->doc_url }}" target="_blank">
                            <i class="fa {{ $document->icon }} mr-1"></i>{{ $document->filename }}
                        </a>
                    </td>
                    <td>{{ $document->remarks ?: '-' }}</td>
                    <td>
                        <a href="{{ route('customer-site-documents.download', md5($document->id)) }}"
                            class="btn btn-outline-secondary btn-sm" data-toggle="tooltip" data-original-title="@lang('app.download')">
                            <i class="fa fa-download"></i>
                        </a>
                        <a href="javascript:;" class="delete-site-document btn btn-outline-danger btn-sm"
                            data-id="{{ $document->id }}" data-toggle="tooltip" data-original-title="@lang('app.delete')">
                            <i class="fa fa-trash"></i>
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center p-4">@lang('messages.noFileUploaded')</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<script>
    $('body').off('click', '.delete-site-document').on('click', '.delete-site-document', function(e) {
        e.preventDefault();

        var id = $(this).data('id');
        var url = "{{ route('customer-site-documents.destroy', ':id') }}".replace(':id', id);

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
                        if (response.status == 'success') {
                            $('#site-document-list').html(response.view);
                        }
                    }
                });
            }
        });
    });
</script>

@extends('layouts.app')

@push('datatable-styles')
    @include('sections.datatable_css')
    <link rel="stylesheet" href="{{ asset('vendor/css/daterangepicker.css') }}">
@endpush

@section('filter-section')
    <x-filters.filter-box>
        <div class="select-box d-flex py-2 pr-2 border-right-grey border-right-grey-sm-0">
            <p class="mb-0 pr-2 f-14 text-dark-grey d-flex align-items-center">@lang('app.customer')</p>
            <div class="select-status">
                <select class="form-control select-picker" name="client_id" id="client_id" data-live-search="true">
                    <option value="all">@lang('app.all')</option>
                    @foreach ($clients as $client)
                        <option value="{{ $client->id }}">{{ $client->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="select-box d-flex py-2 px-lg-2 px-md-2 px-0 border-right-grey border-right-grey-sm-0">
            <p class="mb-0 pr-2 f-14 text-dark-grey d-flex align-items-center">@lang('app.status')</p>
            <div class="select-status">
                <select class="form-control select-picker" name="status" id="status">
                    <option value="all">@lang('app.all')</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}">{{ __('app.loanStatuses.' . $status) }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="select-box d-flex py-2 px-lg-2 px-md-2 px-0 border-right-grey border-right-grey-sm-0">
            <p class="mb-0 pr-2 f-14 text-dark-grey d-flex align-items-center">@lang('app.documentStatus')</p>
            <div class="select-status">
                <select class="form-control select-picker" name="document_status" id="document_status">
                    <option value="all">@lang('app.all')</option>
                    @foreach ($documentStatuses as $documentStatus)
                        <option value="{{ $documentStatus }}">{{ __('app.loanDocumentStatuses.' . $documentStatus) }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="select-box d-flex py-2 px-lg-2 px-md-2 px-0 border-right-grey border-right-grey-sm-0">
            <p class="mb-0 pr-2 f-14 text-dark-grey d-flex align-items-center">@lang('app.bank')</p>
            <div class="select-status">
                <select class="form-control select-picker" name="bank" id="bank" data-live-search="true">
                    <option value="all">@lang('app.all')</option>
                    @foreach ($banks as $bank)
                        <option value="{{ $bank }}">{{ $bank }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="select-box d-flex py-2 px-lg-2 px-md-2 px-0 border-right-grey border-right-grey-sm-0">
            <p class="mb-0 pr-2 f-14 text-dark-grey d-flex align-items-center">@lang('app.duration')</p>
            <div class="select-status d-flex">
                <input type="text" class="position-relative text-dark form-control border-0 p-2 text-left f-14 f-w-500" id="datatableRange" placeholder="@lang('placeholders.dateRange')">
            </div>
        </div>

        <div class="task-search d-flex py-1 px-lg-3 px-0 border-right-grey align-items-center">
            <form class="w-100 mr-1 mr-lg-0 mr-md-1 ml-md-1 ml-0 ml-lg-0">
                <div class="input-group bg-grey rounded">
                    <div class="input-group-prepend">
                        <span class="input-group-text border-0 bg-additional-grey">
                            <i class="fa fa-search f-13 text-dark-grey"></i>
                        </span>
                    </div>
                    <input type="text" class="form-control f-14 p-1 border-additional-grey" id="search-text-field" placeholder="@lang('app.startTyping')">
                </div>
            </form>
        </div>

        <div class="select-box d-flex py-1 px-lg-2 px-md-2 px-0">
            <x-forms.button-secondary class="btn-xs d-none" id="reset-filters" icon="times-circle">
                @lang('app.clearFilters')
            </x-forms.button-secondary>
        </div>
    </x-filters.filter-box>
@endsection

@php
$addLoanPermission = user()->permission('add_solar_loans');
@endphp

@section('content')
    <div class="content-wrapper">
        <div class="d-flex justify-content-between action-bar">
            <div id="table-actions" class="flex-grow-1 align-items-center">
                @if (in_array($addLoanPermission, ['all', 'added', 'both']))
                    <x-forms.link-primary :link="route('solar-loans.create')" class="mr-3 openRightModal float-left" icon="plus">
                        @lang('app.addSolarLoan')
                    </x-forms.link-primary>
                @endif
            </div>

            @if (!in_array('client', user_roles()))
                <x-datatable.actions>
                    <div class="select-status mr-3 pl-3">
                        <select name="action_type" class="form-control select-picker" id="quick-action-type" disabled>
                            <option value="">@lang('app.selectAction')</option>
                            <option value="delete">@lang('app.delete')</option>
                        </select>
                    </div>
                </x-datatable.actions>
            @endif
        </div>

        <div class="d-flex flex-column w-tables rounded mt-3 bg-white table-responsive">
            {!! $dataTable->table(['class' => 'table table-hover border-0 w-100']) !!}
        </div>
    </div>
@endsection

@push('scripts')
    @include('sections.datatable_js')
    @include('sections.daterange_js')

    <script>
        $('#datatableRange').on('apply.daterangepicker', function() {
            $('#reset-filters').removeClass('d-none');
            showTable();
        });

        $('#datatableRange').on('cancel.daterangepicker', function() {
            $(this).val('');
            showTable();
        });

        $('#solar-loans-table').on('preXhr.dt', function(e, settings, data) {
            data.client_id = $('#client_id').val();
            data.status = $('#status').val();
            data.document_status = $('#document_status').val();
            data.bank = $('#bank').val();
            data.searchText = $('#search-text-field').val();
            data.startDate = $('#datatableRange').val() ? $('#datatableRange').data('daterangepicker').startDate.format('{{ companyOrGlobalSetting()->moment_date_format }}') : null;
            data.endDate = $('#datatableRange').val() ? $('#datatableRange').data('daterangepicker').endDate.format('{{ companyOrGlobalSetting()->moment_date_format }}') : null;
        });

        const showTable = () => window.LaravelDataTables["solar-loans-table"].draw(true);

        $('#client_id, #status, #document_status, #bank').on('change', function() {
            $('#reset-filters').removeClass('d-none');
            showTable();
        });

        $('#search-text-field').on('keyup', function() {
            $('#reset-filters').removeClass('d-none');
            showTable();
        });

        $('#reset-filters').click(function() {
            $('#filter-form')[0].reset();
            $('.select-picker').val('all').selectpicker('refresh');
            $('#search-text-field').val('');
            $('#datatableRange').val('');
            $('#reset-filters').addClass('d-none');
            showTable();
        });

        $('#quick-action-type').change(function() {
            $('#quick-action-apply').attr('disabled', $(this).val() === '');
        });

        $('#quick-action-apply').click(function() {
            Swal.fire({
                title: "@lang('messages.sweetAlertTitle')",
                text: "@lang('messages.recoverRecord')",
                icon: 'warning',
                showCancelButton: true,
                focusConfirm: false,
                confirmButtonText: "@lang('messages.confirmDelete')",
                cancelButtonText: "@lang('app.cancel')",
                customClass: { confirmButton: 'btn btn-primary mr-3', cancelButton: 'btn btn-secondary' },
                buttonsStyling: false
            }).then((result) => {
                if (result.isConfirmed) {
                    var rowIds = $("#solar-loans-table input:checkbox:checked").map(function() {
                        return $(this).val();
                    }).get();

                    $.easyAjax({
                        url: "{{ route('solar-loans.apply_quick_action') }}?row_ids=" + rowIds,
                        container: '#quick-action-form',
                        type: "POST",
                        data: $('#quick-action-form').serialize(),
                        success: function(response) {
                            if (response.status == 'success') {
                                showTable();
                                resetActionButtons();
                                deSelectAll();
                            }
                        }
                    });
                }
            });
        });

        $('body').on('click', '.delete-table-row', function() {
            var id = $(this).data('loan-id');

            Swal.fire({
                title: "@lang('messages.sweetAlertTitle')",
                text: "@lang('messages.recoverRecord')",
                icon: 'warning',
                showCancelButton: true,
                focusConfirm: false,
                confirmButtonText: "@lang('messages.confirmDelete')",
                cancelButtonText: "@lang('app.cancel')",
                customClass: { confirmButton: 'btn btn-primary mr-3', cancelButton: 'btn btn-secondary' },
                buttonsStyling: false
            }).then((result) => {
                if (result.isConfirmed) {
                    var url = "{{ route('solar-loans.destroy', ':id') }}".replace(':id', id);

                    $.easyAjax({
                        type: 'POST',
                        url: url,
                        data: { '_token': "{{ csrf_token() }}", '_method': 'DELETE' },
                        success: function(response) {
                            if (response.status == "success") {
                                showTable();
                            }
                        }
                    });
                }
            });
        });
    </script>
@endpush

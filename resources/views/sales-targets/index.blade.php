@extends('layouts.app')

@section('content')
    <div class="content-wrapper">
        <x-cards.data :title="__('app.addSalesTarget')">
            <x-form id="save-target-form">
                <div class="row">
                    <div class="col-lg-3 col-md-6">
                        <x-forms.label class="my-3" fieldId="user_id" :fieldLabel="__('app.employee')" />
                        <select class="form-control select-picker" name="user_id" id="user_id" data-live-search="true">
                            <option value="">@lang('app.all')</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}">{{ $employee->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <x-forms.label class="my-3" fieldId="target_type" :fieldLabel="__('app.targetType')" />
                        <select class="form-control select-picker" name="target_type" id="target_type">
                            @foreach ($targetTypes as $type)
                                <option value="{{ $type }}">@lang('app.salesTargetTypes.' . $type)</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <x-forms.number :fieldLabel="__('app.targetValue')" fieldName="target_value" fieldId="target_value" fieldValue="0" />
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <x-forms.datepicker :fieldLabel="__('app.startDate')" fieldName="start_date" fieldId="start_date" :fieldPlaceholder="__('placeholders.date')" />
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <x-forms.datepicker :fieldLabel="__('app.endDate')" fieldName="end_date" fieldId="end_date" :fieldPlaceholder="__('placeholders.date')" />
                    </div>
                    <div class="col-lg-1 col-md-6">
                        <x-forms.label class="my-3" fieldId="status" :fieldLabel="__('app.status')" />
                        <select class="form-control select-picker" name="status" id="status">
                            <option value="active">@lang('app.active')</option>
                            <option value="inactive">@lang('app.inactive')</option>
                        </select>
                    </div>
                    <div class="col-md-12 mt-3">
                        <x-forms.textarea :fieldLabel="__('app.note')" fieldName="notes" fieldId="notes" />
                    </div>
                </div>
                <x-form-actions>
                    <x-forms.button-primary id="save-target" icon="check">@lang('app.save')</x-forms.button-primary>
                </x-form-actions>
            </x-form>
        </x-cards.data>

        <div class="d-flex flex-column w-tables rounded mt-4 bg-white table-responsive">
            <table class="table table-hover border-0">
                <thead>
                    <tr>
                        <th>@lang('app.employee')</th>
                        <th>@lang('app.targetType')</th>
                        <th>@lang('app.period')</th>
                        <th>@lang('app.targetValue')</th>
                        <th>@lang('app.achieved')</th>
                        <th>@lang('app.progress')</th>
                        <th>@lang('app.status')</th>
                        <th class="text-right">@lang('app.action')</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($targets as $target)
                        <tr>
                            <td>{{ $target->user?->name ?? __('app.all') }}</td>
                            <td>@lang('app.salesTargetTypes.' . $target->target_type)</td>
                            <td>{{ $target->start_date->translatedFormat(company()->date_format) }} - {{ $target->end_date->translatedFormat(company()->date_format) }}</td>
                            <td>{{ $target->target_type === 'deals' ? number_format($target->target_value) : number_format($target->target_value, 2) }}</td>
                            <td>{{ $target->target_type === 'deals' ? number_format($target->achieved_value) : number_format($target->achieved_value, 2) }}</td>
                            <td>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-primary" style="width: {{ $target->achievement_percent }}%"></div>
                                </div>
                                <span class="f-12 text-lightest">{{ $target->achievement_percent }}%</span>
                            </td>
                            <td>@lang('app.' . $target->status)</td>
                            <td class="text-right">
                                <form id="delete-target-{{ $target->id }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                </form>
                                <x-forms.button-secondary class="delete-target" data-id="{{ $target->id }}" icon="trash">@lang('app.delete')</x-forms.button-secondary>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <x-cards.no-record icon="bullseye" :message="__('messages.noRecordFound')" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $('#save-target').click(function () {
            $.easyAjax({
                url: "{{ route('sales-targets.store') }}",
                container: '#save-target-form',
                type: "POST",
                disableButton: true,
                blockUI: true,
                buttonSelector: "#save-target",
                data: $('#save-target-form').serialize(),
            });
        });

        $('.delete-target').click(function () {
            var id = $(this).data('id');

            $.easyAjax({
                url: "{{ route('sales-targets.destroy', ':id') }}".replace(':id', id),
                container: '#delete-target-' + id,
                type: "POST",
                blockUI: true,
                data: $('#delete-target-' + id).serialize(),
            });
        });
    </script>
@endpush

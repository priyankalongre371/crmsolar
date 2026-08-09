@extends('layouts.app')

@section('content')
    <div class="content-wrapper">
        <x-cards.data :title="__('app.addPricingRule')">
            <x-form id="save-pricing-rule-form">
                <div class="row">
                    <div class="col-lg-3 col-md-6">
                        <x-forms.label class="my-3" fieldId="product_id" :fieldLabel="__('app.item')" />
                        <select class="form-control select-picker" name="product_id" id="product_id" data-live-search="true">
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}">{{ $product->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <x-forms.text :fieldLabel="__('app.priceList')" fieldName="price_list_name" fieldId="price_list_name" fieldValue="Default" />
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <x-forms.number :fieldLabel="__('app.minQuantity')" fieldName="min_quantity" fieldId="min_quantity" fieldValue="1" />
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <x-forms.number :fieldLabel="__('app.unitPrice')" fieldName="unit_price" fieldId="unit_price" fieldValue="0" />
                    </div>
                    <div class="col-lg-1 col-md-6">
                        <x-forms.label class="my-3" fieldId="status" :fieldLabel="__('app.status')" />
                        <select class="form-control select-picker" name="status" id="status">
                            <option value="active">@lang('app.active')</option>
                            <option value="inactive">@lang('app.inactive')</option>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <x-forms.datepicker :fieldLabel="__('app.startDate')" fieldName="valid_from" fieldId="valid_from" :fieldPlaceholder="__('placeholders.date')" />
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <x-forms.datepicker :fieldLabel="__('app.endDate')" fieldName="valid_to" fieldId="valid_to" :fieldPlaceholder="__('placeholders.date')" />
                    </div>
                    <div class="col-md-12 mt-3">
                        <x-forms.textarea :fieldLabel="__('app.note')" fieldName="notes" fieldId="notes" />
                    </div>
                </div>
                <x-form-actions>
                    <x-forms.button-primary id="save-pricing-rule" icon="check">@lang('app.save')</x-forms.button-primary>
                </x-form-actions>
            </x-form>
        </x-cards.data>

        <div class="d-flex flex-column w-tables rounded mt-4 bg-white table-responsive">
            <table class="table table-hover border-0">
                <thead>
                    <tr>
                        <th>@lang('app.item')</th>
                        <th>@lang('app.priceList')</th>
                        <th>@lang('app.minQuantity')</th>
                        <th>@lang('app.unitPrice')</th>
                        <th>@lang('app.validity')</th>
                        <th>@lang('app.status')</th>
                        <th class="text-right">@lang('app.action')</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rules as $rule)
                        <tr>
                            <td>{{ $rule->product?->name }}</td>
                            <td>{{ $rule->price_list_name }}</td>
                            <td>{{ $rule->min_quantity }}</td>
                            <td>{{ currency_format($rule->unit_price, company()->currency_id) }}</td>
                            <td>
                                {{ $rule->valid_from ? $rule->valid_from->translatedFormat(company()->date_format) : '--' }}
                                -
                                {{ $rule->valid_to ? $rule->valid_to->translatedFormat(company()->date_format) : '--' }}
                            </td>
                            <td>@lang('app.' . $rule->status)</td>
                            <td class="text-right">
                                <form id="delete-pricing-rule-{{ $rule->id }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                </form>
                                <x-forms.button-secondary class="delete-pricing-rule" data-id="{{ $rule->id }}" icon="trash">@lang('app.delete')</x-forms.button-secondary>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-cards.no-record icon="tag" :message="__('messages.noRecordFound')" />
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
        $('#save-pricing-rule').click(function () {
            $.easyAjax({
                url: "{{ route('product-pricing-rules.store') }}",
                container: '#save-pricing-rule-form',
                type: "POST",
                disableButton: true,
                blockUI: true,
                buttonSelector: "#save-pricing-rule",
                data: $('#save-pricing-rule-form').serialize(),
            });
        });

        $('.delete-pricing-rule').click(function () {
            var id = $(this).data('id');

            $.easyAjax({
                url: "{{ route('product-pricing-rules.destroy', ':id') }}".replace(':id', id),
                container: '#delete-pricing-rule-' + id,
                type: "POST",
                blockUI: true,
                data: $('#delete-pricing-rule-' + id).serialize(),
            });
        });
    </script>
@endpush

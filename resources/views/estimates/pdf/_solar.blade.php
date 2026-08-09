@if ($estimate->solar_capacity_kw || $estimate->solar_system_type || $estimate->solar_subsidy_amount || $estimate->solar_tariff_rate)
    @php
        $solarSystemTypeLabel = [
            'on_grid' => __('app.onGrid'),
            'off_grid' => __('app.offGrid'),
            'hybrid' => __('app.hybrid'),
        ][$estimate->solar_system_type] ?? $estimate->solar_system_type;
        $netSystemCost = max((float) $estimate->total - (float) $estimate->solar_subsidy_amount, 0);
    @endphp
    <table width="100%" class="f-14 b-collapse" style="margin-top:15px;">
        <tr class="main-table-heading text-grey">
            <td colspan="2">@lang('app.solarQuotation')</td>
        </tr>
        @if ($estimate->solar_capacity_kw)
            <tr class="main-table-items text-black">
                <td width="50%">@lang('app.solarCapacityKw')</td>
                <td align="right">{{ $estimate->solar_capacity_kw }} kW</td>
            </tr>
        @endif
        @if ($estimate->solar_system_type)
            <tr class="main-table-items text-black">
                <td width="50%">@lang('app.solarSystemType')</td>
                <td align="right">{{ $solarSystemTypeLabel }}</td>
            </tr>
        @endif
        @if ($estimate->solar_annual_generation_kwh)
            <tr class="main-table-items text-black">
                <td width="50%">@lang('app.annualGeneration')</td>
                <td align="right">{{ $estimate->solar_annual_generation_kwh }} kWh</td>
            </tr>
        @endif
        @if ($estimate->solar_tariff_rate)
            <tr class="main-table-items text-black">
                <td width="50%">@lang('app.tariffRate')</td>
                <td align="right">{{ currency_format($estimate->solar_tariff_rate, $estimate->currency_id) }}</td>
            </tr>
        @endif
        @if ($estimate->solar_subsidy_amount)
            <tr class="main-table-items text-black">
                <td width="50%">@lang('app.subsidyAmount')</td>
                <td align="right">{{ currency_format($estimate->solar_subsidy_amount, $estimate->currency_id) }}@if($estimate->solar_subsidy_reference) ({{ $estimate->solar_subsidy_reference }})@endif</td>
            </tr>
        @endif
        @if ($netSystemCost)
            <tr class="main-table-items text-black">
                <td width="50%">@lang('app.netSystemCost')</td>
                <td align="right">{{ currency_format($netSystemCost, $estimate->currency_id) }}</td>
            </tr>
        @endif
        @if ($estimate->solar_annual_savings)
            <tr class="main-table-items text-black">
                <td width="50%">@lang('app.annualSavings')</td>
                <td align="right">{{ currency_format($estimate->solar_annual_savings, $estimate->currency_id) }}</td>
            </tr>
        @endif
        @if ($estimate->solar_payback_years)
            <tr class="main-table-items text-black">
                <td width="50%">@lang('app.paybackPeriod')</td>
                <td align="right">{{ $estimate->solar_payback_years }} @lang('app.years')</td>
            </tr>
        @endif
        @if ($estimate->solar_roi_percentage)
            <tr class="main-table-items text-black">
                <td width="50%">@lang('app.roi')</td>
                <td align="right">{{ $estimate->solar_roi_percentage }}%</td>
            </tr>
        @endif
    </table>

    @php
        $solarGroups = $estimate->items
            ->filter(fn ($item) => !empty($item->product?->solar_type))
            ->groupBy(fn ($item) => $item->product->solar_type);
    @endphp
    @if ($solarGroups->isNotEmpty())
        <table width="100%" class="f-14 b-collapse" style="margin-top:15px;">
            <tr class="main-table-heading text-grey">
                <td colspan="2">@lang('app.systemConfiguration')</td>
            </tr>
            @foreach ($solarGroups as $type => $items)
                <tr class="main-table-items text-black">
                    <td width="50%">{{ __('app.solarTypes.' . $type) }}</td>
                    <td align="right">{{ rtrim(rtrim(number_format((float) $items->sum('quantity'), 2), '0'), '.') }} @lang('app.units')</td>
                </tr>
            @endforeach
        </table>
    @endif
@endif

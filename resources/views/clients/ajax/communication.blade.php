<div class="row pb-5">
    <div class="col-lg-12 col-md-12">
        <x-cards.data :title="__('app.communicationHistory')">
            <div class="table-responsive">
                <table class="table table-hover border-0 w-100">
                    <thead>
                        <tr>
                            <th>@lang('app.date')</th>
                            <th>@lang('app.type')</th>
                            <th>@lang('app.title')</th>
                            <th>@lang('app.details')</th>
                            <th>@lang('app.action')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($communicationHistory as $item)
                            <tr>
                                <td>
                                    {{ $item['date'] ? $item['date']->timezone(company()->timezone)->translatedFormat(company()->date_format . ' ' . company()->time_format) : '--' }}
                                </td>
                                <td>
                                    <span class="badge badge-light border">{{ $item['type'] }}</span>
                                </td>
                                <td>{{ $item['title'] ?: '--' }}</td>
                                <td>{{ $item['description'] ?: '--' }}</td>
                                <td>
                                    @if (!empty($item['link']))
                                        <a href="{{ $item['link'] }}" class="btn btn-outline-secondary btn-sm">
                                            <i class="fa fa-eye"></i>
                                        </a>
                                    @else
                                        --
                                    @endif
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

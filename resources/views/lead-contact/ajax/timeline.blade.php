<div class="row pb-5">
    <div class="col-lg-12 col-md-12 mb-4 mb-xl-0 mb-lg-4">
        <x-cards.data :title="__('app.timeline')">
            <div class="d-flex flex-column">
                @forelse ($timelineItems as $item)
                    <div class="d-flex py-3 border-bottom-grey">
                        <div class="mr-3">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-light text-dark-grey" style="width: 34px; height: 34px;">
                                <i class="fa {{ $item['icon'] }} f-13"></i>
                            </span>
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex flex-wrap align-items-center">
                                <h5 class="f-14 mb-1 mr-2 text-darkest-grey">{{ $item['title'] }}</h5>
                                @if (!empty($item['link']))
                                    <a href="{{ $item['link'] }}" class="f-12 text-lightest {{ !empty($item['modal']) ? 'openRightModal' : '' }}">
                                        @lang('modules.client.viewDetails')
                                    </a>
                                @endif
                            </div>

                            @if (!empty($item['description']))
                                <div class="f-13 text-dark-grey mb-1">
                                    {{ \Illuminate\Support\Str::limit($item['description'], 180) }}
                                </div>
                            @endif

                            <div class="f-11 text-lightest">
                                {{ $item['time']->timezone(company()->timezone)->translatedFormat(company()->date_format . ' ' . company()->time_format) }}
                                @if (!empty($item['actor_name']))
                                    @lang('app.by') {{ $item['actor_name'] }}
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <x-cards.no-record icon="history" :message="__('messages.noRecordFound')" />
                @endforelse
            </div>
        </x-cards.data>
    </div>
</div>

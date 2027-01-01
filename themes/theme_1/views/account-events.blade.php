@extends('layout.main')
@section('title', __('कार्यक्रम'))

@section('main-section')
    <section class="band">
        @include('partials.account-nav')
        <h1 style="margin-bottom:28px">{{ __('आगामी कार्यक्रम') }}</h1>
        <div class="events">
            @forelse ($events as $event)
                @php $reply = $replies->get($event->id); @endphp
                <article class="event">
                    @include('partials.event-date')
                    <div>
                        <h3>{{ $event->title }}</h3>
                        @include('partials.event-facts')
                        @if ($reply)<p><b>{{ $reply->attending ? __('आपका उत्तर: आ रहे हैं') : __('आपका उत्तर: नहीं आ रहे') }}</b></p>@endif
                        <form class="actions" action="{{ url("account/events/{$event->id}") }}" method="POST">
                            @csrf
                            @unless ($reply?->attending)<button class="btn" name="attending" value="yes" type="submit">{{ __('मैं आऊँगा/आऊँगी') }}</button>@endunless
                            @unless ($reply && ! $reply->attending)<button class="btn ghost" name="attending" value="no" type="submit">{{ __('नहीं आ पाऊँगा/पाऊँगी') }}</button>@endunless
                            @if ($event->start_date)<a class="btn ghost" href="{{ url("account/events/{$event->id}/calendar") }}">@svg('heroicon-o-calendar-days', 'ico') {{ __('कैलेंडर में जोड़ें') }}</a>@endif
                        </form>
                    </div>
                </article>
            @empty
                @include('partials.empty', ['icon' => 'heroicon-o-calendar-days', 'heading' => __('अभी कोई आगामी कार्यक्रम नहीं है'), 'text' => __('नया कार्यक्रम तय होते ही उसकी तिथि और स्थान यहाँ दिखेगा।')])
            @endforelse
        </div>
    </section>
@endsection

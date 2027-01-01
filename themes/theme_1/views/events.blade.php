@extends('layout.main')
@section('title', __('कार्यक्रम'))
@php use App\Support\Site; use Carbon\Carbon; @endphp

@section('main-section')
    @include('partials.title', ['heading' => __('कार्यक्रम'), 'lead' => __('समाज के आगामी आयोजनों में शामिल हों और बीते कार्यक्रमों की झलक देखें।'), 'image' => 'festival'])

    <section class="band">
        @if (session('success'))
            <p class="notice" role="status">@svg('heroicon-o-check-circle', 'ico') {{ session('success') }}</p>
        @endif

        <div class="tabs" role="tablist" aria-label="{{ __('कार्यक्रम') }}">
            <button role="tab" type="button" id="t-up" aria-controls="p-up" aria-selected="true">{{ __('आगामी कार्यक्रम') }} ({{ $upcomingevents->count() }})</button>
            <button role="tab" type="button" id="t-past" aria-controls="p-past" aria-selected="false" tabindex="-1">{{ __('बीते कार्यक्रम') }} ({{ $pastevents->count() }})</button>
        </div>

        @foreach (['up' => $upcomingevents, 'past' => $pastevents] as $key => $list)
            <div class="events {{ $key === 'past' ? 'past' : '' }}" id="p-{{ $key }}" role="tabpanel" aria-labelledby="t-{{ $key }}" @if ($key === 'past') hidden @endif>
                @forelse ($list as $event)
                    <article class="event">
                        @include('partials.event-date')
                        <div>
                            <h3>{{ $event->title }}</h3>
                            @include('partials.event-facts')
                            @if ($event->description)<p>{{ $event->description }}</p>@endif
                            <div class="actions">
                                @if ($key === 'up' && auth('member')->check() && $event->isScheduled())
                                    <a class="btn" href="{{ url('account/events') }}">{{ __('पंजीकरण करें') }}</a>
                                @elseif ($key === 'up')
                                    <button class="btn" type="button" data-open="event-form" data-set-event_id="{{ $event->id }}" data-set-event_title="{{ $event->title }}">{{ __('पंजीकरण करें') }}</button>
                                @elseif ($event->galleries_count)
                                    <a class="btn ghost" href="{{ url('gallery') }}?{{ http_build_query(['event' => $event->title]) }}">{{ __('तस्वीरें देखें') }}</a>
                                @endif
                            </div>
                        </div>
                        @if ($event->image)<img src="{{ Site::media($event->image) }}" alt="" loading="lazy">@endif
                    </article>
                @empty
                    @include('partials.empty', $key === 'up'
                        ? ['icon' => 'heroicon-o-calendar-days', 'heading' => __('अभी कोई आगामी कार्यक्रम नहीं है'), 'text' => __('नया कार्यक्रम तय होते ही उसकी तिथि और स्थान यहाँ दिखेगा।')]
                        : ['icon' => 'heroicon-o-calendar-days', 'heading' => __('बीते कार्यक्रम यहाँ दिखेंगे')])
                @endforelse
            </div>
        @endforeach
    </section>

    <dialog id="event-form" aria-labelledby="event-form-title" @if ($errors->any()) data-autoopen @endif>
        @php $chosen = $upcomingevents->firstWhere('id', old('event_id')); @endphp
        <div class="bar">
            <h3 id="event-form-title">{{ __('कार्यक्रम के लिए पंजीकरण') }}</h3>
            <button class="x" type="button" data-close>@svg('heroicon-o-x-mark', 'ico')<span class="sr">{{ __('बंद करें') }}</span></button>
        </div>
        <div class="body">
            <p style="margin-bottom:16px" data-field="event_title">{{ $chosen?->title }}</p>
            <form class="form" action="{{ route('event.register') }}" method="POST">
                @csrf
                <input type="hidden" name="event_id" data-field="event_id" value="{{ old('event_id') }}">
                @error('event_id')<p class="err full">{{ $message }}</p>@enderror
                @include('partials.field', ['name' => 'full_name', 'label' => __('पूरा नाम'), 'class' => 'full', 'attrs' => ['autocomplete' => 'name']])
                @include('partials.field', ['name' => 'mobile', 'label' => __('मोबाइल नंबर (10 अंक)'), 'type' => 'tel', 'class' => 'full', 'attrs' => ['inputmode' => 'numeric', 'maxlength' => 10, 'pattern' => '[6-9][0-9]{9}', 'autocomplete' => 'tel-national']])
                <fieldset class="full">
                    <legend>{{ __('क्या आप आ रहे हैं?') }}</legend>
                    <div class="radios">
                        <label><input type="radio" name="attending" value="yes" @checked(old('attending', 'yes') === 'yes')> {{ __('हाँ') }}</label>
                        <label><input type="radio" name="attending" value="no" @checked(old('attending') === 'no')> {{ __('नहीं') }}</label>
                    </div>
                </fieldset>
                @include('partials.field', ['name' => 'comments', 'label' => __('संदेश'), 'type' => 'textarea', 'required' => false, 'class' => 'full'])
                <button class="btn full" type="submit">{{ __('पंजीकरण जमा करें') }}</button>
            </form>
        </div>
    </dialog>
@endsection

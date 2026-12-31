@extends('layout.main')
@section('title', __('गैलरी'))
@php use App\Support\Site; @endphp

@section('main-section')
    @include('partials.title', ['heading' => __('फोटो एलबम'), 'lead' => __('समाज के आयोजनों, पर्वों और साथ बिताए पलों की तस्वीरें।'), 'image' => 'holi'])

    <section class="band">
        @if ($photos->isNotEmpty())
            <div class="head row">
                <div>
                    <h2>{{ $selected->title }}</h2>
                    <p>{{ collect([Site::dateRange($selected->start_date, $selected->end_date), $selected->venue])->filter()->implode(', ') }}</p>
                </div>
                @if ($events->count() > 1)
                    <form class="filter" action="{{ url('gallery') }}">
                        <label for="event">{{ __('कार्यक्रम चुनें') }}</label>
                        <select class="select" id="event" name="event" data-submit>
                            @foreach ($events as $event)
                                <option @selected($event->is($selected))>{{ $event->title }}</option>
                            @endforeach
                        </select>
                    </form>
                @endif
            </div>
            <div class="photos">
                @foreach ($photos as $photo)
                    <a href="{{ Site::media($photo) }}" data-lightbox><img src="{{ Site::media($photo) }}" alt="{{ $selected->title }}, {{ __('फ़ोटो') }} {{ $loop->iteration }}" loading="lazy"></a>
                @endforeach
            </div>
            @include('partials.lightbox')
        @else
            @include('partials.empty', ['icon' => 'heroicon-o-photo', 'heading' => __('तस्वीरें जल्द जोड़ी जाएँगी'), 'text' => __('कार्यक्रमों की तस्वीरें यहाँ एलबम के रूप में दिखेंगी।'), 'link' => 'events', 'label' => __('कार्यक्रम देखें')])
        @endif
    </section>
@endsection

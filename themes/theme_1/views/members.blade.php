@extends('layout.main')
@section('title', __('कार्यकारिणी'))
@php use App\Support\Site; @endphp

@section('main-section')
    @include('partials.title', ['heading' => __('कार्यकारिणी सदस्य'), 'lead' => __('समाज के कार्यों का नेतृत्व करने वाले पदाधिकारी और सदस्य।'), 'image' => 'elder'])

    <section class="band">
        @if ($tenure)
            <div class="head row">
                <div>
                    <h2>{{ $tenure->title }}</h2>
                    @if ($tenure->description)<p>{{ $tenure->description }}</p>@endif
                </div>
                @if ($tenures->count() > 1)
                    <form class="filter" action="{{ url('members') }}">
                        <label for="tenure">{{ __('कार्यकाल चुनें') }}</label>
                        <select class="select" id="tenure" name="tenure" data-submit>
                            @foreach ($tenures as $option)
                                <option @selected($option->is($tenure))>{{ $option->title }}</option>
                            @endforeach
                        </select>
                    </form>
                @endif
            </div>
        @endif

        @if ($members->isNotEmpty())
            <div class="people people-rect people-office">
                @foreach ($members as $member)
                    @php
                        $photo = $member->image ? Site::media($member->image) : null;
                        $caption = $member->position ? "{$member->name} ({$member->position})" : $member->name;
                        $social = array_filter(\Illuminate\Support\Arr::only((array) $member->social_media_links, ['facebook', 'instagram', 'x']), fn ($url) => is_string($url) && preg_match('#^https?://#i', $url));
                    @endphp
                    <article class="person">
                        @if ($photo)
                            <a href="{{ $photo }}" data-lightbox>
                                @include('partials.portrait', ['path' => $member->image, 'name' => $caption])
                            </a>
                        @else
                            @include('partials.portrait', ['path' => $member->image, 'name' => $caption])
                        @endif
                        <h3>{{ $caption }}</h3>
                        @if ($member->mobile)
                            <p class="phone"><a href="tel:{{ preg_replace('/\D+/', '', $member->mobile) }}">{{ $member->mobile }}</a></p>
                        @endif
                        @if ($social)
                            <div class="social">
                                @foreach ($social as $name => $url)
                                    <a href="{{ $url }}" target="_blank" rel="noopener">@include('partials.brand', ['name' => $name === 'x' ? 'twitter' : $name])<span class="sr">{{ $member->name }}, {{ $name }}</span></a>
                                @endforeach
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
            @if ($members->contains(fn ($member) => filled($member->image)))
                @include('partials.lightbox')
            @endif
        @else
            @include('partials.empty', ['icon' => 'heroicon-o-user-group', 'heading' => __('कार्यकारिणी की सूची जल्द आएगी'), 'text' => __('सदस्यता या किसी जानकारी के लिए हमसे संपर्क करें।'), 'link' => 'contact', 'label' => __('संपर्क करें')])
        @endif
    </section>
@endsection

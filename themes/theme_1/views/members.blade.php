@extends('layout.main')
@section('title', __('कार्यकारिणी'))
@php use App\Support\Site; @endphp

@section('main-section')
    @include('partials.title', ['heading' => __('कार्यकारिणी सदस्य'), 'lead' => __('समाज के कार्यों का नेतृत्व करने वाले पदाधिकारी और सदस्य।'), 'image' => 'elder'])

    <section class="band">
        @if ($tenure)
            <div class="head row">
                <div>
                    <h2>{{ __('कार्यकाल') }} {{ $tenure->title }}</h2>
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
            <div class="people">
                @foreach ($members as $member)
                    <article class="person">
                        @include('partials.portrait', ['path' => $member->image, 'name' => $member->name])
                        <h3>{{ $member->name }}</h3>
                        <p class="role">{{ $member->position }}</p>
                        @php $social = array_filter(\Illuminate\Support\Arr::only((array) $member->social_media_links, ['facebook', 'instagram', 'x']), fn ($url) => is_string($url) && preg_match('#^https?://#i', $url)); @endphp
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
        @else
            @include('partials.empty', ['icon' => 'heroicon-o-user-group', 'heading' => __('कार्यकारिणी की सूची जल्द आएगी'), 'text' => __('सदस्यता या किसी जानकारी के लिए हमसे संपर्क करें।'), 'link' => 'contact', 'label' => __('संपर्क करें')])
        @endif
    </section>
@endsection

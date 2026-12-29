@extends('layout.main')
@section('title', __('संपर्क'))
@php
    use App\Support\Site;
    $map = setting('contact.google_maps');
    // Admins often paste the whole <iframe> snippet from Google Maps
    if (is_string($map) && preg_match('/src="([^"]+)"/', $map, $m)) $map = html_entity_decode($m[1]);
    $map = is_string($map) && str_starts_with($map, 'https://') ? $map : null;
@endphp

@section('main-section')
    @include('partials.title', ['heading' => __('हमसे संपर्क करें'), 'lead' => __('पूछताछ, सहायता या सहयोग के लिए हमें लिखें या फ़ोन करें।'), 'image' => 'gathering'])

    <section class="band">
        <div class="split top">
            <div>
                @if (session('success'))
                    <p class="notice" role="status">@svg('heroicon-o-check-circle', 'ico') {{ session('success') }}</p>
                @endif
                <h2 style="margin-bottom:22px">{{ __('संदेश भेजें') }}</h2>
                <form class="form" action="{{ url('contact') }}" method="POST">
                    @csrf
                    @include('partials.field', ['name' => 'fullname', 'label' => __('पूरा नाम'), 'class' => 'full', 'attrs' => ['autocomplete' => 'name']])
                    @include('partials.field', ['name' => 'email', 'label' => __('ई-मेल'), 'type' => 'email', 'attrs' => ['autocomplete' => 'email']])
                    @include('partials.field', ['name' => 'phone_number', 'label' => __('फ़ोन नंबर'), 'type' => 'tel', 'required' => false, 'attrs' => ['autocomplete' => 'tel']])
                    @include('partials.field', ['name' => 'subject', 'label' => __('विषय'), 'class' => 'full'])
                    @include('partials.field', ['name' => 'message', 'label' => __('संदेश'), 'type' => 'textarea', 'class' => 'full'])
                    <button class="btn full" type="submit">{{ __('संदेश भेजें') }}</button>
                </form>
            </div>
            <div>
                <h2>{{ __('सीधे बात करें') }}</h2>
                <ul class="ways">
                    <li>@svg('heroicon-o-phone', 'ico')<div><h3>{{ __('फ़ोन') }}</h3>@foreach (Site::phones() as $phone)<a href="tel:+91{{ $phone }}">{{ $phone }}</a>@endforeach</div></li>
                    <li>@svg('heroicon-o-envelope', 'ico')<div><h3>{{ __('ई-मेल') }}</h3><a href="mailto:{{ Site::email() }}">{{ Site::email() }}</a></div></li>
                    @if (Site::address())<li>@svg('heroicon-o-map-pin', 'ico')<div><h3>{{ __('पता') }}</h3><p>{{ Site::address() }}</p></div></li>@endif
                    @if (setting('time.operating_hours'))<li>@svg('heroicon-o-clock', 'ico')<div><h3>{{ __('समय') }}</h3><p>{{ setting('time.operating_hours') }}</p></div></li>@endif
                </ul>
            </div>
        </div>
    </section>

    @if ($map)
        <iframe class="map" src="{{ $map }}" title="{{ __('कार्यालय का मानचित्र') }}" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade"></iframe>
    @endif
@endsection

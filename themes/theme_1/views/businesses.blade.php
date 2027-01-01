@extends('layout.main')
@section('title', __('व्यापार सूची'))
@php use App\Support\Site; use App\Models\Business; $viewer = auth('member')->user(); @endphp

@section('main-section')
    @include('partials.title', ['heading' => __('व्यापार सूची'), 'lead' => __('समाज के सदस्यों के व्यापार और सेवाएँ। अपनों से जुड़ें, अपनों को काम दें।'), 'image' => 'street'])

    <section class="band">
        <form class="filter" action="{{ url('business') }}" style="margin-bottom:28px" role="search">
            <label class="sr" for="q">{{ __('नाम, सेवा या शहर') }}</label>
            <input class="select" id="q" type="search" name="q" value="{{ $search }}" placeholder="{{ __('नाम, सेवा या शहर') }}">
            <label class="sr" for="category">{{ __('श्रेणी') }}</label>
            <select class="select" id="category" name="category">
                <option value="">{{ __('सभी श्रेणियाँ') }}</option>
                @foreach (Business::CATEGORIES as $key => $label)<option value="{{ $key }}" @selected($category === $key)>{{ Site::label($label) }}</option>@endforeach
            </select>
            <button class="btn" type="submit">{{ __('खोजें') }}</button>
            @if ($search !== '' || $category !== '')<a class="link" href="{{ url('business') }}">{{ __('सभी देखें') }}</a>@endif
        </form>

        @if ($businesses->isNotEmpty())
            <div class="matches">
                @foreach ($businesses as $business)
                    <a class="match biz" href="{{ url("business/{$business->id}") }}">
                        @if ($business->photo)<img src="{{ $business->photoUrl() }}" alt="" loading="lazy">@else<span class="initial" aria-hidden="true">@svg('heroicon-o-building-storefront', 'ico')</span>@endif
                        <span class="text">
                            <b>{{ $business->name }}</b>
                            <small>{{ Site::label(Business::CATEGORIES[$business->category] ?? null) }}</small>
                            <span>{{ str($business->about)->squish()->limit(90) }}</span>
                            <small>{{ $business->city }}</small>
                        </span>
                    </a>
                @endforeach
            </div>
            @if ($businesses->hasPages())
                <nav class="pager" aria-label="{{ __('पृष्ठ') }}">
                    @if ($businesses->previousPageUrl())<a class="btn ghost" href="{{ $businesses->previousPageUrl() }}">{{ __('पिछला') }}</a>@else<span></span>@endif
                    <span>{{ __('पृष्ठ') }} {{ $businesses->currentPage() }} / {{ $businesses->lastPage() }}</span>
                    @if ($businesses->nextPageUrl())<a class="btn ghost" href="{{ $businesses->nextPageUrl() }}">{{ __('अगला') }}</a>@else<span></span>@endif
                </nav>
            @endif
        @elseif ($search !== '' || $category !== '')
            @include('partials.empty', ['icon' => 'heroicon-o-magnifying-glass', 'heading' => __('इस खोज से कोई व्यापार नहीं मिला'), 'text' => __('दूसरा शब्द या श्रेणी चुनकर देखें।')])
        @else
            @include('partials.empty', ['icon' => 'heroicon-o-building-storefront', 'heading' => __('सूची में अभी कोई व्यापार नहीं है')])
        @endif

        <div class="gate" style="margin-top:36px">
            @svg('heroicon-o-building-storefront', 'ico')
            <div><b>{{ __('अपना व्यापार यहाँ जोड़ें') }}</b><p>{{ __('यह सुविधा सशुल्क सदस्यों के लिए है। समिति की स्वीकृति के बाद आपका व्यापार सबको दिखेगा।') }}</p></div>
            <div class="actions">
                <a class="btn" href="{{ url('account/business') }}" rel="nofollow">{{ $viewer ? __('मेरा व्यापार') : __('लॉगिन करें') }}</a>
                @unless ($viewer)<a class="btn ghost" href="{{ url('register') }}">{{ __('पंजीकरण करें') }}</a>@endunless
            </div>
        </div>
    </section>
@endsection

@extends('layout.main')
@section('title', __('सदस्य'))
@php use App\Support\Site; use App\Models\Member; @endphp

@section('main-section')
    <section class="band">
        @include('partials.account-nav')
        <h1 style="margin-bottom:20px">{{ __('समाज के सदस्य') }}</h1>
        @if ($members === null)
            @include('partials.empty', ['icon' => 'heroicon-o-clock', 'heading' => __('स्वीकृति के बाद यह सूची खुलेगी'), 'text' => __('आपका आवेदन समिति की स्वीकृति की प्रतीक्षा में है।')])
        @else
            @if ($birthdays->isNotEmpty() && $search.$gotra.$blood === '' && ! $following && $members->onFirstPage())
                <div class="bulletin">
                    <h2>@svg('heroicon-o-cake', 'ico') {{ __('आने वाले जन्मदिन') }}</h2>
                    <ul class="birthdays">
                        @foreach ($birthdays as $person)
                            @php $days = $person->daysToBirthday(); @endphp
                            <li><a href="{{ url("account/members/{$person->id}") }}">{{ $person->full_name }}</a> <span @class(['today' => $days === 0])>{{ $days === 0 ? __('आज') : Member::birthday($person->dob) }}</span>@if ($days === 0 && ! $person->is($me)) <a href="{{ url("account/messages/{$person->id}?wish=1") }}">{{ __('शुभकामना भेजें') }}</a>@endif</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <form class="filter" action="{{ url('account/members') }}" style="margin-bottom:28px" role="search">
                <label class="sr" for="q">{{ __('नाम या व्यवसाय से खोजें') }}</label>
                <input class="select" id="q" type="search" name="q" value="{{ $search }}" placeholder="{{ __('नाम या व्यवसाय से खोजें') }}">
                <label class="sr" for="gotra">{{ __('गोत्र') }}</label>
                <select class="select" id="gotra" name="gotra">
                    <option value="">{{ __('सभी गोत्र') }}</option>
                    @foreach (Member::GOTRAS as $key => $label)
                        <option value="{{ $key }}" @selected($gotra === $key)>{{ Site::label($label) }}</option>
                    @endforeach
                </select>
                <label class="sr" for="blood">{{ __('रक्तदाता') }}</label>
                <select class="select" id="blood" name="blood">
                    <option value="">{{ __('रक्तदाता खोजें') }}</option>
                    <option value="any" @selected($blood === 'any')>{{ __('सभी रक्तदाता') }}</option>
                    @foreach (Member::BLOOD_GROUPS as $group)
                        <option value="{{ $group }}" @selected($blood === $group)>{{ __('रक्तदाता') }} {{ $group }}</option>
                    @endforeach
                </select>
                <label class="tick"><input type="checkbox" name="following" value="1" @checked($following)> {{ __('जिन्हें मैं फ़ॉलो करता/करती हूँ') }}</label>
                <button class="btn" type="submit">{{ __('खोजें') }}</button>
                @if ($search !== '' || $gotra !== '' || $blood !== '' || $following)<a class="link" href="{{ url('account/members') }}">{{ __('सभी देखें') }}</a>@endif
            </form>

            @if ($members->isNotEmpty())
                <div class="dir ringed cards">
                    @foreach ($members as $person)
                        <article><a href="{{ url("account/members/{$person->id}") }}">
                            @if ($person->avatar)
                                <img src="{{ Site::media($person->avatar) }}" alt="" loading="lazy">
                            @else
                                <span class="avatar" aria-hidden="true">{{ grapheme_substr($person->first_name, 0, 1) }}</span>
                            @endif
                            <span><b>{{ $person->full_name }}</b>@if ($person->hasPaidMembership())<span class="verified" title="{{ $person->membershipLabel() }}">@svg('heroicon-s-check-badge', 'ico')<span class="sr">{{ $person->membershipLabel() }}</span></span>@endif<br><small translate="no">{{ $person->member_no }}</small>
                                @foreach (array_filter([
                                    __('गोत्र') => Site::label($person->gotra_label),
                                    __('अस्पद') => $person->aspad,
                                    __('व्यवसाय') => $person->occupation,
                                    __('पिता') => $person->father_name,
                                    __('पता') => str($person->residential_address)->limit(60)->toString(),
                                    __('मोबाइल') => $person->sharedMobile(),
                                ]) as $label => $value)
                                    <br><small>{{ $label }}:</small> {{ $value }}
                                @endforeach
                                @if ($person->sharedBloodGroup())<br><i class="blood">{{ $person->blood_donor ? __('रक्तदाता').' ' : '' }}{{ $person->sharedBloodGroup() }}</i>@endif
                            </span>
                        </a>
                        @unless ($person->is($me)) @include('partials.member-actions') @endunless</article>
                    @endforeach
                </div>
                @if ($members->hasPages())
                    <nav class="pager" aria-label="{{ __('पृष्ठ') }}">
                        @if ($members->previousPageUrl())<a class="btn ghost" href="{{ $members->previousPageUrl() }}">{{ __('पिछला') }}</a>@else<span></span>@endif
                        <span>{{ __('पृष्ठ') }} {{ $members->currentPage() }} / {{ $members->lastPage() }}</span>
                        @if ($members->nextPageUrl())<a class="btn ghost" href="{{ $members->nextPageUrl() }}">{{ __('अगला') }}</a>@else<span></span>@endif
                    </nav>
                @endif
            @else
                @include('partials.empty', ['icon' => 'heroicon-o-magnifying-glass', 'heading' => __('इस खोज से कोई सदस्य नहीं मिला')])
            @endif
        @endif
    </section>
@endsection

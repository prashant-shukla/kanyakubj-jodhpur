@extends('layout.main')
@section('title', __('सदस्य सूची'))
@php use App\Support\Site; use App\Models\Member; @endphp

@section('main-section')
    @include('partials.title', ['heading' => __('सदस्य सूची'), 'lead' => __('समाज के पंजीकृत परिवार।'), 'image' => 'gathering'])

    <section class="band">
        @include('partials.member-gate')
        <form class="filter" action="{{ url('members-details') }}" style="margin-bottom:28px" role="search">
            <label class="sr" for="q">{{ __('नाम से खोजें') }}</label>
            <input class="select" id="q" type="search" name="q" value="{{ $search }}" placeholder="{{ __('नाम से खोजें') }}">
            <label class="sr" for="gotra">{{ __('गोत्र') }}</label>
            <select class="select" id="gotra" name="gotra">
                <option value="">{{ __('सभी गोत्र') }}</option>
                @foreach (Member::GOTRAS as $key => $label)
                    <option value="{{ $key }}" @selected($gotra === $key)>{{ Site::label($label) }}</option>
                @endforeach
            </select>
            <button class="btn" type="submit">{{ __('खोजें') }}</button>
            @if ($search !== '' || $gotra !== '')<a class="link" href="{{ url('members-details') }}">{{ __('सभी देखें') }}</a>@endif
        </form>

        @if ($members->isNotEmpty())
            <div class="dir ringed cards">
                @foreach ($members as $member)
                    <article><a href="{{ url("members-detail/{$member->id}") }}">
                        @if ($member->avatar)
                            <img src="{{ Site::media($member->avatar) }}" alt="" loading="lazy">
                        @else
                            <span class="avatar" aria-hidden="true">{{ grapheme_substr($member->first_name, 0, 1) }}</span>
                        @endif
                        <span><b>{{ $member->full_name }}</b>
                            @foreach (array_filter([__('गोत्र') => Site::label($member->gotra_label), __('व्यवसाय') => $member->occupation]) as $label => $value)
                                <br><small>{{ $label }}:</small> {{ $value }}
                            @endforeach
                        </span>
                    </a></article>
                @endforeach
            </div>
            @if ($members->hasPages())
                <nav class="pager" aria-label="{{ __('पृष्ठ') }}">
                    @if ($members->previousPageUrl())<a class="btn ghost" href="{{ $members->previousPageUrl() }}">{{ __('पिछला') }}</a>@else<span></span>@endif
                    <span>{{ __('पृष्ठ') }} {{ $members->currentPage() }} / {{ $members->lastPage() }}</span>
                    @if ($members->nextPageUrl())<a class="btn ghost" href="{{ $members->nextPageUrl() }}">{{ __('अगला') }}</a>@else<span></span>@endif
                </nav>
            @endif
        @elseif ($search !== '' || $gotra !== '')
            @include('partials.empty', ['icon' => 'heroicon-o-magnifying-glass', 'heading' => __('इस खोज से कोई सदस्य नहीं मिला'), 'text' => __('नाम की वर्तनी बदलकर या दूसरा गोत्र चुनकर देखें।')])
        @else
            @include('partials.empty', ['icon' => 'heroicon-o-users', 'heading' => __('अभी कोई सदस्य सूची में नहीं है'), 'text' => __('अपने परिवार का पंजीकरण करें।'), 'link' => 'register', 'label' => __('सदस्य बनें')])
        @endif
    </section>
@endsection

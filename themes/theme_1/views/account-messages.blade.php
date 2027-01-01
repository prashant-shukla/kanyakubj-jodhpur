@extends('layout.main')
@section('title', __('मेरे संदेश'))
@php use App\Support\Site; @endphp

@section('main-section')
    <section class="band">
        @include('partials.account-nav')
        <h1 style="margin-bottom:20px">{{ __('मेरे संदेश') }}</h1>

        @if ($asking->isNotEmpty())
            <div class="bulletin">
                <h2>@svg('heroicon-o-phone', 'ico') {{ __('आपका नंबर माँगने वाले सदस्य') }}</h2>
                @foreach ($asking as $link)
                    <div class="ask">
                        <a href="{{ url("account/members/{$link->member_id}") }}"><b>{{ $link->member->full_name }}</b></a>
                        <form action="{{ url("account/number-requests/{$link->id}") }}" method="POST">@csrf
                            <button class="btn small" name="answer" value="yes">{{ __('नंबर दिखाएँ') }}</button>
                            <button class="btn ghost small" name="answer" value="no">{{ __('नहीं') }}</button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif

        @php $shown = $messages->filter(function ($message) use ($people) { return $people->has($message->from_id) || $people->has($message->to_id); }); @endphp
        @if ($shown->isNotEmpty())
            <div class="threads ringed">
                @foreach ($shown as $message)
                    @php $person = $people[$message->from_id] ?? $people[$message->to_id]; $new = $unread[$person->id] ?? 0; @endphp
                    <a href="{{ url("account/messages/{$person->id}#end") }}" @class(['new' => $new])>
                        @include('partials.person-line')
                        <span><b>{{ $person->full_name }}</b> <small>{{ $message->created_at->locale(app()->getLocale())->diffForHumans() }}</small><br>{{ $message->to_id === $person->id ? __('आप').': ' : '' }}{{ str($message->body)->squish()->limit(90) }}</span>
                        @if ($new)<span class="count">{{ $new }}</span>@endif
                    </a>
                @endforeach
            </div>
        @else
            @include('partials.empty', ['icon' => 'heroicon-o-chat-bubble-left-right', 'heading' => __('अभी कोई संदेश नहीं है'), 'text' => __('किसी सदस्य को चुनकर पहला संदेश भेजें।'), 'link' => 'account/members', 'label' => __('सदस्य देखें')])
        @endif

        <div class="lists">
            @if ($received->isNotEmpty())
                <div><h2>{{ __('आपको मिले नंबर') }}</h2>
                    @foreach ($received as $link)<p><a href="{{ url("account/members/{$link->other_id}") }}">{{ $link->other->full_name }}</a> <a href="tel:+91{{ $link->other->mobile }}">{{ $link->other->mobile }}</a></p>@endforeach
                </div>
            @endif
            @if ($allowed->isNotEmpty())
                <div><h2>{{ __('ये आपका नंबर देख सकते हैं') }}</h2>
                    @foreach ($allowed as $link)
                        <form action="{{ url("account/number-requests/{$link->id}") }}" method="POST">@csrf<a href="{{ url("account/members/{$link->member_id}") }}">{{ $link->member->full_name }}</a> <button class="act" name="answer" value="no">{{ __('अनुमति हटाएँ') }}</button></form>
                    @endforeach
                </div>
            @endif
            @if ($followers->isNotEmpty())
                <div><h2>{{ __('आपको फ़ॉलो करने वाले') }}</h2>
                    @foreach ($followers as $link)<p><a href="{{ url("account/members/{$link->member_id}") }}">{{ $link->member->full_name }}</a></p>@endforeach
                </div>
            @endif
            @if ($blocked->isNotEmpty())
                <div><h2>{{ __('ब्लॉक किए गए सदस्य') }}</h2>
                    @foreach ($blocked as $link)
                        <form action="{{ url("account/members/{$link->other_id}/block") }}" method="POST">@csrf{{ $link->other->full_name }} <button class="act" type="submit">{{ __('ब्लॉक हटाएँ') }}</button></form>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection

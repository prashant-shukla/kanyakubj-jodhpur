@extends('layout.main')
@section('title', $person->full_name)
@php use App\Support\Site; @endphp

@section('main-section')
    <section class="band">
        @include('partials.account-nav')
        <div class="talk">
            <div class="talk-head ringed">
                <a class="link" href="{{ url('account/messages') }}" aria-label="{{ __('सभी संदेश') }}">@svg('heroicon-o-arrow-left', 'ico')</a>
                @include('partials.person-line')
                <h1><a href="{{ url("account/members/{$person->id}") }}">{{ $person->full_name }}</a></h1>
                <form action="{{ url("account/members/{$person->id}/block") }}" method="POST" @unless ($blocking) onsubmit="return confirm(@js(__('इस सदस्य को ब्लॉक करें? वे आपको संदेश या अनुरोध नहीं भेज सकेंगे।')))" @endunless>@csrf<button class="act" type="submit">@svg('heroicon-o-no-symbol', 'ico') {{ $blocking ? __('ब्लॉक हटाएँ') : __('ब्लॉक करें') }}</button></form>
            </div>
            <div class="bubbles">
                @forelse ($messages as $message)
                    @php $mine = $message->from_id === $me->id; $at = $message->created_at->copy()->setTimezone(config('samaj.timezone')); @endphp
                    <div @class(['bubble', 'mine' => $mine])><span class="sr">{{ $mine ? __('आप') : $person->full_name }}: </span>{!! nl2br(e($message->body)) !!}<small>{{ Site::date($at) }}, {{ Site::time($at->format('H:i')) }}{{ $mine && $message->read_at ? ' · '.__('पढ़ा गया') : '' }}</small></div>
                @empty
                    <p>{{ __('अभी कोई संदेश नहीं है') }}</p>
                @endforelse
                <span id="end"></span>
            </div>
            @if ($open)
                <form class="form" action="{{ url("account/messages/{$person->id}") }}" method="POST">
                    @csrf
                    <div class="full">
                        <label for="body">{{ __('आपका संदेश') }}</label>
                        <textarea id="body" name="body" rows="3" maxlength="2000" required style="min-height:84px">{{ old('body', $draft) }}</textarea>
                        @error('body')<p class="err">{{ $message }}</p>@enderror
                    </div>
                    <div class="full"><button class="btn" type="submit">@svg('heroicon-o-paper-airplane', 'ico') {{ __('भेजें') }}</button></div>
                </form>
            @else
                <p class="notice wait">{{ $blocking ? __('आपने इस सदस्य को ब्लॉक किया है।') : __('इस सदस्य को संदेश नहीं भेजा जा सकता।') }}</p>
            @endif
        </div>
    </section>
@endsection

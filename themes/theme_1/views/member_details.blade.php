@extends('layout.main')
@section('title', 'सदस्य सूची')
@php use App\Support\Site; use App\Models\Member; @endphp

@section('main-section')
    @include('partials.title', ['heading' => 'सदस्य सूची', 'lead' => 'समाज के पंजीकृत परिवार।', 'image' => 'gathering'])

    <section class="band">
        <form class="filter" action="{{ url('members-details') }}" style="margin-bottom:28px" role="search">
            <label class="sr" for="q">नाम से खोजें</label>
            <input class="select" id="q" type="search" name="q" value="{{ $search }}" placeholder="नाम से खोजें">
            <label class="sr" for="gotra">गोत्र</label>
            <select class="select" id="gotra" name="gotra">
                <option value="">सभी गोत्र</option>
                @foreach (Member::GOTRAS as $key => $label)
                    <option value="{{ $key }}" @selected($gotra === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="btn" type="submit">खोजें</button>
            @if ($search !== '' || $gotra !== '')<a class="link" href="{{ url('members-details') }}">सभी देखें</a>@endif
        </form>

        @if ($members->isNotEmpty())
            <div class="dir">
                @foreach ($members as $member)
                    <a href="{{ url("members-detail/{$member->id}") }}">
                        @if ($member->avatar)
                            <img src="{{ Site::media($member->avatar) }}" alt="" loading="lazy">
                        @else
                            <span class="avatar" aria-hidden="true">{{ grapheme_substr($member->first_name, 0, 1) }}</span>
                        @endif
                        <span><b>{{ $member->full_name }}</b><br><small>{{ collect([$member->gotra_label, $member->occupation])->filter()->implode(' · ') }}</small></span>
                    </a>
                @endforeach
            </div>
            @if ($members->hasPages())
                <nav class="pager" aria-label="पृष्ठ">
                    @if ($members->previousPageUrl())<a class="btn ghost" href="{{ $members->previousPageUrl() }}">पिछला</a>@else<span></span>@endif
                    <span>पृष्ठ {{ $members->currentPage() }} / {{ $members->lastPage() }}</span>
                    @if ($members->nextPageUrl())<a class="btn ghost" href="{{ $members->nextPageUrl() }}">अगला</a>@else<span></span>@endif
                </nav>
            @endif
        @elseif ($search !== '' || $gotra !== '')
            @include('partials.empty', ['icon' => 'heroicon-o-magnifying-glass', 'heading' => 'इस खोज से कोई सदस्य नहीं मिला', 'text' => 'नाम की वर्तनी बदलकर या दूसरा गोत्र चुनकर देखें।'])
        @else
            @include('partials.empty', ['icon' => 'heroicon-o-users', 'heading' => 'अभी कोई सदस्य सूची में नहीं है', 'text' => 'अपने परिवार का पंजीकरण करें।', 'link' => 'register', 'label' => 'सदस्य बनें'])
        @endif
    </section>
@endsection

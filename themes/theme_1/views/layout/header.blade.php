@php
    use App\Support\Site;
    $links = [
        '/' => 'मुखपृष्ठ',
        'about' => 'परिचय',
        'events' => 'कार्यक्रम',
        'festivals' => 'व्रत-त्योहार',
        'members' => 'कार्यकारिणी',
        'gallery' => 'गैलरी',
        'achievers' => 'गौरव पल',
        'tribute' => 'श्रद्धांजलि',
        'download' => 'डाउनलोड',
        'contact' => 'संपर्क',
    ];
@endphp
<div class="topbar">
    <div class="in">
        <div class="contact">
            <a href="tel:+91{{ Site::phones()[0] }}">@svg('heroicon-o-phone', 'ico') {{ Site::phones()[0] }}</a>
            <a href="mailto:{{ Site::email() }}">@svg('heroicon-o-envelope', 'ico') {{ Site::email() }}</a>
        </div>
        <span class="reg">रजि. नं. 01 / 93, जोधपुर</span>
        @if (setting('localization.multi_language'))
            <div id="google_translate_element"></div>
        @endif
    </div>
</div>
<header class="site-header {{ setting('theme.layout_options') === 'static' ? '' : 'sticky-top' }}">
    <div class="in">
        <a class="brand" href="{{ url('/') }}">
            <img src="{{ Site::logo() }}" alt="" width="58" height="58">
            <span>{{ setting('community.name') ?: config('samaj.short_name') }}<small>{{ setting('community.slogan') ?: 'जोधपुर, राजस्थान' }}</small></span>
        </a>
        <button class="menu-btn" type="button" aria-expanded="false" aria-controls="nav">
            @svg('heroicon-o-bars-3', 'ico')<span class="sr">मेनू</span>
        </button>
        <nav class="nav" id="nav" aria-label="मुख्य मेनू">
            <ul>
                @foreach ($links as $path => $label)
                    <li><a href="{{ url($path) }}" @if (request()->is($path, "$path/*")) aria-current="page" @endif>{{ $label }}</a></li>
                @endforeach
            </ul>
            <div class="actions">
                <button class="btn small ghost" type="button" data-open="donate">दान करें</button>
                <a class="btn small" href="{{ url('register') }}">सदस्य बनें</a>
            </div>
        </nav>
    </div>
</header>

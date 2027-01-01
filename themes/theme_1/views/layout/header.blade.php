@php
    use App\Support\Site;
    $links = [
        '/' => __('मुखपृष्ठ'),
        'about' => __('परिचय'),
        'events' => __('कार्यक्रम'),
        'festivals' => __('व्रत-त्योहार'),
        'members' => __('कार्यकारिणी'),
        'members-details' => __('सदस्य'),
        'business' => __('व्यापार'),
        'gallery' => __('गैलरी'),
        'achievers' => __('गौरव पल'),
        'tribute' => __('श्रद्धांजलि'),
        'download' => __('डाउनलोड'),
        'contact' => __('संपर्क'),
    ];
@endphp
<div class="topbar">
    <div class="in">
        <div class="contact">
            <a href="tel:+91{{ Site::phones()[0] }}">@svg('heroicon-o-phone', 'ico') {{ Site::phones()[0] }}</a>
            <a href="mailto:{{ Site::email() }}">@svg('heroicon-o-envelope', 'ico') {{ Site::email() }}</a>
        </div>
        <span class="reg">{{ __('रजि. नं. 01 / 93, जोधपुर') }}</span>
        <div class="tools">
            @if (setting('localization.multi_language'))
                <div id="google_translate_element"></div>
            @endif
            @php $other = app()->isLocale('en') ? 'hi' : 'en'; @endphp
            <a class="lang" href="{{ request()->fullUrlWithQuery(['lang' => $other]) }}" lang="{{ $other }}" hreflang="{{ $other }}" translate="no">@svg('heroicon-o-language', 'ico') {{ $other === 'en' ? 'English' : 'हिन्दी' }}</a>
            @php $loggedIn = auth('member')->check(); @endphp
            <a class="lang account" href="{{ url($loggedIn ? 'account' : 'login') }}">@svg('heroicon-o-user-circle', 'ico') {{ $loggedIn ? __('मेरा खाता') : __('लॉगिन') }}</a>
            <div class="text-size" role="group" aria-label="{{ __('अक्षरों का आकार') }}" translate="no">
                <button type="button" data-text-step="-1" aria-label="{{ __('अक्षर छोटे करें') }}">A−</button>
                <button type="button" data-text-step="1" aria-label="{{ __('अक्षर बड़े करें') }}">A+</button>
                <span class="sr" role="status"></span>
            </div>
            <button class="theme-btn" type="button" data-theme-toggle aria-pressed="false">
                @svg('heroicon-o-moon', 'ico moon-ico')@svg('heroicon-o-sun', 'ico sun-ico')<span class="sr">{{ __('डार्क मोड') }}</span>
            </button>
        </div>
    </div>
</div>
<header class="site-header {{ setting('theme.layout_options') === 'static' ? '' : 'sticky-top' }}">
    <div class="in">
        <a class="brand" href="{{ url('/') }}">
            <img src="{{ Site::logo() }}" alt="" width="58" height="58">
            <span>{{ __(setting('community.name') ?: config('samaj.short_name')) }}<small>{{ setting('community.slogan') ?: __('जोधपुर, राजस्थान') }}</small></span>
        </a>
        <button class="menu-btn" type="button" aria-expanded="false" aria-controls="nav">
            @svg('heroicon-o-bars-3', 'ico')<span class="sr">{{ __('मेनू') }}</span>
        </button>
        <nav class="nav" id="nav" aria-label="{{ __('मुख्य मेनू') }}">
            <ul>
                @foreach ($links as $path => $label)
                    <li><a href="{{ url($path) }}" @if (request()->is($path, "$path/*")) aria-current="page" @endif>{{ $label }}</a></li>
                @endforeach
                <li class="phone-only"><a href="{{ url($loggedIn ? 'account' : 'login') }}" @if (request()->is('account*', 'login')) aria-current="page" @endif>{{ $loggedIn ? __('मेरा खाता') : __('सदस्य लॉगिन') }}</a></li>
            </ul>
            <div class="actions">
                <button class="btn small ghost" type="button" data-open="donate">{{ __('दान करें') }}</button>
                <a class="btn small" href="{{ url('register') }}">{{ __('सदस्य बनें') }}</a>
            </div>
        </nav>
    </div>
</header>

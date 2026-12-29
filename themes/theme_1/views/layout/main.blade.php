@php
    use App\Support\Site;
    $primary = Site::color('primary');
    $secondary = Site::color('secondary');
    $pageTitle = trim($__env->yieldContent('title'));
    $siteTitle = setting('seo.meta_title') ?: Site::name();
    $buttonStyle = in_array(setting('theme.button_styles'), ['button1', 'button2', 'button3', 'button4']) ? setting('theme.button_styles') : 'button1';
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle ? "$pageTitle | $siteTitle" : $siteTitle }}</title>
    <meta name="description" content="{{ setting('seo.meta_description') ?: __('कान्यकुब्ज ब्राह्मण समाज, जोधपुर: कार्यक्रम, कार्यकारिणी, सदस्यता, गैलरी और समाज की जानकारी।') }}">
    @if (is_array(setting('seo.keywords')) && setting('seo.keywords'))
        <meta name="keywords" content="{{ implode(', ', setting('seo.keywords')) }}">
    @endif
    <meta property="og:title" content="{{ $pageTitle ?: $siteTitle }}">
    <meta property="og:site_name" content="{{ Site::name() }}">
    <meta property="og:image" content="{{ Site::logo() }}">
    <meta name="theme-color" content="{{ $primary }}">
    <link rel="alternate" hreflang="hi" href="{{ request()->fullUrlWithQuery(['lang' => 'hi']) }}">
    <link rel="alternate" hreflang="en" href="{{ request()->fullUrlWithQuery(['lang' => 'en']) }}">
    {{-- Before the first paint, so a dark page never flashes white and resized text does not jump. The admin panel uses the same saved choice. --}}
    <script>
        (() => {
            let saved = null, size = 100;
            try { saved = localStorage.getItem('theme'); size = Number(localStorage.getItem('text-size')) || 100; } catch { /* storage blocked: follow the device */ }
            const dark = saved === 'dark' || (saved !== 'light' && matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', dark);
            if (size >= 90 && size <= 140) {
                document.documentElement.style.fontSize = size === 100 ? '' : size + '%';
                document.documentElement.classList.toggle('text-big', size > 100);
            }
        })();
    </script>
    <link rel="icon" href="{{ Site::favicon() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Mukta:wght@400;500;600;700&family=Tiro+Devanagari+Hindi&display=swap" rel="stylesheet">
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('theme_1/css/style.css') }}?v={{ filemtime(public_path('theme_1/css/style.css')) }}">
    <style>
        :root {
            --primary: {{ $primary }};
            --secondary: {{ $secondary }};
            --on-primary: {{ Site::textOn($primary) }};
            --on-secondary: {{ Site::textOn($secondary) }};
        }
    </style>
</head>

<body class="style-{{ $buttonStyle }}">
    <a class="skip" href="#main">{{ __('मुख्य सामग्री पर जाएँ') }}</a>
    {{-- The jharokha arch used to frame the hero and portraits --}}
    <svg width="0" height="0" style="position:absolute" aria-hidden="true">
        <clipPath id="jharokha" clipPathUnits="objectBoundingBox">
            <path d="M0 1V.36C0 .3.03.26.08.255C.07.185.12.14.19.145C.19.085.26.05.34.065C.38.035.46.03.5 0C.54.03.62.035.66.065C.74.05.81.085.81.145C.88.14.93.185.92.255C.97.26 1 .3 1 .36V1Z" />
        </clipPath>
    </svg>

    @include('layout.header')

    <main id="main">
        @yield('main-section')
    </main>

    @include('layout.footer')

    <script src="{{ asset('theme_1/site.js') }}?v={{ filemtime(public_path('theme_1/site.js')) }}" defer></script>
    @stack('scripts')
    @if (config('samaj.chatbot_id'))
        <script src="https://getnexachat.com/widget.js" data-bot="{{ config('samaj.chatbot_id') }}" data-lang="{{ app()->getLocale() }}" defer></script>
    @endif
    @if (setting('localization.multi_language'))
        @php $language = setting('localization.default_language') ?: 'hi'; @endphp
        <script>
            function googleTranslateElementInit() {
                new google.translate.TranslateElement({
                    pageLanguage: @json(app()->getLocale()),
                    includedLanguages: 'gu,ta,te,bn,kn,ml,mr,pa,or',
                    layout: google.translate.TranslateElement.InlineLayout.SIMPLE,
                    autoDisplay: false
                }, 'google_translate_element');
            }
            @if (! in_array($language, App\Http\Middleware\SetSiteLocale::LOCALES))
                // First visit: start in the language chosen in the admin settings
                if (!/(^|; )googtrans=/.test(document.cookie)) {
                    document.cookie = 'googtrans=/{{ app()->getLocale() }}/' + @json($language) + ';path=/;max-age=86400';
                }
            @endif
        </script>
        <script src="https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit" async></script>
    @endif
</body>

</html>

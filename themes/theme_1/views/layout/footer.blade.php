@php
    use App\Support\Site;
    $socials = array_filter(['facebook' => Site::social('facebook'), 'instagram' => Site::social('instagram'), 'twitter' => Site::social('twitter'), 'youtube' => Site::social('youtube')]);
@endphp
<footer class="foot">
    <div class="band">
        <div class="cols">
            <div>
                <img src="{{ Site::logo() }}" alt="" width="84" height="84" loading="lazy">
                <h2>{{ Site::name() }}</h2>
                <p>हमारा समुदाय हमारी हर गतिविधि का केंद्र है। हमारे साथ जुड़ें और सार्थक संबंध बनाने, ज्ञान साझा करने और एक-दूसरे को आगे बढ़ाने में शामिल हों।</p>
            </div>
            <div>
                <h2>महत्वपूर्ण लिंक</h2>
                <ul class="links">
                    @foreach (['/' => 'मुखपृष्ठ', 'about' => 'परिचय', 'events' => 'कार्यक्रम', 'festivals' => 'व्रत-त्योहार', 'members' => 'कार्यकारिणी', 'members-details' => 'सदस्य सूची', 'gallery' => 'गैलरी', 'achievers' => 'गौरव पल', 'tribute' => 'श्रद्धांजलि', 'download' => 'डाउनलोड', 'contact' => 'संपर्क'] as $path => $label)
                        <li><a href="{{ url($path) }}">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <h2>हमसे संपर्क करें</h2>
                <ul class="tel">
                    @foreach (Site::phones() as $phone)
                        <li><a href="tel:+91{{ $phone }}">{{ $phone }}</a></li>
                    @endforeach
                </ul>
                <p class="mail"><a href="mailto:{{ Site::email() }}">{{ Site::email() }}</a></p>
                @if (Site::address())<p>{{ Site::address() }}</p>@endif
            </div>
        </div>
        <div class="end">
            <p>© {{ Site::now()->year }} {{ Site::name() }}</p>
            @if ($socials)
                <div class="social">
                    @foreach ($socials as $name => $url)
                        <a href="{{ $url }}" target="_blank" rel="noopener">@include('partials.brand', ['name' => $name])<span class="sr">{{ ucfirst($name) }}</span></a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</footer>

@if ($whatsapp = Site::social('whatsapp'))
    <a class="wa" href="{{ $whatsapp }}" target="_blank" rel="noopener">@include('partials.brand', ['name' => 'whatsapp'])<span class="sr">WhatsApp पर बात करें</span></a>
@endif

<dialog id="donate" aria-labelledby="donate-title">
    <div class="bar">
        <h3 id="donate-title">आपके समर्थन के लिए धन्यवाद</h3>
        <button class="x" type="button" data-close>@svg('heroicon-o-x-mark', 'ico')<span class="sr">बंद करें</span></button>
    </div>
    <div class="body bank">
        @if (setting('community.donation_text'))<p>{{ setting('community.donation_text') }}</p>@endif
        @include('partials.bank')
    </div>
</dialog>

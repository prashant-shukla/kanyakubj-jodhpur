@extends('layout.main')
@section('title', __('विवाह प्रोफ़ाइल'))
@php use App\Models\MatchProfile; use App\Models\Member; use Illuminate\Support\Arr; @endphp

@section('main-section')
    <section class="band">
        @include('partials.account-nav')
        <p style="margin-bottom:16px"><a class="link" href="{{ url('account/matrimonial/mine') }}">@svg('heroicon-o-arrow-left', 'ico') {{ __('मेरी प्रोफ़ाइल और रुचियाँ') }}</a></p>
        <h1>{{ $profile->exists ? __('प्रोफ़ाइल बदलें') : __('नई विवाह प्रोफ़ाइल') }}</h1>
        <p style="margin-top:8px">{{ __('समिति की स्वीकृति के बाद यह केवल सशुल्क सदस्यों को दिखेगी। उपनाम, जन्म विवरण और मोबाइल नंबर तभी दिखेंगे जब दोनों परिवार रुचि स्वीकार करें।') }}</p>
        @if ($errors->any())<p class="notice bad" role="alert" style="margin-top:18px">{{ __('कृपया नीचे बताई गई गलतियाँ ठीक करें।') }}</p>@endif
        <form class="form login-card match-form" action="{{ url($profile->exists ? "account/matrimonial/{$profile->id}/edit" : 'account/matrimonial/new') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <h2 class="full">{{ __('उम्मीदवार') }}</h2>
            @include('partials.match-field', ['name' => 'relation', 'label' => __('आपसे रिश्ता'), 'options' => MatchProfile::RELATIONS, 'required' => true])
            @include('partials.match-field', ['name' => 'gender', 'label' => __('वर या वधू'), 'options' => MatchProfile::GENDERS, 'required' => true])
            @include('partials.match-field', ['name' => 'first_name', 'label' => __('पहला नाम'), 'required' => true])
            @include('partials.match-field', ['name' => 'last_name', 'label' => __('उपनाम'), 'required' => true])
            @include('partials.match-field', ['name' => 'dob', 'label' => __('जन्मतिथि'), 'type' => 'date', 'required' => true, 'help' => __('दूसरों को केवल आयु दिखेगी।')])
            @include('partials.match-field', ['name' => 'birth_time', 'label' => __('जन्म समय'), 'type' => 'time'])
            @include('partials.match-field', ['name' => 'birth_place', 'label' => __('जन्म स्थान')])
            @include('partials.match-field', ['name' => 'height', 'label' => __('कद'), 'options' => MatchProfile::heights()])
            @include('partials.match-field', ['name' => 'marital_status', 'label' => __('वैवाहिक स्थिति'), 'options' => MatchProfile::MARITAL, 'required' => true])
            @include('partials.match-field', ['name' => 'gotra', 'label' => __('गोत्र'), 'options' => Member::GOTRAS, 'required' => true])
            <div class="full" id="kundali">
                <button class="btn ghost small" type="button" id="find-star" data-url="{{ url('account/matrimonial/star') }}" data-need="{{ __('पहले जन्मतिथि और जन्म समय भरें।') }}" data-done="{{ __('राशि और नक्षत्र भर दिए गए हैं। कुंडली हो तो मिला लें।') }}" data-unsure="{{ __('भर दिया गया है, पर जन्म राशि या नक्षत्र बदलने के समय के बहुत पास है। कुंडली से ज़रूर मिलाएँ।') }}" data-failed="{{ __('अभी नहीं निकल सका। कृपया स्वयं चुनें।') }}">@svg('heroicon-o-sparkles', 'ico') {{ __('जन्म समय से राशि और नक्षत्र निकालें') }}</button>
                <small style="display:block;margin-top:6px">{{ __('केवल भारत में हुए जन्म के लिए। इनसे 36 गुणों का मिलान होता है।') }}</small>
                <p id="star-note" role="status" style="margin:6px 0 0"></p>
            </div>
            @include('partials.match-field', ['name' => 'rashi', 'label' => __('जन्म राशि'), 'options' => MatchProfile::RASHI])
            @include('partials.match-field', ['name' => 'nakshatra', 'label' => __('नक्षत्र'), 'options' => MatchProfile::NAKSHATRA])
            @include('partials.match-field', ['name' => 'manglik', 'label' => __('मांगलिक'), 'options' => MatchProfile::MANGLIK])
            @include('partials.match-field', ['name' => 'city', 'label' => __('शहर'), 'required' => true])
            @include('partials.match-field', ['name' => 'native_place', 'label' => __('मूल निवास')])
            @include('partials.match-field', ['name' => 'diet', 'label' => __('खान-पान'), 'options' => MatchProfile::DIET])
            @include('partials.match-field', ['name' => 'habits', 'label' => __('धूम्रपान या शराब'), 'options' => MatchProfile::HABITS])
            <h2 class="full">{{ __('शिक्षा और परिवार') }}</h2>
            @include('partials.match-field', ['name' => 'education', 'label' => __('शिक्षा'), 'required' => true, 'help' => __('जैसे: B.Tech, कंप्यूटर साइंस')])
            @include('partials.match-field', ['name' => 'education_level', 'label' => __('शिक्षा का स्तर'), 'options' => MatchProfile::EDUCATION])
            @include('partials.match-field', ['name' => 'occupation', 'label' => __('व्यवसाय'), 'required' => true])
            @include('partials.match-field', ['name' => 'work_type', 'label' => __('काम का प्रकार'), 'options' => MatchProfile::WORK])
            @include('partials.match-field', ['name' => 'income', 'label' => __('वार्षिक आय')])
            @include('partials.match-field', ['name' => 'father_occupation', 'label' => __('पिता का व्यवसाय')])
            @include('partials.match-field', ['name' => 'mother_occupation', 'label' => __('माता का व्यवसाय')])
            @include('partials.match-field', ['name' => 'siblings', 'label' => __('भाई-बहन'), 'help' => __('जैसे: 1 बड़ा भाई (विवाहित), 1 छोटी बहन')])
            @include('partials.match-field', ['name' => 'about', 'label' => __('उम्मीदवार के बारे में'), 'type' => 'textarea', 'class' => 'full'])
            @include('partials.match-field', ['name' => 'family', 'label' => __('परिवार के बारे में'), 'type' => 'textarea', 'class' => 'full'])
            <h2 class="full" id="partner">{{ __('जीवनसाथी की पसंद') }}</h2>
            <p class="full" style="margin:0">{{ __('इनसे सबसे मेल खाती प्रोफ़ाइल पहले दिखती हैं। जो ज़रूरी न हो, उसे खाली छोड़ें।') }}</p>
            @include('partials.match-field', ['name' => 'pref_age_min', 'label' => __('आयु, कम से कम'), 'type' => 'number', 'attrs' => 'min=18 max=80'])
            @include('partials.match-field', ['name' => 'pref_age_max', 'label' => __('आयु, अधिक से अधिक'), 'type' => 'number', 'attrs' => 'min=18 max=80'])
            @include('partials.match-field', ['name' => 'pref_height_min', 'label' => __('कद, कम से कम'), 'options' => MatchProfile::heights(), 'empty' => __('कोई भी')])
            @include('partials.match-field', ['name' => 'pref_height_max', 'label' => __('कद, अधिक से अधिक'), 'options' => MatchProfile::heights(), 'empty' => __('कोई भी')])
            @include('partials.match-field', ['name' => 'pref_education', 'label' => __('कम से कम शिक्षा'), 'options' => MatchProfile::EDUCATION, 'empty' => __('कोई भी')])
            @include('partials.match-field', ['name' => 'pref_marital', 'label' => __('वैवाहिक स्थिति'), 'options' => MatchProfile::MARITAL, 'empty' => __('कोई भी')])
            @include('partials.match-field', ['name' => 'pref_manglik', 'label' => __('मांगलिक'), 'options' => Arr::only(MatchProfile::MANGLIK, ['no', 'yes']), 'empty' => __('कोई भी')])
            @include('partials.match-field', ['name' => 'pref_diet', 'label' => __('खान-पान'), 'options' => MatchProfile::DIET, 'empty' => __('कोई भी')])
            @include('partials.match-field', ['name' => 'pref_city', 'label' => __('शहर'), 'class' => 'full', 'help' => __('एक से अधिक शहर हों तो अल्पविराम (,) लगाएँ।')])
            @include('partials.match-field', ['name' => 'expectations', 'label' => __('और कुछ जो आप चाहते हैं'), 'type' => 'textarea', 'class' => 'full'])
            <h2 class="full">{{ __('फ़ोटो') }}</h2>
            <div class="full">
                @if ($profile->photo)<img class="match-thumb" src="{{ url("matrimonial-photo/{$profile->id}") }}?v={{ substr(md5($profile->photo), 0, 8) }}" alt="{{ __('अभी की फ़ोटो') }}">@endif
                <label for="photo">{{ $profile->photo ? __('नई फ़ोटो चुनें') : __('फ़ोटो चुनें') }} <span class="opt">{{ __('(वैकल्पिक)') }}</span></label>
                <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
                <small>{{ __('JPG, PNG या WebP, अधिकतम 8 MB') }}</small>
                @error('photo')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div class="full">
                @if ($extra = array_slice(array_keys($profile->photos()), $profile->photo ? 1 : 0))
                    <div class="thumbs">@foreach ($extra as $key)<label><img src="{{ url("matrimonial-photo/{$profile->id}/$key") }}" alt="{{ __('फ़ोटो :number', ['number' => $loop->iteration + 1]) }}"><span><input type="checkbox" name="remove_more[]" value="{{ $key }}"> {{ __('हटाएँ') }}</span></label>@endforeach</div>
                @endif
                <label for="more">{{ __('और फ़ोटो') }} <span class="opt">{{ __('(वैकल्पिक)') }}</span></label>
                <input id="more" name="more[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
                <small>{{ __('अधिकतम :count, जैसे पूरी लंबाई की या परिवार के साथ', ['count' => MatchProfile::MORE_PHOTOS]) }}</small>
                @foreach ([...$errors->get('more'), ...Arr::flatten($errors->get('more.*'))] as $text)<p class="err">{{ $text }}</p>@endforeach
            </div>
            <div class="full checks">
                @if ($profile->photo)<label><input type="checkbox" name="remove_photo" value="1"> {{ __('फ़ोटो हटाएँ') }}</label>@endif
                <label><input type="checkbox" name="hide_photo" value="1" @checked($errors->any() ? old('hide_photo') : $profile->hide_photo)> {{ __('फ़ोटो केवल रुचि स्वीकार होने के बाद दिखाएँ') }}</label>
                <label><input type="checkbox" name="consent" value="1" required @checked(old('consent'))> {{ __('उम्मीदवार ने यह जानकारी और फ़ोटो देने की सहमति दी है।') }}</label>
                @error('consent')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div class="full"><button class="btn" type="submit">{{ __('स्वीकृति के लिए भेजें') }}</button></div>
        </form>
    </section>
    {{-- Phone photos are made smaller before sending, so that several fit in one upload. The server checks them again. --}}
    <script>
        document.querySelectorAll('.match-form input[type=file]').forEach((input) => input.addEventListener('change', async () => {
            const button = input.form.querySelector('[type=submit]');
            button.disabled = true;
            try {
                const files = new DataTransfer();
                for (const file of input.files) {
                    const image = await createImageBitmap(file), scale = Math.min(1, 1600 / Math.max(image.width, image.height));
                    const canvas = Object.assign(document.createElement('canvas'), { width: image.width * scale, height: image.height * scale });
                    const pen = canvas.getContext('2d');
                    pen.fillStyle = '#fff';
                    pen.fillRect(0, 0, canvas.width, canvas.height);
                    pen.drawImage(image, 0, 0, canvas.width, canvas.height);
                    const blob = await new Promise((done) => canvas.toBlob(done, 'image/jpeg', .88));
                    files.items.add(blob && blob.size < file.size ? new File([blob], 'photo.jpg', { type: 'image/jpeg' }) : file);
                }
                input.files = files.files;
            } catch (e) { /* the original files are sent */ }
            button.disabled = false;
        }));
        document.getElementById('find-star').addEventListener('click', async ({ currentTarget: button }) => {
            const form = button.form, note = document.getElementById('star-note'), field = (name) => form.elements[name];
            if (!field('dob').value || !field('birth_time').value) { note.textContent = button.dataset.need; return; }
            button.disabled = true;
            try {
                const body = new FormData();
                for (const name of ['_token', 'dob', 'birth_time']) body.append(name, field(name).value.slice(0, name === 'birth_time' ? 5 : undefined));
                const reply = await fetch(button.dataset.url, { method: 'POST', body, headers: { Accept: 'application/json' } });
                if (!reply.ok) throw new Error(reply.status);
                const found = await reply.json();
                field('rashi').value = found.rashi;
                field('nakshatra').value = found.nakshatra;
                note.textContent = found.unsure ? button.dataset.unsure : button.dataset.done;
            } catch (e) { note.textContent = button.dataset.failed; }
            button.disabled = false;
        });
    </script>
@endsection

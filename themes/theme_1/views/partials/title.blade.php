{{-- Inner page heading: heading, lead (optional), image (file in public/theme_1/img) --}}
<section class="title">
    <div class="band">
        <h1>{{ $heading }}</h1>
        @isset($lead)<p>{{ $lead }}</p>@endisset
    </div>
    <img class="pic" src="{{ asset("theme_1/img/$image.webp") }}" alt="">
</section>

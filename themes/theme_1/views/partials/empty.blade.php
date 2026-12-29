<div class="empty">
    @svg($icon ?? 'heroicon-o-inbox', 'ico')
    <h3>{{ $heading }}</h3>
    @isset($text)<p>{{ $text }}</p>@endisset
    @isset($link)<a class="btn" href="{{ url($link) }}">{{ $label }}</a>@endisset
</div>

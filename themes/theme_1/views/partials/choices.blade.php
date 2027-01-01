{{-- A row of links for picking one tenure or year. Needs: path, param, label, options, selected --}}
<nav class="choices" aria-label="{{ $label }}">
    @foreach ($options as $option)
        <a href="{{ url($path).'?'.http_build_query([$param => $option]) }}"{!! (string) $option === (string) $selected ? ' aria-current="page"' : '' !!}>{{ $option }}</a>
    @endforeach
</nav>

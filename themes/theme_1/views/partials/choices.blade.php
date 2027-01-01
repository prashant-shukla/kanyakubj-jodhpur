{{-- A row of tabs for picking one tenure, year or event. site.js swaps the [data-swap] section around it without a reload;
     without JavaScript these are plain links. Needs: path, param, label, options, selected --}}
<nav class="choices" aria-label="{{ $label }}">
    @foreach ($options as $option)
        <a href="{{ url($path).'?'.http_build_query([$param => $option]) }}"{!! (string) $option === (string) $selected ? ' aria-current="page"' : '' !!}>{{ $option }}</a>
    @endforeach
</nav>

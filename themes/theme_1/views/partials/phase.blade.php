{{-- Small moon for a tithi number (1-30); decorative --}}
<svg class="phase" viewBox="-11 -11 22 22" aria-hidden="true"><circle r="10" fill="var(--deep)" /><path d="{{ App\Support\Panchang::litPath(min($number * 12, 359.9), 10) }}" fill="#f6dfa6" /><circle r="10" fill="none" stroke="#f6dfa6" stroke-opacity=".5" /></svg>

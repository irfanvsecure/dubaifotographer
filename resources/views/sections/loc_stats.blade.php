{{-- loc_stats: dark strip of facts under the hero --}}
<section class="lp-stats" aria-label="Why clients book us">
    <ul class="lp-stats-list">
        @foreach ($s['items'] as $item)
            <li><strong>{{ $item['number'] }}</strong><span>{{ $item['label'] }}</span></li>
        @endforeach
    </ul>
</section>

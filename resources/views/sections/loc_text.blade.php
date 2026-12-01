{{-- loc_text: extra copy block on a location page --}}
<section class="section lp-section">
    <div class="container">
        <div class="lp-block">
            @if (! empty($s['eyebrow']))<p class="lp-eyebrow">{{ $s['eyebrow'] }}</p>@endif
            <h2 class="lp-title">{{ $s['heading'] }}</h2>
            <div class="lp-text">{!! $s['body'] !!}</div>
        </div>
    </div>
</section>

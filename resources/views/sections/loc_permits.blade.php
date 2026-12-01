{{-- loc_permits: permits and travel text beside a tall photo --}}
<section class="section section-cream lp-section">
    <div class="container lp-split lp-split-reverse">
        <figure class="lp-media lp-media-tall">
            <img src="%%BASE%%/assets/images/{{ $s['image'] }}" alt="{{ $s['alt'] }}" loading="lazy">
        </figure>
        <div class="lp-copy">
            @if (! empty($s['eyebrow']))<p class="lp-eyebrow">{{ $s['eyebrow'] }}</p>@endif
            <h2 class="lp-title">{{ $s['heading'] }}</h2>
            <div class="lp-text">
                {!! $s['body'] !!}
            </div>
            @if (! empty($s['callout']))<p class="lp-callout">@include('partials.icon', ['name' => 'check-circle']) {{ $s['callout'] }}</p>@endif
        </div>
    </div>
</section>

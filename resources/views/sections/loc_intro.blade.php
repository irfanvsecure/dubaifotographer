{{-- loc_intro: photo with a card beside the introduction --}}
<section class="section lp-section">
    <div class="container lp-split">
        <figure class="lp-media">
            <img src="%%BASE%%/assets/images/{{ $s['image'] }}" alt="{{ $s['alt'] }}">
            @if (! empty($s['card_title']))
                <figcaption class="lp-media-card">
                    <p class="lp-media-card-title">{{ $s['card_title'] }}</p>
                    <ul>
                        @foreach ($s['card_points'] as $point)
                            <li>@include('partials.icon', ['name' => 'check-circle']) {{ $point }}</li>
                        @endforeach
                    </ul>
                </figcaption>
            @endif
        </figure>
        <div class="lp-copy">
            @if (! empty($s['eyebrow']))<p class="lp-eyebrow">{{ $s['eyebrow'] }}</p>@endif
            <h2 class="lp-title">{{ $s['heading'] }}</h2>
            <div class="lp-text">
                {!! $s['body'] !!}
            </div>
            @if (! empty($s['link_text']))<a class="lp-link" href="#quote">{{ $s['link_text'] }} @include('partials.icon', ['name' => 'arrow-right'])</a>@endif
        </div>
    </div>
</section>

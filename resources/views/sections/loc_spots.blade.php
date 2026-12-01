{{-- loc_spots: popular shoot locations beside a sticky introduction --}}
<section class="section section-sand lp-section">
    <div class="container lp-spots">
        <div class="lp-spots-intro">
            @if (! empty($s['eyebrow']))<p class="lp-eyebrow">{{ $s['eyebrow'] }}</p>@endif
            <h2 class="lp-title">{{ $s['heading'] }}</h2>
            @if (! empty($s['text']))<p class="lp-lead">{{ $s['text'] }}</p>@endif
            @if (! empty($s['note']))<div class="lp-spots-note">{!! $s['note'] !!}</div>@endif
        </div>
        <ol class="lp-spot-list">
            @foreach ($s['items'] as $item)
                <li>
                    <span class="lp-spot-pin">@include('partials.icon', ['name' => 'map-marker-alt'])</span>
                    <div>
                        <h3>{{ $item['title'] }}</h3>
                        <p>{{ $item['text'] }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</section>

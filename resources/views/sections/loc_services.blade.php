{{-- loc_services: heading and a card per service, with an optional note under the cards --}}
<section class="section section-cream lp-section">
    <div class="container">
        <div class="lp-head">
            <div>
                @if (! empty($s['eyebrow']))<p class="lp-eyebrow">{{ $s['eyebrow'] }}</p>@endif
                <h2 class="lp-title">{{ $s['heading'] }}</h2>
                @if (! empty($s['text']))<p class="lp-lead">{{ $s['text'] }}</p>@endif
            </div>
            <a class="btn btn-outline" href="%%BASE%%/services">All services @include('partials.icon', ['name' => 'arrow-right'])</a>
        </div>
        <div class="lp-services">
            @foreach ($s['items'] as $item)
                @php $url = \App\Support\Sections\SectionTypes::href($item['link']); @endphp
                <article class="lp-service">
                    <a class="lp-service-image" href="{{ $url }}" tabindex="-1" aria-hidden="true"><img src="%%BASE%%/assets/images/{{ $item['image'] }}" alt="{{ $item['alt'] }}" loading="lazy"></a>
                    <div class="lp-service-body">
                        <h3><a href="{{ $url }}">{{ $item['title'] }}</a></h3>
                        <p>{{ $item['text'] }}</p>
                        <a class="lp-service-more" href="{{ $url }}" aria-label="View {{ $item['title'] }}">View service @include('partials.icon', ['name' => 'arrow-right'])</a>
                    </div>
                </article>
            @endforeach
        </div>
        @if (! empty($s['note']))<div class="lp-text lp-note">{!! $s['note'] !!}</div>@endif
    </div>
</section>

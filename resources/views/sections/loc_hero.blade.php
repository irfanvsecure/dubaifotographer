{{-- loc_hero: location page hero: the page H1 (pages.h1), intro, buttons, trust points and the quote form --}}
@php
    $contact = \App\Models\Setting::get('contact', []) + ['phone' => '+971 52 294 6276', 'phone_link' => '+971522946276'];
@endphp
<section class="lp-hero" style="background-image: url('%%BASE%%/assets/images/{{ $s['image'] }}')">
    <div class="lp-hero-inner">
        <div class="lp-hero-copy">
            <p class="lp-badge">@include('partials.icon', ['name' => 'map-marker-alt']) {{ $s['eyebrow'] }}</p>
            <h1>{{ $page->h1 }}</h1>
            <p class="lp-hero-text">{{ $s['text'] }}</p>
            <div class="lp-actions">
                <a class="btn" href="#quote">Get a Free Quote @include('partials.icon', ['name' => 'arrow-right'])</a>
                <a class="btn lp-btn-ghost" href="{{ $whatsapp }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'whatsapp']) WhatsApp Us</a>
            </div>
            <ul class="lp-proof">
                @if (! empty($s['rating']))<li><span class="lp-stars" aria-hidden="true">@for ($i = 0; $i < 5; $i++)@include('partials.icon', ['name' => 'star'])@endfor</span> {{ $s['rating'] }}</li>@endif
                @foreach ($s['proof'] as $point)
                    <li>@include('partials.icon', ['name' => 'check-circle']) {{ $point }}</li>
                @endforeach
            </ul>
        </div>

        <div class="lp-quote" id="quote">
            <p class="lp-quote-title">{{ $s['form_title'] }}</p>
            <p class="lp-quote-text">{{ $s['form_text'] }}</p>
            @include('partials.quote-form', ['location' => $s['location']])
            <p class="lp-quote-note">@include('partials.icon', ['name' => 'check-circle']) No obligation · Prefer to talk? <a href="tel:{{ $contact['phone_link'] }}">{{ $contact['phone'] }}</a></p>
        </div>
    </div>
</section>

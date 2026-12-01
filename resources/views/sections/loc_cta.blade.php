{{-- loc_cta: closing call to action with quote, WhatsApp and phone buttons --}}
@php
    $contact = \App\Models\Setting::get('contact', []) + ['phone' => '+971 52 294 6276', 'phone_link' => '+971522946276'];
@endphp
<section class="section section-black lp-cta">
    <div class="container lp-cta-inner">
        <div class="lp-cta-copy">
            @if (! empty($s['eyebrow']))<p class="lp-eyebrow">{{ $s['eyebrow'] }}</p>@endif
            <h2 class="lp-title">{{ $s['heading'] }}</h2>
            <div class="lp-text">
                {!! $s['body'] !!}
            </div>
        </div>
        <div class="lp-cta-actions">
            <a class="btn" href="#quote">Get a Free Quote @include('partials.icon', ['name' => 'arrow-right'])</a>
            <a class="btn lp-btn-ghost" href="{{ $whatsapp }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'whatsapp']) WhatsApp Us</a>
            <a class="lp-cta-phone" href="tel:{{ $contact['phone_link'] }}">@include('partials.icon', ['name' => 'phone-alt']) {{ $contact['phone'] }}</a>
        </div>
    </div>
</section>

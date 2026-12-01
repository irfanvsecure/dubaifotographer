{{-- Body of a designed page: its page_sections rows in order, each drawn by resources/views/sections/<type> --}}
@php
    // service pages: every WhatsApp button uses the link set on the svc_hero section
    $whatsapp = $page->sections->firstWhere('type', 'svc_hero')?->data['whatsapp'] ?? 'https://wa.me/971522946276';
    // location pages: the studio number from the settings, with the emirate named in the message
    if ($place = $page->sections->firstWhere('type', 'loc_hero')?->data['location']) {
        $number = \App\Models\Setting::get('contact', [])['whatsapp'] ?? '971522946276';
        $whatsapp = 'https://wa.me/'.$number.'?text='.rawurlencode("Hi Dubai Fotographer, I'd like a quote for a shoot in {$place}. Date: ");
    }
@endphp
@foreach ($page->sections as $section)
    @include('sections.'.$section->type, ['s' => $section->data, 'section' => $section, 'whatsapp' => $whatsapp])
@endforeach

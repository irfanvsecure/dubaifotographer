{{-- loc_faq: light accordion; its questions also feed the page FAQPage schema (Sections\FaqSchema) --}}
<x-faq class="lp-section" :dark="false" :eyebrow="$s['eyebrow'] ?? '- FAQ'" :title="$s['heading']" :items="array_map(fn ($item) => [$item['question'], $item['answer']], $s['items'])" />

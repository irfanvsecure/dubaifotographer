{{-- loc_gallery: recent work photos that open larger on click --}}
<section class="section lp-section">
    <div class="container">
        <div class="lp-head">
            <div>
                @if (! empty($s['eyebrow']))<p class="lp-eyebrow">{{ $s['eyebrow'] }}</p>@endif
                <h2 class="lp-title">{{ $s['heading'] }}</h2>
                @if (! empty($s['text']))<p class="lp-lead">{{ $s['text'] }}</p>@endif
            </div>
            <a class="btn btn-outline" href="%%BASE%%/portfolio">View portfolio @include('partials.icon', ['name' => 'arrow-right'])</a>
        </div>
        <div class="lp-gallery" data-lightbox>
            @foreach ($s['images'] as $image)
                @php $size = @getimagesize(public_path('assets/images/'.rawurldecode($image['image']))); @endphp
                <img src="%%BASE%%/assets/images/{{ $image['image'] }}" data-full="%%BASE%%/assets/images/{{ $image['full'] ?? $image['image'] }}" @if ($size) width="{{ $size[0] }}" height="{{ $size[1] }}" @endif alt="{{ $image['alt'] }}" loading="lazy">
            @endforeach
        </div>
    </div>
</section>

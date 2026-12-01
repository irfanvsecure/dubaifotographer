{{-- loc_steps: numbered booking steps and a quote button --}}
<section class="section lp-section">
    <div class="container">
        <div class="lp-head lp-head-center">
            <div>
                @if (! empty($s['eyebrow']))<p class="lp-eyebrow">{{ $s['eyebrow'] }}</p>@endif
                <h2 class="lp-title">{{ $s['heading'] }}</h2>
            </div>
        </div>
        <ol class="lp-steps">
            @foreach ($s['steps'] as $i => $step)
                <li>
                    <span class="lp-step-number">{{ $i + 1 }}</span>
                    <h3>{{ $step['title'] }}</h3>
                    <p>{{ $step['text'] }}</p>
                </li>
            @endforeach
        </ol>
        <div class="lp-center">
            <a class="btn" href="#quote">{{ $s['button'] }} @include('partials.icon', ['name' => 'arrow-right'])</a>
        </div>
    </div>
</section>

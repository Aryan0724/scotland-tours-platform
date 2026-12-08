@props(['duration' => null, 'area' => null, 'price_label' => null, 'highlights' => []])
@php
    $decode = static fn (?string $value): string => html_entity_decode((string) $value, ENT_QUOTES, 'UTF-8');
@endphp
<section class="band" style="padding-top:40px">
    <div class="wrap stack-lg">
        <div class="facts-row"><dl>
            @if ($duration)<div><dt>Duration</dt><dd>{{ $decode($duration) }}</dd></div>@endif
            @if ($area)<div><dt>Where</dt><dd>{{ $decode($area) }}</dd></div>@endif
            @if ($price_label)<div><dt>Price</dt><dd>{{ $decode($price_label) }}</dd></div>@endif
            <div class="facts-row-action">
                <dt>Bespoke booking</dt>
                <dd class="facts-row-cta">
                    <a class="btn btn-sovereign sm" href="{{ route('site.enquiry', ['service' => 'tour']) }}">
                        <span class="label">Plan this tour</span>
                        <svg class="arrow" aria-hidden="true"><use href="#i-arrow"/></svg>
                    </a>
                </dd>
            </div>
        </dl></div>
        @if (filled($highlights))
            <ul class="ticks">@foreach ($highlights as $h)<li><svg aria-hidden="true"><use href="#i-check"/></svg>{{ $decode($h) }}</li>@endforeach</ul>
        @endif
    </div>
</section>

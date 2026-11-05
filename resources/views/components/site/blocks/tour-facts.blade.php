@props(['duration' => null, 'area' => null, 'price_label' => null, 'highlights' => []])
<section class="band" style="padding-top:40px">
    <div class="wrap stack-lg">
        <div class="facts-row"><dl>
            @if ($duration)<div><dt>Duration</dt><dd>{{ $duration }}</dd></div>@endif
            @if ($area)<div><dt>Where</dt><dd>{{ $area }}</dd></div>@endif
            @if ($price_label)<div><dt>Price</dt><dd>{{ $price_label }}</dd></div>@endif
        </dl></div>
        @if (filled($highlights))
            <ul class="ticks">@foreach ($highlights as $h)<li><svg aria-hidden="true"><use href="#i-check"/></svg>{{ $h }}</li>@endforeach</ul>
        @endif
    </div>
</section>

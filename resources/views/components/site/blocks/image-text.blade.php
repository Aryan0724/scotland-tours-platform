@props(['heading' => null, 'body' => '', 'image' => null, 'scene' => 'drivers', 'caption' => null, 'image_side' => 'left'])
<section class="band">
    <div class="wrap drivers @if ($image_side === 'right') flip @endif">
        <x-site.frame :image="$image" :scene="$scene" :caption="$caption" :alt="$heading ?? ''" />
        <div class="txt prose">
            @if ($heading)<h2>{{ $heading }}</h2>@endif
            {!! \App\Support\Site\RichText::render($body) !!}
        </div>
    </div>
</section>

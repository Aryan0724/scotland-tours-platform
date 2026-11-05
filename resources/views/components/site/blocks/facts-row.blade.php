@props(['items' => []])
<section class="band" style="padding-top:40px;padding-bottom:0">
    <div class="wrap"><div class="facts-row"><dl>
        @foreach ($items as $item)<div><dt>{{ $item['label'] ?? '' }}</dt><dd>{{ $item['value'] ?? '' }}</dd></div>@endforeach
    </dl></div></div>
</section>

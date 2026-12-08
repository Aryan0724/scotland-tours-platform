@props(['items' => []])
@php
    $decode = static fn (?string $value): string => html_entity_decode((string) $value, ENT_QUOTES, 'UTF-8');
@endphp
<section class="band" style="padding-top:40px;padding-bottom:0">
    <div class="wrap"><div class="facts-row"><dl>
        @foreach ($items as $item)<div><dt>{{ $decode($item['label'] ?? '') }}</dt><dd>{{ $decode($item['value'] ?? '') }}</dd></div>@endforeach
    </dl></div></div>
</section>

@props(['items' => []])
<section class="promise" aria-label="What you can count on">
    <div class="wrap"><ul>
        @foreach ($items as $item)
            <li><svg aria-hidden="true"><use href="#i-{{ $item['icon'] ?? 'check' }}"/></svg><div><strong>{{ $item['title'] ?? '' }}</strong>@if (filled($item['text'] ?? null))<p>{{ $item['text'] }}</p>@endif</div></li>
        @endforeach
    </ul></div>
</section>

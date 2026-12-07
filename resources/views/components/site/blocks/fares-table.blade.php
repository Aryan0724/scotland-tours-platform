@aware(['page'])
@props(['heading' => null, 'intro' => null, 'route_ids' => []])
@php
    use App\Support\Site\SiteData;
    $ids = array_map('intval', array_filter((array) $route_ids));
    if ($ids === [] && $page?->route_id) { $ids = [(int) $page->route_id]; }
    if ($ids === [] && $page?->location_id) { $ids = SiteData::routeIdsForLocation((int) $page->location_id); }
    $rows = SiteData::fareRows($ids);
    $types = SiteData::vehicleTypes();
@endphp
@if ($rows)
<section class="band" style="padding-top:0">
    <div class="wrap">
        @if ($heading || $intro)<div class="head">@if ($heading)<h2>{{ $heading }}</h2>@endif @if ($intro)<p>{{ $intro }}</p>@endif</div>@endif
        <div class="tablewrap"><table class="fares">
            <thead><tr><th scope="col">Journey</th>@foreach ($types as $type)<th scope="col">{{ $type->name }}<br><span class="th-sub">up to {{ $type->passengers }}</span></th>@endforeach<th scope="col"><span class="visually-hidden">Book</span></th></tr></thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <th scope="row">@if ($row['page_url'] && $row['page_url'] !== $page?->getUrl())<a href="{{ $row['page_url'] }}">{{ $row['label'] }}</a>@else{{ $row['label'] }}@endif
                            @if ($row['minutes'])<span class="th-sub">About {{ $row['minutes'] }} min</span>@endif</th>
                        @foreach ($types as $type)<td data-label="{{ $type->name }}">{{ $row['fares'][$type->id] ?? '–' }}</td>@endforeach
                        <td class="fares-book-cell"><a class="link" href="{{ route('site.book', ['route' => $row['route']->id]) }}">Book <svg aria-hidden="true"><use href="#i-arrow"/></svg></a></td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        <p class="journeys-note">Not listed? Any address in Scotland can be booked; the fare is worked out from the distance.</p>
    </div>
</section>
@endif

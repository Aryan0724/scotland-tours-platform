<div class="card card-pad trip">
    <div>
        <span class="ref">{{ $b->reference }}</span> <span class="status {{ $b->status->value }}">{{ $b->status->getLabel() }}</span>
        <p>{{ $b->pickup_at->format('D j M Y, H:i') }} · {{ $b->journeyLabel() }}</p>
        <p class="small muted">{{ $b->vehicleType?->name }} · {{ \App\Domain\Pricing\Engine\Money::pence($b->total_pence)->format() }}</p>
    </div>
    <a class="btn ghost sm" href="{{ route('site.manage', ['ref' => $b->reference]) }}"><span class="label">Manage</span></a>
</div>

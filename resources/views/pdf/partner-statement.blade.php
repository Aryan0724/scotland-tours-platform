@php
    $money = fn (?int $pence): string => '£'.number_format(($pence ?? 0) / 100, 2);
@endphp
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{{ $statement->number }}</title>
<style>
    @page { margin: 28mm 18mm 22mm; }
    body { font-family: DejaVu Sans, Helvetica, Arial, sans-serif; font-size: 10.5px; color: #1d2a26; line-height: 1.45; }
    h1 { font-size: 20px; margin: 0 0 4px; color: #1f4d3f; font-weight: 700; }
    .muted { color: #6b7671; }
    .head { width: 100%; margin-bottom: 26px; }
    .head td { vertical-align: top; }
    .right { text-align: right; }
    .boxes { width: 100%; margin: 18px 0 22px; border-collapse: separate; border-spacing: 8px 0; }
    .boxes td { background: #f3f5f2; padding: 10px 12px; width: 25%; }
    .boxes .label { font-size: 9px; text-transform: uppercase; letter-spacing: .06em; color: #6b7671; }
    .boxes .value { font-size: 15px; font-weight: 700; margin-top: 3px; }
    table.lines { width: 100%; border-collapse: collapse; }
    table.lines th { text-align: left; font-size: 9px; text-transform: uppercase; letter-spacing: .06em; color: #6b7671; border-bottom: 1px solid #cfd6d1; padding: 6px 4px; }
    table.lines td { border-bottom: 1px solid #e6eae7; padding: 6px 4px; }
    table.lines .num { text-align: right; white-space: nowrap; }
    .total td { font-weight: 700; border-top: 1px solid #1d2a26; border-bottom: none; }
    .foot { margin-top: 28px; font-size: 9.5px; }
</style>
</head>
<body>
<table class="head">
    <tr>
        <td>
            <h1>Partner statement</h1>
            <div class="muted">{{ $statement->number }} · {{ $statement->period_start->format('j M Y') }} to {{ $statement->period_end->format('j M Y') }}</div>
        </td>
        <td class="right">
            <strong>{{ $business->legal_name ?: $business->name }}</strong><br>
            {!! nl2br(e($business->address)) !!}<br>
            {{ $business->phone }} · {{ $business->email }}
            @if ($business->vat_number)<br>VAT {{ $business->vat_number }}@endif
        </td>
    </tr>
</table>

<div>
    <strong>{{ $partner->company_name }}</strong><br>
    @if ($partner->contact_name){{ $partner->contact_name }}<br>@endif
    @if ($partner->address){!! nl2br(e($partner->address)) !!}<br>@endif
    @if ($partner->vat_number)VAT {{ $partner->vat_number }}@endif
</div>

<table class="boxes">
    <tr>
        <td><div class="label">Trips</div><div class="value">{{ $statement->bookings_count }}</div></td>
        <td><div class="label">Trip value</div><div class="value">{{ $money($statement->bookings_value_pence) }}</div></td>
        <td><div class="label">Your commission</div><div class="value">{{ $money($statement->commission_pence) }}</div></td>
        <td><div class="label">Invoice total</div><div class="value">{{ $statement->invoice_total_pence > 0 ? $money($statement->invoice_total_pence) : 'n/a' }}</div></td>
    </tr>
</table>

<table class="lines">
    <thead>
        <tr><th>Date</th><th>Reference</th><th>Journey</th><th class="num">Trip value</th><th class="num">Commission</th></tr>
    </thead>
    <tbody>
    @forelse ($lines as $line)
        <tr>
            <td>{{ $line->booking?->completed_at?->format('j M') ?? '-' }}</td>
            <td>{{ $line->booking?->reference }}</td>
            <td>{{ $line->booking?->journeyLabel() }}</td>
            <td class="num">{{ $money($line->booking_value_pence) }}</td>
            <td class="num">{{ $line->status->value === 'void' ? 'Void' : $money($line->amount_pence) }}</td>
        </tr>
    @empty
        <tr><td colspan="5" class="muted">No completed trips this month.</td></tr>
    @endforelse
        <tr class="total">
            <td colspan="3">Total</td>
            <td class="num">{{ $money($statement->bookings_value_pence) }}</td>
            <td class="num">{{ $money($statement->commission_pence) }}</td>
        </tr>
    </tbody>
</table>

<div class="foot muted">
    @if ($statement->invoice_total_pence > 0)
        Payment of {{ $money($statement->invoice_total_pence) }} is due within {{ $partner->payment_terms_days }} days of this statement.
    @endif
    Commission is paid by bank transfer once this statement is approved. Questions: {{ $business->email }}.
</div>
</body>
</html>

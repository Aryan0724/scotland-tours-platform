@php
    /** @var \Elegantly\Invoices\Pdf\PdfInvoice $invoice */
    $d = $invoice->templateData;
    $accent = $d['accent'] ?? '#1F4E46';
    $business = $d['business'] ?? [];
    $buyer = $invoice->buyer;
@endphp
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title>{{ ($d['title'] ?? 'Document').' '.($d['number'] ?? $invoice->serial_number) }}</title>
    <style>
        @page { margin: 36px 42px 70px; }
        * { box-sizing: border-box; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 10.5px; color: #1d2421; line-height: 1.45; margin: 0; }
        h1 { font-size: 22px; margin: 0 0 4px; color: {{ $accent }}; font-weight: bold; }
        h2 { font-size: 11px; text-transform: uppercase; letter-spacing: .06em; color: {{ $accent }}; margin: 18px 0 6px; }
        table { width: 100%; border-collapse: collapse; }
        .muted { color: #5f6b66; }
        .top td { vertical-align: top; }
        .brand { font-size: 17px; font-weight: bold; color: {{ $accent }}; }
        .logo { max-height: 54px; max-width: 220px; }
        .meta td { padding: 1px 0; }
        .meta td.k { color: #5f6b66; padding-right: 10px; white-space: nowrap; }
        .stamp { display: inline-block; border: 2px solid {{ $accent }}; color: {{ $accent }}; padding: 3px 10px; font-weight: bold; text-transform: uppercase; letter-spacing: .08em; font-size: 11px; margin-top: 6px; }
        .party { width: 50%; padding-right: 16px; }
        .box { border: 1px solid #dfe5e2; padding: 10px 12px; }
        .trip { margin-bottom: 8px; }
        .trip td { padding: 2px 0; vertical-align: top; }
        .trip td.k { width: 110px; color: #5f6b66; }
        .lines th { text-align: left; font-size: 9.5px; text-transform: uppercase; letter-spacing: .05em; color: #5f6b66; border-bottom: 1px solid #c9d2ce; padding: 6px 0; }
        .lines td { padding: 7px 0; border-bottom: 1px solid #edf1ef; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }
        .totals { width: 46%; margin-left: 54%; margin-top: 8px; }
        .totals td { padding: 4px 0; }
        .totals tr.strong td { border-top: 2px solid {{ $accent }}; font-weight: bold; font-size: 12.5px; padding-top: 7px; }
        .text { white-space: pre-line; }
        .footer { position: fixed; bottom: -48px; left: 0; right: 0; font-size: 8.5px; color: #5f6b66; border-top: 1px solid #dfe5e2; padding-top: 6px; }
    </style>
</head>
<body>
    <div class="footer">
        {{ $business['legal_name'] ?: ($business['name'] ?? '') }}
        @if (! empty($business['address'])) · {{ implode(', ', $business['address']) }} @endif
        @if (! empty($business['vat_number'])) · VAT {{ $business['vat_number'] }} @endif
        @if (! empty($business['licence'])) · {{ $business['licence'] }} @endif
    </div>

    <table class="top">
        <tr>
            <td style="width: 55%">
                @if (! empty($d['logo']))
                    <img class="logo" src="{{ $d['logo'] }}" alt="">
                @else
                    <div class="brand">{{ $business['name'] ?? '' }}</div>
                @endif
                <div class="muted" style="margin-top: 6px">
                    @foreach ($business['address'] ?? [] as $line){{ $line }}<br>@endforeach
                    {{ $business['phone'] ?? '' }}@if (! empty($business['email'])) · {{ $business['email'] }}@endif
                    @if (! empty($business['website']))<br>{{ preg_replace('#^https?://#', '', $business['website']) }}@endif
                </div>
            </td>
            <td style="width: 45%; text-align: right">
                <h1>{{ $d['title'] ?? $invoice->getTypeLabel() }}</h1>
                <table class="meta" style="width: auto; margin-left: auto">
                    @foreach ($d['meta'] ?? [] as $k => $v)
                        <tr><td class="k">{{ $k }}</td><td><strong>{{ $v }}</strong></td></tr>
                    @endforeach
                </table>
                @if (! empty($d['stamp']))<div class="stamp">{{ $d['stamp'] }}</div>@endif
            </td>
        </tr>
    </table>

    <table class="top" style="margin-top: 18px">
        <tr>
            <td class="party">
                <h2>{{ ($d['title'] ?? '') === 'Quotation' ? 'Prepared for' : 'Customer' }}</h2>
                <div class="box">
                    @if ($buyer->company)<strong>{{ $buyer->company }}</strong><br>@endif
                    @if ($buyer->name)<strong>{{ $buyer->name }}</strong><br>@endif
                    @if ($buyer->email){{ $buyer->email }}<br>@endif
                    @if ($buyer->phone){{ $buyer->phone }}@endif
                </div>
            </td>
            <td class="party" style="padding-right: 0">
                @if (! empty($d['intro']))
                    <h2>&nbsp;</h2>
                    <div class="text">{{ $d['intro'] }}</div>
                @endif
            </td>
        </tr>
    </table>

    @if (! empty($d['trips']))
        <h2>Journey</h2>
        @foreach ($d['trips'] as $trip)
            <div class="box trip">
                <strong>{{ $trip['heading'] }}</strong>
                <table>
                    @foreach ($trip['rows'] as $k => $v)
                        <tr><td class="k">{{ $k }}</td><td>{{ $v }}</td></tr>
                    @endforeach
                </table>
            </div>
        @endforeach
    @endif

    <h2>{{ ($d['title'] ?? '') === 'Quotation' ? 'Quotation' : 'Charges' }}</h2>
    <table class="lines">
        <thead>
            <tr>
                <th>Description</th>
                @if ($invoice->items->contains(fn ($i) => $i->quantity > 1))<th class="num" style="width: 60px">Qty</th><th class="num" style="width: 90px">Each</th>@endif
                <th class="num" style="width: 100px">Amount</th>
            </tr>
        </thead>
        <tbody>
            @php $showQty = $invoice->items->contains(fn ($i) => $i->quantity > 1); @endphp
            @foreach ($invoice->items as $item)
                <tr>
                    <td>{{ $item->label }}@if ($item->description)<br><span class="muted">{{ $item->description }}</span>@endif</td>
                    @if ($showQty)
                        <td class="num">{{ $item->quantity }}</td>
                        <td class="num">{{ \Elegantly\Invoices\format_money($item->unit_price, 'en_GB') }}</td>
                    @endif
                    <td class="num">{{ \Elegantly\Invoices\format_money($item->price ?? $item->unit_price?->multipliedBy($item->quantity), 'en_GB') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        @foreach ($d['totals'] ?? [] as $row)
            <tr class="{{ $row['strong'] ? 'strong' : '' }}"><td>{{ $row['label'] }}</td><td class="num">{{ $row['amount'] }}</td></tr>
        @endforeach
    </table>

    @if (! empty($d['payments']))
        <h2>Payments</h2>
        <table class="lines">
            <tbody>
                @foreach ($d['payments'] as $p)
                    <tr><td style="width: 120px">{{ $p['date'] }}</td><td>{{ $p['method'] }}</td><td class="num">{{ $p['amount'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if (! empty($d['terms']))
        <h2>Terms</h2>
        <div class="text muted">{{ $d['terms'] }}</div>
    @endif

    @if (! empty($d['payment_details']))
        <h2>How to pay</h2>
        <div class="text">{{ $d['payment_details'] }}</div>
    @endif

    @if (! empty($d['footer']))
        <p class="text" style="margin-top: 18px">{{ $d['footer'] }}</p>
    @endif
</body>
</html>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $quote->quote_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0a1220; font-size: 12px; }
        h1 { font-size: 20px; margin: 8px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border: 1px solid #d0d7de; padding: 8px; text-align: left; }
        th { background: #f2fbfc; }
        .right { text-align: right; }
        .muted { color: #4a6670; }
        .totals { width: 280px; margin-left: auto; margin-top: 16px; }
        .logo { height: 42px; }
    </style>
</head>
<body>
    @if($logoPath)
        <img class="logo" src="{{ $logoPath }}" alt="CloudLab Latam">
    @endif
    <h1>Cotización {{ $quote->quote_number }}</h1>
    <p class="muted">CloudLab Latam · {{ $quote->opportunity?->company?->name ?: 'Cliente' }}</p>
    <p>
        Contacto: {{ $quote->opportunity?->contact?->full_name ?: '—' }}<br>
        Válida hasta: {{ $quote->valid_until?->format('d/m/Y') ?: '—' }}<br>
        Moneda: {{ $quote->currency }}
    </p>
    <table>
        <thead>
            <tr>
                <th>Descripción</th>
                <th class="right">Cantidad</th>
                <th class="right">Precio</th>
                <th class="right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($quote->items as $item)
            <tr>
                <td>{{ $item->description }}</td>
                <td class="right">{{ number_format((float) $item->quantity, 2) }}</td>
                <td class="right">{{ number_format((float) $item->unit_price, 2) }}</td>
                <td class="right">{{ number_format((float) $item->line_total, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    <table class="totals">
        <tr><td>Subtotal</td><td class="right">{{ $quote->currency }} {{ number_format((float) $quote->subtotal, 2) }}</td></tr>
        <tr><td>Descuento</td><td class="right">{{ $quote->currency }} {{ number_format((float) $quote->discount_total, 2) }}</td></tr>
        <tr><td>Impuesto</td><td class="right">{{ $quote->currency }} {{ number_format((float) $quote->tax_total, 2) }}</td></tr>
        <tr><td><strong>Total</strong></td><td class="right"><strong>{{ $quote->currency }} {{ number_format((float) $quote->grand_total, 2) }}</strong></td></tr>
    </table>
</body>
</html>

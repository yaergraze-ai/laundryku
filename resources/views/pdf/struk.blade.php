<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Struk {{ $order->ticket_code }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #2C2825; margin: 18px; }
        .header { border-bottom: 2px solid #B85D3B; padding-bottom: 8px; margin-bottom: 12px; }
        .brand { font-size: 18px; font-weight: bold; color: #2C2825; }
        .muted { color: #665E57; font-size: 10px; }
        .ticket { font-family: monospace; font-size: 15px; font-weight: bold; margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 6px 4px; border-bottom: 1px solid #DDD5CB; text-align: left; }
        th { background: #EFEAE2; font-size: 10px; text-transform: uppercase; }
        .right { text-align: right; }
        .total-row td { font-weight: bold; font-size: 13px; border-top: 2px solid #2C2825; border-bottom: none; padding-top: 8px; }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 99px; background: #E4EDE8; color: #264A3C; font-weight: bold; font-size: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">LaundryKu · {{ $order->outlet?->name }}</div>
        <div class="muted">{{ $order->outlet?->address }} · WA: {{ $order->outlet?->whatsapp }}</div>
    </div>

    <div class="ticket">{{ $order->ticket_code }} <span class="badge">{{ $order->paymentStatusLabel() }}</span></div>
    <div>Pelanggan: <strong>{{ $order->customer_name }}</strong> ({{ $order->customer_phone }})</div>
    <div>Tanggal Masuk: {{ $order->created_at->format('d/m/Y H:i') }} WIB</div>
    <div>Status Saat Ini: {{ $order->statusLabel() }}</div>

    <table>
        <thead>
            <tr>
                <th>Item Layanan</th>
                <th class="right">Jumlah</th>
                <th class="right">Harga</th>
                <th class="right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td>{{ $item->service_name }}</td>
                    <td class="right">{{ $item->final_qty ?? $item->estimated_qty }} {{ $item->unit }}</td>
                    <td class="right">Rp{{ number_format($item->unit_price, 0, ',', '.') }}</td>
                    <td class="right">Rp{{ number_format($item->line_total, 0, ',', '.') }}</td>
                </tr>
            @endforeach
            @foreach($order->addons as $addon)
                <tr>
                    <td>+ {{ $addon->addon_name }}</td>
                    <td class="right">{{ $addon->charge_type === 'per_kg' ? 'per kg' : 'per order' }}</td>
                    <td class="right">Rp{{ number_format($addon->unit_price, 0, ',', '.') }}</td>
                    <td class="right">Rp{{ number_format($addon->line_total, 0, ',', '.') }}</td>
                </tr>
            @endforeach
            @if($order->pickup_fee + $order->delivery_fee > 0)
                <tr>
                    <td colspan="3">Biaya Jemput &amp; Antar ({{ $order->distance_km }} km)</td>
                    <td class="right">Rp{{ number_format($order->pickup_fee + $order->delivery_fee, 0, ',', '.') }}</td>
                </tr>
            @endif
            @if($order->member_discount_amount > 0)
                <tr>
                    <td colspan="3">Diskon Level Member</td>
                    <td class="right">-Rp{{ number_format($order->member_discount_amount, 0, ',', '.') }}</td>
                </tr>
            @endif
            @if($order->auto_promo_amount > 0)
                <tr>
                    <td colspan="3">Promo Otomatis</td>
                    <td class="right">-Rp{{ number_format($order->auto_promo_amount, 0, ',', '.') }}</td>
                </tr>
            @endif
            @if($order->voucher_discount_amount > 0)
                <tr>
                    <td colspan="3">Diskon Voucher</td>
                    <td class="right">-Rp{{ number_format($order->voucher_discount_amount, 0, ',', '.') }}</td>
                </tr>
            @endif
            @if($order->points_discount_amount > 0)
                <tr>
                    <td colspan="3">Tukar Poin ({{ $order->points_redeemed }} poin)</td>
                    <td class="right">-Rp{{ number_format($order->points_discount_amount, 0, ',', '.') }}</td>
                </tr>
            @endif
            @if($order->manual_discount_amount > 0)
                <tr>
                    <td colspan="3">Diskon Manual</td>
                    <td class="right">-Rp{{ number_format($order->manual_discount_amount, 0, ',', '.') }}</td>
                </tr>
            @endif
            <tr class="total-row">
                <td colspan="3">Total Tagihan</td>
                <td class="right">Rp{{ number_format($order->total_amount, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td colspan="3">Sudah Dibayar ({{ $order->paymentMethodLabel() }})</td>
                <td class="right">Rp{{ number_format($order->paid_amount, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <p class="muted" style="margin-top:14px;">
        Terima kasih telah mempercayakan cucian Anda kepada LaundryKu. Pantau status cucian di halaman Cek Status dengan tiket di atas.
    </p>
</body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan {{ $outlet->name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #2C2825; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        .sub { color: #5C544D; margin-bottom: 14px; }
        .kpi { width: 100%; margin-bottom: 16px; border-collapse: collapse; }
        .kpi td { border: 1px solid #D5CCC0; padding: 8px 10px; background: #F3EFE8; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.data th, table.data td { border-bottom: 1px solid #DDD5CB; padding: 7px 6px; text-align: left; }
        table.data th { background: #E3DCD2; font-size: 10px; text-transform: uppercase; }
        .right { text-align: right; }
    </style>
</head>
<body>
    <h1>Laporan Outlet — {{ $outlet->name }}</h1>
    <div class="sub">Periode {{ $from }} s.d. {{ $to }} · Dicetak {{ now()->format('d/m/Y H:i') }} WIB</div>

    <table class="kpi">
        <tr>
            <td><strong>Total Pesanan</strong><br>{{ $orderCount }}</td>
            <td><strong>Omzet Kotor</strong><br>Rp{{ number_format($grossRevenue, 0, ',', '.') }}</td>
            <td><strong>Pendapatan Masuk</strong><br>Rp{{ number_format($paidRevenue, 0, ',', '.') }}</td>
            <td><strong>Total Diskon</strong><br>Rp{{ number_format($totalDiscount, 0, ',', '.') }}</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>Tiket</th>
                <th>Tanggal</th>
                <th>Pelanggan</th>
                <th>Status</th>
                <th class="right">Total</th>
                <th class="right">Terbayar</th>
            </tr>
        </thead>
        <tbody>
            @foreach($orders as $o)
                <tr>
                    <td>{{ $o->ticket_code }}</td>
                    <td>{{ $o->created_at->format('d/m/Y') }}</td>
                    <td>{{ $o->customer_name }}</td>
                    <td>{{ $o->statusLabel() }}</td>
                    <td class="right">Rp{{ number_format($o->total_amount, 0, ',', '.') }}</td>
                    <td class="right">Rp{{ number_format($o->paid_amount, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>

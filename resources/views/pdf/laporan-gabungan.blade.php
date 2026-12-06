<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Gabungan Seluruh Outlet</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #2C2825; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        .sub { color: #5C544D; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border-bottom: 1px solid #DDD5CB; padding: 9px 8px; text-align: left; }
        th { background: #E3DCD2; text-transform: uppercase; font-size: 10px; }
        .right { text-align: right; }
        .tot td { font-weight: bold; border-top: 2px solid #2C2825; background: #F3EFE8; }
    </style>
</head>
<body>
    <h1>Laporan Gabungan Seluruh Outlet — LaundryKu</h1>
    <div class="sub">Periode {{ $from }} s.d. {{ $to }} · Dicetak {{ now()->format('d/m/Y H:i') }} WIB</div>

    <table>
        <thead>
            <tr>
                <th>Outlet</th>
                <th class="right">Total Pesanan</th>
                <th class="right">Selesai</th>
                <th class="right">Omzet Kotor</th>
                <th class="right">Terbayar</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $r)
                <tr>
                    <td>{{ $r['name'] }} ({{ $r['code'] }})</td>
                    <td class="right">{{ $r['total_orders'] }}</td>
                    <td class="right">{{ $r['completed_orders'] }}</td>
                    <td class="right">Rp{{ number_format($r['gross_revenue'], 0, ',', '.') }}</td>
                    <td class="right">Rp{{ number_format($r['paid_revenue'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr class="tot">
                <td>Total Gabungan</td>
                <td class="right">{{ $totals['total_orders'] }}</td>
                <td class="right">{{ $totals['completed_orders'] }}</td>
                <td class="right">Rp{{ number_format($totals['gross_revenue'], 0, ',', '.') }}</td>
                <td class="right">Rp{{ number_format($totals['paid_revenue'], 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>

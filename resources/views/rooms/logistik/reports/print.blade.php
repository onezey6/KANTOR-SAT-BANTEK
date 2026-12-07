<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Cetak Laporan Scan Logistik</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #111827; font-size: 12px; margin: 24px; }
        .header { display: flex; align-items: center; justify-content: space-between; border-bottom: 2px solid #16a34a; padding-bottom: 12px; margin-bottom: 16px; }
        .title { font-size: 18px; font-weight: bold; }
        .meta { font-size: 11px; color: #4b5563; }
        .summary { display: flex; gap: 16px; margin-bottom: 16px; }
        .box { border: 1px solid #d1d5db; border-radius: 6px; padding: 8px 14px; }
        table { width: 100%; border-collapse: collapse; font-size: 11px; }
        th, td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; }
        th { background: #f3f4f6; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <div class="title">LAPORAN MUTASI SCAN BARCODE — RUANG LOGISTIK</div>
            <div class="meta">Satya Acitya Lokatara // Dicetak: {{ now()->format('d/m/Y H:i') }} WIB</div>
        </div>
        <button class="no-print" onclick="window.print()" style="padding: 8px 14px; cursor: pointer;">Cetak Halaman</button>
    </div>

    <div class="summary">
        <div class="box">Total Transaksi: <strong>{{ $summary['total_transactions'] }}</strong></div>
        <div class="box">Masuk: <strong>{{ $summary['in_transactions'] }} (+{{ $summary['in_qty'] }} unit)</strong></div>
        <div class="box">Keluar: <strong>{{ $summary['out_transactions'] }} (-{{ $summary['out_qty'] }} unit)</strong></div>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Referensi</th>
                <th>Waktu Scan</th>
                <th>Jenis</th>
                <th>Barcode / Kode</th>
                <th>Nama Barang</th>
                <th>Qty</th>
                <th>Stok</th>
                <th>Sumber/Tujuan</th>
                <th>Petugas</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($movements as $idx => $m)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $m->reference_no }}</td>
                    <td>{{ $m->scanned_at?->format('d/m/Y H:i') }}</td>
                    <td>{{ $m->movement_type === 'in' ? 'MASUK' : 'KELUAR' }}</td>
                    <td>{{ $m->item?->barcode ?? $m->item?->code }}</td>
                    <td>{{ $m->item?->name ?? '-' }}</td>
                    <td>{{ $m->movement_type === 'in' ? '+' : '-' }}{{ $m->quantity }}</td>
                    <td>{{ $m->stock_before }} &rarr; {{ $m->stock_after }}</td>
                    <td>{{ $m->source_destination }} ({{ $m->partner_name }})</td>
                    <td>{{ $m->user?->displayName() ?? 'Sistem' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Inventaris &amp; Senjata Logistik</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        body { font-family: Arial, sans-serif; color: #111827; font-size: 10.5px; margin: 0; padding: 12px; background: #fff; }
        .no-print { margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center; padding: 8px 12px; background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 6px; }
        .header { text-align: center; border-bottom: 2px solid #111827; padding-bottom: 8px; margin-bottom: 12px; }
        .header h1 { margin: 0; font-size: 14px; text-transform: uppercase; }
        .header p { margin: 3px 0 0; font-size: 11px; color: #374151; }
        .meta { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 10px; color: #374151; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; vertical-align: top; }
        th { background: #f8fafc; font-weight: bold; font-size: 10px; }
        .mono { font-family: monospace; }
        .sign { margin-top: 20px; display: flex; justify-content: flex-end; }
        .sign-box { text-align: center; width: 240px; }
        @media print { .no-print { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
    <div class="no-print">
        <span>Total Data Rekap: <strong>{{ $items->count() }}</strong> item</span>
        <button onclick="window.print()" style="padding: 6px 14px; background: #0f172a; color: #fff; border: 0; border-radius: 4px; cursor: pointer;">Cetak / Simpan PDF</button>
    </div>

    <div class="header">
        <h1>{{ $instansiNama }}</h1>
        <p>REKAPITULASI DATA INVENTARIS SENJATA &amp; BARANG LOGISTIK</p>
    </div>

    <div class="meta">
        <div>
            Filter Aktif:
            <strong>{{ $selectedWeaponType !== '' ? $selectedWeaponType : 'Semua Jenis Senjata' }}</strong> &bull;
            <strong>{{ $selectedDeploymentStatus !== '' ? $selectedDeploymentStatus : 'Semua Kegiatan/Keterangan' }}</strong>
            @if ($search !== '') &bull; Cari: <strong>{{ $search }}</strong> @endif
            @if ($selectedAttention) &bull; <strong>Khusus Perlu Perhatian</strong> @endif
        </div>
        <div>Dicetak: {{ now('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 28px;">No</th>
                <th>No. Senpi / Seri</th>
                <th>Kode</th>
                <th>Jenis Senjata / Nama Barang</th>
                <th>Pemegang</th>
                <th>Pangkat / NRP</th>
                <th>Kegiatan / Keterangan</th>
                <th>Kondisi / Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td class="mono"><strong>{{ $item->serial_number ?: $item->barcode }}</strong></td>
                    <td class="mono">{{ $item->code }}</td>
                    <td>{{ $item->name }}</td>
                    <td>{{ $item->holder_name ?? '-' }}</td>
                    <td class="mono">{{ $item->holder_rank ?? '-' }}{{ $item->holder_nrp ? ' / ' . $item->holder_nrp : '' }}</td>
                    <td>{{ $item->deployment_status ?? ($item->location?->name ?? '-') }}</td>
                    <td>{{ $item->condition->label() }} / {{ $item->status->label() }}</td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center;">Tidak ada data sesuai filter.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="sign">
        <div class="sign-box">
            <div>{{ $pejabatJabatan }}</div>
            <div style="height: 54px;"></div>
            <div><strong>{{ $pejabatPangkat }} {{ $pejabatNama }}</strong></div>
        </div>
    </div>
</body>
</html>

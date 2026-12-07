<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Cetak Label Barcode Code 128 — A4 3 Kolom</title>
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        body { font-family: Arial, sans-serif; color: #000; margin: 0; padding: 10px; background: #fff; }
        .no-print { margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center; padding: 8px 12px; background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 13px; }
        .grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6mm; }
        .label-card { border: 1px solid #334155; border-radius: 4px; padding: 3mm; text-align: center; page-break-inside: avoid; }
        .instansi { font-size: 7pt; font-weight: bold; text-transform: uppercase; letter-spacing: .3px; margin-bottom: 1.5mm; }
        .item-name { font-size: 8.5pt; font-weight: bold; margin-bottom: 2mm; min-height: 22px; }
        .barcode-wrap svg { max-width: 100%; height: auto; }
        .barcode-text { font-family: monospace; font-size: 8pt; font-weight: bold; margin-top: 1mm; }
        .meta { font-size: 7pt; color: #475569; margin-top: 1mm; }
        @media print { .no-print { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
    <div class="no-print">
        <span>Total Label: <strong>{{ count($labels) }}</strong> (Layout A4 3 Kolom — Code 128)</span>
        <button onclick="window.print()" style="padding: 6px 14px; background: #0f172a; color: #fff; border: 0; border-radius: 4px; cursor: pointer;">Cetak Sekarang</button>
    </div>

    <div class="grid">
        @foreach ($labels as $entry)
            <div class="label-card">
                <div class="instansi">{{ $instansiNama }}</div>
                <div class="item-name">{{ $entry['item']->name }}</div>
                <div class="barcode-wrap">{!! $entry['svg'] !!}</div>
                <div class="barcode-text">{{ $entry['item']->barcode }}</div>
                @if ($entry['item']->holder_name)
                    <div class="meta">{{ trim(($entry['item']->holder_rank ? $entry['item']->holder_rank.' ' : '').$entry['item']->holder_name) }}</div>
                @endif
                <div class="meta">
                    {{ $entry['item']->code }} &bull; {{ $entry['item']->deployment_status ?: ($entry['item']->location?->code ?? 'LOG') }}
                </div>
            </div>
        @endforeach
    </div>
</body>
</html>

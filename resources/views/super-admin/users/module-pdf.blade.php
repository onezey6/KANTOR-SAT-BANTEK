<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Daftar Akun Login Khusus Modul Pembelajaran — Satuan Bantek</title>
    <style>
        @page { margin: 24px 26px 32px 26px; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9px; color: #111827; line-height: 1.38; }
        .header { border-bottom: 3px solid #047857; padding-bottom: 8px; margin-bottom: 10px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .header-table td { vertical-align: middle; }
        .title { font-size: 13.5px; font-weight: bold; color: #052e16; letter-spacing: 0.3px; }
        .subtitle { font-size: 9px; color: #374151; margin-top: 2px; }
        .meta { font-size: 8.5px; color: #4b5563; text-align: right; }
        .guide { margin-bottom: 10px; padding: 7px 10px; background: #ecfdf5; border: 1px solid #10b981; border-left: 4px solid #047857; font-size: 8.5px; color: #064e3b; }
        .guide strong { color: #022c22; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data thead { display: table-header-group; }
        table.data tr { page-break-inside: avoid; }
        table.data th { background: #064e3b; color: #fef08a; text-align: left; padding: 5px 6px; font-size: 8.5px; border: 1px solid #065f46; }
        table.data td { padding: 4px 6px; border: 1px solid #d1d5db; font-size: 8.2px; vertical-align: top; }
        table.data tr:nth-child(even) td { background: #f8fafc; }
        .center { text-align: center; }
        .mono { font-family: DejaVu Sans Mono, monospace; font-weight: bold; color: #065f46; }
        .pwd { font-family: DejaVu Sans Mono, monospace; font-weight: bold; color: #92400e; background: #fef3c7; padding: 1px 4px; border-radius: 3px; }
        .rank { font-weight: bold; color: #1e293b; white-space: nowrap; }
        .note { margin-top: 10px; padding: 7px 10px; background: #fffbeb; border: 1px solid #fcd34d; font-size: 8.2px; color: #78350f; }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td>
                    <div class="title">DAFTAR AKUN LOGIN KHUSUS MENU MODUL PEMBELAJARAN</div>
                    <div class="subtitle">PASUKAN GEGANA &bull; SATUAN BANTUAN TEKNIS &bull; SATYA ACITYA LOKATARA</div>
                </td>
                <td class="meta">
                    <div>Halaman Login Modul: <strong>{{ $loginUrl }}</strong></div>
                    <div>Total Personel: <strong>{{ $personnels->count() }} Akun</strong> &bull; Dicetak: {{ now('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="guide">
        <strong>Cara Login Akses &amp; Unduh Modul:</strong>
        Buka halaman <strong>{{ $loginUrl }}</strong> (atau klik menu <strong>Modul</strong> di halaman utama), masukkan
        <strong>Username = Nama Lengkap</strong> (sesuai kolom Username di bawah, tidak peka huruf besar/kecil) dan
        <strong>Kata Sandi = NRP</strong>. Akun ini <strong>khusus untuk Menu Modul Pembelajaran</strong> dan tidak dapat mengakses ruangan operasional lain.
    </div>

    <table class="data">
        <thead>
            <tr>
                <th class="center" style="width: 5%;">No</th>
                <th style="width: 12%;">Pangkat</th>
                <th style="width: 34%;">Username (Nama Lengkap)</th>
                <th style="width: 14%;">Password (NRP)</th>
                <th style="width: 35%;">Jabatan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($personnels as $idx => $person)
                <tr>
                    <td class="center">{{ $idx + 1 }}</td>
                    <td class="rank">{{ $person->rank }}</td>
                    <td class="mono">{{ $person->username }}</td>
                    <td><span class="pwd">{{ $person->nrp }}</span></td>
                    <td>{{ $person->position_clean }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="note">
        <strong>Catatan Internal:</strong> Daftar akun ini bersumber langsung dari data personel Ruang SDM Satuan Bantek. Mohon dibagikan hanya di grup/saluran internal personel Satuan Bantek Pasgegana.
    </div>
</body>
</html>

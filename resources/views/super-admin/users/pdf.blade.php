<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Daftar Akun Login Sistem Komando Kantor (9 Ruangan)</title>
    <style>
        @page { margin: 28px 30px; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10.5px; color: #111827; line-height: 1.45; }
        .header { border-bottom: 3px solid #16a34a; padding-bottom: 10px; margin-bottom: 14px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .header-table td { vertical-align: middle; }
        .title { font-size: 15px; font-weight: bold; color: #052e16; letter-spacing: 0.4px; }
        .subtitle { font-size: 10px; color: #374151; margin-top: 2px; }
        .meta { font-size: 9px; color: #4b5563; text-align: right; }
        .section-title { font-size: 11.5px; font-weight: bold; color: #052e16; background: #ecfdf5; border-left: 4px solid #16a34a; padding: 5px 9px; margin: 14px 0 8px; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.data th { background: #064e3b; color: #fef08a; text-align: left; padding: 6px 8px; font-size: 9.5px; border: 1px solid #065f46; }
        table.data td { padding: 5.5px 8px; border: 1px solid #d1d5db; font-size: 9.5px; vertical-align: top; }
        table.data tr:nth-child(even) td { background: #f9fafb; }
        .mono { font-family: DejaVu Sans Mono, monospace; font-weight: bold; color: #065f46; }
        .pwd { font-family: DejaVu Sans Mono, monospace; font-weight: bold; color: #92400e; background: #fef3c7; padding: 1px 4px; border-radius: 3px; }
        .note { margin-top: 12px; padding: 8px 10px; background: #fffbeb; border: 1px solid #fcd34d; font-size: 9px; color: #78350f; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td>
                    <div class="title">DAFTAR AKUN LOGIN SISTEM KOMANDO KANTOR (9 RUANGAN)</div>
                    <div class="subtitle">PASUKAN GEGANA &bull; SATUAN BANTEK &bull; SATYA ACITYA LOKATARA</div>
                </td>
                <td class="meta">
                    <div>Alamat Login: <strong>http://127.0.0.1:8000/login</strong></div>
                    <div>Dicetak: {{ now()->format('d/m/Y H:i') }} WIB</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="section-title">1. AKUN SUPER ADMIN (PORTAL 9 RUANGAN &amp; KELOLA USER)</div>
    <table class="data">
        <thead>
            <tr>
                <th style="width: 24%;">Peran</th>
                <th style="width: 22%;">Username</th>
                <th style="width: 24%;">Password Awal</th>
                <th style="width: 30%;">Tujuan Setelah Login</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Super Admin</strong></td>
                <td class="mono">superadmin</td>
                <td><span class="pwd">AdminKantor#2026</span></td>
                <td class="mono">/super-admin/portal</td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">2. AKUN PER RUANGAN (9 RUANGAN TERISOLASI)</div>
    <table class="data">
        <thead>
            <tr>
                <th style="width: 6%;">No</th>
                <th style="width: 22%;">Ruangan</th>
                <th style="width: 20%;">Username Admin</th>
                <th style="width: 20%;">Username Staf</th>
                <th style="width: 14%;">Password Awal</th>
                <th style="width: 18%;">Tujuan Login</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rooms as $idx => $room)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td><strong>{{ $room->code }}</strong> — {{ $room->name }}</td>
                    <td class="mono">admin_{{ $room->slug }}</td>
                    <td class="mono">staf_{{ $room->slug }}</td>
                    <td><span class="pwd">password123</span></td>
                    <td class="mono">/ruang/{{ $room->slug }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="section-title">3. AKUN ROLE KHUSUS RUANG LOGISTIK (INVENTARIS, SCAN &amp; KIOS PIKET)</div>
    <table class="data">
        <thead>
            <tr>
                <th style="width: 30%;">Role Logistik</th>
                <th style="width: 24%;">Username</th>
                <th style="width: 20%;">Password Awal</th>
                <th style="width: 26%;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Petugas Gudang</strong></td>
                <td class="mono">gudang_logistik</td>
                <td><span class="pwd">password123</span></td>
                <td>Inventaris, Label, Scan, Setujui Pinjam</td>
            </tr>
            <tr>
                <td><strong>Petugas Piket (Kios)</strong></td>
                <td class="mono">piket_logistik</td>
                <td><span class="pwd">password123</span></td>
                <td>Kios Keluar/Masuk &amp; Scan Barcode</td>
            </tr>
            <tr>
                <td><strong>Pimpinan Logistik</strong></td>
                <td class="mono">pimpinan_logistik</td>
                <td><span class="pwd">password123</span></td>
                <td>Monitoring Laporan &amp; Riwayat Shift</td>
            </tr>
            <tr>
                <td><strong>Peminjam</strong></td>
                <td class="mono">peminjam_logistik</td>
                <td><span class="pwd">password123</span></td>
                <td>Kartu: CARD-BTK-001 (Ajukan Pinjam)</td>
            </tr>
        </tbody>
    </table>

    <div class="note">
        <strong>Catatan Keamanan:</strong> Dokumen ini bersifat terbatas untuk internal satuan. Setiap akun ruangan hanya dapat mengakses ruangannya sendiri (isolasi RBAC ketat). Segera ubah kata sandi default melalui menu <strong>Kelola User</strong> pada konsol Super Admin setelah uji coba selesai.
    </div>
</body>
</html>

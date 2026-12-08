<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Apel Kekuatan Senpi &amp; Amunisi</title>
    <style>
        @page { margin: 14mm 16mm 14mm 18mm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; line-height: 1.35; color: #111; }
        .kop { text-align: center; margin-bottom: 1.5mm; }
        .kop-nama { font-size: 12pt; font-weight: bold; letter-spacing: .4px; }
        .kop-alamat { font-size: 8pt; color: #333; }
        .rule { border-top: 2px solid #000; border-bottom: 1px solid #000; height: 2px; margin: 1.5mm 0 3.5mm; }
        .judul { text-align: center; font-size: 11pt; font-weight: bold; text-decoration: underline; }
        .subjudul { text-align: center; font-size: 8.5pt; color: #333; margin-bottom: 4mm; }
        h3 { font-size: 9.5pt; margin: 4mm 0 1.5mm; border-bottom: 1px solid #999; padding-bottom: 0.8mm; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 2.5mm; }
        th, td { border: 1px solid #333; padding: 1.1mm 1.5mm; font-size: 8pt; vertical-align: top; }
        th { background: #eaeaea; font-weight: bold; text-align: center; }
        .center { text-align: center; }
        .right { text-align: right; }
        .kpi-table td { text-align: center; padding: 2mm; }
        .kpi-num { font-size: 13pt; font-weight: bold; }
        .ttd { width: 100%; border: 0; margin-top: 6mm; page-break-inside: avoid; }
        .ttd td { border: 0; width: 50%; text-align: center; vertical-align: top; font-size: 8.5pt; }
        .ttd .ruang { height: 15mm; }
        .ttd .nama { font-weight: bold; text-decoration: underline; }
        .muted { color: #555; font-size: 7.5pt; }
    </style>
</head>
<body>
    <div class="kop">
        <div class="kop-nama">{{ $instansi['nama'] }}</div>
        <div class="kop-alamat">{{ $instansi['alamat'] }} &middot; {{ $instansi['kota'] }}</div>
    </div>
    <div class="rule"></div>

    <div class="judul">LAPORAN APEL KEKUATAN SENJATA API &amp; AMUNISI</div>
    <div class="subjudul">Posisi Data: {{ $generatedAt->translatedFormat('l, d F Y — H:i') }} WIB</div>

    <table class="kpi-table">
        <tr>
            <td>
                <div class="muted">TOTAL SENPI TERDAFTAR</div>
                <div class="kpi-num">{{ $weaponDashboard['total'] ?? 0 }}</div>
            </td>
            <td>
                <div class="muted">DI GUDANG</div>
                <div class="kpi-num">{{ $weaponDashboard['gudang'] ?? 0 }}</div>
            </td>
            <td>
                <div class="muted">DI PEMEGANG / PIKET</div>
                <div class="kpi-num">{{ $weaponDashboard['held'] ?? 0 }}</div>
            </td>
            <td>
                <div class="muted">RUSAK / PERAWATAN</div>
                <div class="kpi-num">{{ $weaponDashboard['attention'] ?? 0 }}</div>
            </td>
            <td>
                <div class="muted">TOTAL AMUNISI GUDANG</div>
                <div class="kpi-num">{{ collect($ammoByCaliber)->sum('total_ammo') }}</div>
            </td>
        </tr>
    </table>

    <h3>1. Rekapitulasi Kekuatan Senjata Api Per Jenis / Tipe</h3>
    <table>
        <thead>
            <tr>
                <th style="width: 6%;">No</th>
                <th>Tipe / Model Senjata</th>
                <th>Kelompok</th>
                <th style="width: 10%;">Total</th>
                <th style="width: 11%;">Gudang</th>
                <th style="width: 12%;">Pemegang/Ops</th>
                <th style="width: 11%;">Atensi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($weaponDashboard['by_type'] ?? [] as $idx => $row)
                <tr>
                    <td class="center">{{ $idx + 1 }}</td>
                    <td><strong>{{ $row['model'] }}</strong></td>
                    <td>{{ $row['weapon_group'] }}</td>
                    <td class="center">{{ $row['total'] }}</td>
                    <td class="center">{{ $row['gudang'] }}</td>
                    <td class="center">{{ $row['held'] }}</td>
                    <td class="center">{{ $row['attention'] }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="center muted">Belum ada data master senjata api.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h3>2. Rekapitulasi Stok Amunisi Per Kaliber</h3>
    <table>
        <thead>
            <tr>
                <th style="width: 6%;">No</th>
                <th>Kaliber</th>
                <th style="width: 18%;">Populasi Senpi</th>
                <th style="width: 18%;">Di Gudang</th>
                <th style="width: 18%;">Dipakai Piket</th>
                <th style="width: 20%;">Total Stok Amunisi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($ammoByCaliber as $idx => $ammo)
                <tr>
                    <td class="center">{{ $idx + 1 }}</td>
                    <td><strong>{{ $ammo['caliber'] }}</strong></td>
                    <td class="center">{{ $ammo['firearm_count'] }} pucuk</td>
                    <td class="center">{{ $ammo['in_vault_count'] }} pucuk</td>
                    <td class="center">{{ $ammo['on_duty_count'] }} pucuk</td>
                    <td class="right"><strong>{{ number_format($ammo['total_ammo']) }} butir</strong></td>
                </tr>
            @empty
                <tr><td colspan="6" class="center muted">Belum ada data amunisi per kaliber.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h3>3. Senjata Api Sedang Dipakai Piket ({{ $activePiketLogs->count() }} Pucuk)</h3>
    <table>
        <thead>
            <tr>
                <th style="width: 6%;">No</th>
                <th>No. Seri &amp; Tipe</th>
                <th>Pemegang / Pangkat / NRP</th>
                <th>Pos Penugasan</th>
                <th style="width: 12%;">Amunisi</th>
                <th style="width: 16%;">Waktu Keluar</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($activePiketLogs as $idx => $piket)
                <tr>
                    <td class="center">{{ $idx + 1 }}</td>
                    <td><strong>{{ $piket->firearm?->serial_number ?? '-' }}</strong><br><span class="muted">{{ $piket->firearm?->firearm_type ?? '-' }}</span></td>
                    <td>{{ $piket->borrower_rank }} {{ $piket->borrower_name }}<br><span class="muted">NRP {{ $piket->borrower_nrp }}</span></td>
                    <td>{{ $piket->duty_post }}</td>
                    <td class="center">{{ $piket->ammo_out }} btr</td>
                    <td class="center">{{ $piket->checked_out_at?->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</td>
                </tr>
            @empty
                <tr><td colspan="6" class="center muted">Seluruh senpi piket berada aman di dalam gudang.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h3>4. Kepatuhan SIMSA &amp; Jadwal Perawatan (Harwat)</h3>
    <table>
        <tr>
            <td style="width: 34%;"><strong>SIMSA Kedaluwarsa:</strong> {{ $alerts['expired_permits']->count() }} berkas</td>
            <td style="width: 33%;"><strong>SIMSA Segera Habis (&le;30 hr):</strong> {{ $alerts['expiring_permits']->count() }} berkas</td>
            <td style="width: 33%;"><strong>Perlu Harwat (&gt;30 hr):</strong> {{ $alerts['cleaning_due_count'] }} pucuk</td>
        </tr>
        @if ($latestStockCheck)
            <tr>
                <td colspan="3">
                    <strong>Cek Fisik Gudang Terakhir ({{ $latestStockCheck->check_date->format('d/m/Y') }}):</strong>
                    Gudang {{ $latestStockCheck->in_vault_count }} | Piket {{ $latestStockCheck->on_duty_count }} | Rusak {{ $latestStockCheck->damaged_count }} | Amunisi {{ $latestStockCheck->ammo_physical_count }} btr
                    @if ($latestStockCheck->findings)
                        <br><span class="muted">Catatan: {{ $latestStockCheck->findings }}</span>
                    @endif
                </td>
            </tr>
        @endif
    </table>

    <table class="ttd">
        <tr>
            <td>
                Mengetahui,<br>{{ $pejabat['jabatan'] }}
                <div class="ruang"></div>
                <div class="nama">{{ $pejabat['nama'] }}</div>
                <div>{{ trim(($pejabat['pangkat'] ?? '').' NRP/NIP '.($pejabat['nip'] ?: '-')) }}</div>
            </td>
            <td>
                {{ $instansi['tempat'] }}, {{ $generatedAt->translatedFormat('d F Y') }}<br>Petugas Logistik / Pembuat Laporan
                <div class="ruang"></div>
                <div class="nama">{{ $operator?->displayName() ?? 'Bamin Logistik' }}</div>
                <div>{{ $operator?->nip ? 'NRP/NIP '.$operator->nip : ($operator?->username ?? '-') }}</div>
            </td>
        </tr>
    </table>
</body>
</html>

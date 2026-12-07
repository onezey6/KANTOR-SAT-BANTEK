<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $doc['type_title'] ?? 'Berita Acara' }}</title>
    <style>
        @page { margin: 14mm 17mm 12mm 19mm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5pt; line-height: 1.32; color: #000; }
        .kop { text-align: center; margin-bottom: 1mm; }
        .kop-nama { font-size: 12.5pt; font-weight: bold; letter-spacing: .5px; }
        .kop-alamat { font-size: 8pt; }
        .rule { border-top: 2px solid #000; border-bottom: 1px solid #000; height: 2px; margin: 1.5mm 0 3mm; }
        .judul { text-align: center; font-size: 11.5pt; font-weight: bold; text-decoration: underline; letter-spacing: .4px; }
        .nomor { text-align: center; font-size: 9.5pt; margin-bottom: 3mm; }
        p { margin: 0 0 1.5mm; text-align: justify; }
        table.pihak { width: 100%; margin: 0 0 1.5mm 0; border-collapse: collapse; }
        table.pihak td { vertical-align: top; padding: .3mm 0; }
        table.pihak td.no { width: 5mm; }
        table.pihak td.label { width: 26mm; }
        table.pihak td.sep { width: 3mm; }
        table.barang { width: 100%; border-collapse: collapse; margin: 1.2mm 0 2.5mm; }
        table.barang th, table.barang td { border: 1px solid #000; padding: .9mm 1.2mm; font-size: 8.5pt; vertical-align: top; }
        table.barang th { background: #e9e9e9; text-align: center; font-weight: bold; }
        .center { text-align: center; }
        ol.syarat { margin: 0 0 2mm 0; padding-left: 6mm; }
        ol.syarat li { margin-bottom: .6mm; text-align: justify; }
        .ttd { width: 100%; border-collapse: collapse; margin-top: 1mm; page-break-inside: avoid; }
        .ttd td { width: 50%; text-align: center; vertical-align: top; font-size: 9pt; }
        .ttd .ruang { height: 11mm; }
        .ttd .nama { font-weight: bold; text-decoration: underline; }
        .qr-box { margin-top: 1.5mm; border-top: 1px dashed #888; padding-top: 1mm; font-size: 7pt; color: #333; }
        .qr-box table { width: 100%; border-collapse: collapse; }
        .qr-box td { vertical-align: middle; }
        .qr-img { width: 13mm; height: 13mm; }
        .kecil { font-size: 8pt; color: #444; }
        .lampiran { page-break-before: always; }
        .lampiran-judul { text-align: center; font-size: 12pt; font-weight: bold; text-decoration: underline; letter-spacing: .4px; }
        .lampiran-sub { text-align: center; font-size: 9.5pt; margin-bottom: 4mm; }
        table.foto { width: 100%; border-collapse: collapse; margin-top: 2mm; }
        table.foto td { width: 50%; border: 1px solid #777; padding: 2mm; vertical-align: top; text-align: center; }
        table.foto img { width: 100%; }
        .foto-caption { font-size: 8pt; text-align: left; margin-top: 1.2mm; line-height: 1.35; }
        .foto-kosong { border: 0 !important; }
    </style>
</head>
<body>
    <div class="kop">
        <div class="kop-nama">{{ $doc['instansi']['nama'] ?? '-' }}</div>
        <div class="kop-alamat">
            {{ $doc['instansi']['alamat'] ?? '' }}@if(!empty($doc['instansi']['kota'])) &middot; {{ $doc['instansi']['kota'] }}@endif
        </div>
    </div>
    <div class="rule"></div>

    <div class="judul">{{ $doc['type_title'] }}</div>
    <div class="nomor">Nomor: {{ $doc['number'] }}</div>

    <p>
        Pada hari ini <strong>{{ $doc['issued_day'] }}</strong>, tanggal
        <strong>{{ $doc['issued_date'] }}</strong>, bertempat di
        <strong>{{ $doc['place'] }}</strong>, yang bertanda tangan di bawah ini:
    </p>

    <table class="pihak">
        <tr>
            <td class="no">1.</td>
            <td class="label">Nama</td>
            <td class="sep">:</td>
            <td><strong>{{ $doc['pejabat']['nama'] }}</strong></td>
        </tr>
        <tr>
            <td></td>
            <td class="label">Pangkat / Jabatan</td>
            <td class="sep">:</td>
            <td>{{ trim(($doc['pejabat']['pangkat'] ?? '').' / '.($doc['pejabat']['jabatan'] ?? ''), ' /') }}</td>
        </tr>
        @if(!empty($doc['pejabat']['nip']))
            <tr>
                <td></td>
                <td class="label">NIP</td>
                <td class="sep">:</td>
                <td>{{ $doc['pejabat']['nip'] }}</td>
            </tr>
        @endif
        <tr>
            <td></td>
            <td colspan="3" class="kecil">Selanjutnya disebut <strong>PIHAK PERTAMA</strong> (yang menyerahkan).</td>
        </tr>
    </table>

    <table class="pihak">
        <tr>
            <td class="no">2.</td>
            <td class="label">Nama</td>
            <td class="sep">:</td>
            <td><strong>{{ $doc['peminjam']['nama'] }}</strong></td>
        </tr>
        <tr>
            <td></td>
            <td class="label">Pangkat / Jabatan</td>
            <td class="sep">:</td>
            <td>{{ trim(($doc['peminjam']['pangkat'] ?? '').' / '.($doc['peminjam']['jabatan'] ?? ''), ' /') ?: '-' }}</td>
        </tr>
        <tr>
            <td></td>
            <td class="label">NRP / NIP</td>
            <td class="sep">:</td>
            <td>{{ $doc['peminjam']['badge'] ?: ($doc['peminjam']['nip'] ?: '-') }}</td>
        </tr>
        @if(!empty($doc['peminjam']['unit']))
            <tr>
                <td></td>
                <td class="label">Unit</td>
                <td class="sep">:</td>
                <td>{{ $doc['peminjam']['unit'] }}</td>
            </tr>
        @endif
        <tr>
            <td></td>
            <td colspan="3" class="kecil">Selanjutnya disebut <strong>PIHAK KEDUA</strong> (yang menerima).</td>
        </tr>
    </table>

    @if($doc['type'] === 'pengembalian')
        <p>
            PIHAK KEDUA telah mengembalikan kepada PIHAK PERTAMA barang yang sebelumnya dipinjam
            berdasarkan pengajuan nomor <strong>{{ $doc['loan_code'] }}</strong>, dengan rincian sebagai berikut:
        </p>
    @elseif($doc['type'] === 'serah_terima')
        <p>
            PIHAK PERTAMA telah menyerahkan kepada PIHAK KEDUA dan PIHAK KEDUA telah menerima barang
            berdasarkan pengajuan nomor <strong>{{ $doc['loan_code'] }}</strong>, dengan rincian sebagai berikut:
        </p>
    @else
        <p>
            PIHAK PERTAMA menyerahkan kepada PIHAK KEDUA dan PIHAK KEDUA menerima barang milik kantor
            untuk dipinjamkan (pinjam pakai) berdasarkan pengajuan nomor
            <strong>{{ $doc['loan_code'] }}</strong>, dengan rincian sebagai berikut:
        </p>
    @endif

    <table class="barang">
        <thead>
        <tr>
            <th style="width: 8mm;">No</th>
            <th style="width: 26mm;">Kode</th>
            <th>Nama Barang</th>
            <th style="width: 30mm;">Nomor Seri</th>
            <th style="width: 13mm;">Jumlah</th>
            <th style="width: 25mm;">Kondisi</th>
        </tr>
        </thead>
        <tbody>
        @foreach($doc['items'] as $index => $item)
            <tr>
                <td class="center">{{ $index + 1 }}</td>
                <td>{{ $item['code'] }}</td>
                <td>
                    {{ $item['name'] }}
                    @if(!empty($item['accessories']))
                        <div class="kecil">
                            Kelengkapan:
                            @foreach($item['accessories'] as $acc)
                                {{ $acc['name'] }} ({{ $acc['qty'] }}){{ !$loop->last ? ', ' : '' }}
                            @endforeach
                        </div>
                    @endif
                </td>
                <td>{{ $item['serial_number'] ?: ($item['registration_number'] ?: '-') }}</td>
                <td class="center">{{ $item['qty'] }}</td>
                <td class="center">{{ $item['condition'] ?? '-' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <p>
        <strong>Keperluan:</strong> {{ $doc['purpose'] }}
        @if(!empty($doc['destination']))
            <br><strong>Tempat penggunaan:</strong> {{ $doc['destination'] }}
        @endif
        @if($doc['type'] !== 'pengembalian')
            <br><strong>Jangka waktu:</strong> {{ $doc['start_date'] }} sampai dengan {{ $doc['due_date'] }}
        @endif
    </p>

    @if($doc['type'] === 'pinjam_pakai')
        <p><strong>Ketentuan pinjam pakai:</strong></p>
        <ol class="syarat">
            <li>PIHAK KEDUA wajib mengembalikan barang paling lambat tanggal {{ $doc['due_date'] }}.</li>
            <li>Barang hanya digunakan untuk keperluan dinas sesuai keperluan yang tercantum di atas.</li>
            <li>Kerusakan atau kehilangan barang selama masa pinjam menjadi tanggung jawab PIHAK KEDUA.</li>
            <li>PIHAK KEDUA dilarang memindahtangankan barang kepada pihak lain tanpa izin PIHAK PERTAMA.</li>
        </ol>
    @elseif($doc['type'] === 'pengembalian')
        <p>
            Barang telah diperiksa bersama dan dikembalikan dalam kondisi sebagaimana tercantum pada
            tabel di atas. Dengan demikian tanggung jawab PIHAK KEDUA atas barang tersebut dinyatakan selesai.
        </p>
    @endif

    <p>
        Demikian Berita Acara ini dibuat dengan sebenarnya dan penuh tanggung jawab untuk dipergunakan
        sebagaimana mestinya.
    </p>

    <p style="text-align: right; margin-top: 4mm;">
        {{ $doc['place'] }}, {{ $doc['issued_date'] }}
    </p>

    <table class="ttd">
        <tr>
            <td>
                <div><strong>PIHAK KEDUA</strong></div>
                <div class="kecil">{{ strtoupper($doc['type'] === 'pengembalian' ? 'Yang Mengembalikan' : 'Penerima') }}</div>
                <div class="ruang"></div>
                <div class="nama">{{ $doc['peminjam']['nama'] }}</div>
                <div>{{ trim(($doc['peminjam']['pangkat'] ?? '').' '.($doc['peminjam']['badge'] ?? '')) }}</div>
            </td>
            <td>
                <div><strong>PIHAK PERTAMA</strong></div>
                <div class="kecil">{{ strtoupper($doc['pejabat']['jabatan'] ?? 'Yang Menyerahkan') }}</div>
                <div class="ruang"></div>
                <div class="nama">{{ $doc['pejabat']['nama'] }}</div>
                <div>{{ trim(($doc['pejabat']['pangkat'] ?? '').' '.($doc['pejabat']['nip'] ?? '')) }}</div>
            </td>
        </tr>
    </table>

    <div class="qr-box">
        <table>
            <tr>
                <td style="width: 22mm;">
                    @if(!empty($doc['qr_data_uri']))
                        <img src="{{ $doc['qr_data_uri'] }}" class="qr-img" alt="QR Verifikasi">
                    @endif
                </td>
                <td>
                    <strong>Dokumen ini diterbitkan secara elektronik.</strong><br>
                    Keaslian dapat diverifikasi dengan memindai kode QR atau membuka:<br>
                    {{ $doc['verification_url'] }}
                </td>
            </tr>
        </table>
    </div>

    @if(!empty($doc['attachments']))
        <div class="lampiran">
            <div class="lampiran-judul">LAMPIRAN DOKUMENTASI FOTO</div>
            <div class="lampiran-sub">{{ $doc['type_title'] }} Nomor: {{ $doc['number'] }}</div>

            <p class="kecil">
                Foto berikut diambil otomatis oleh kamera kios pada saat pemindaian barcode
                sebagai bukti pendukung. Halaman ini merupakan lampiran, bukan bagian dari isi berita acara.
            </p>

            <table class="foto">
                @foreach(array_chunk($doc['attachments'], 2) as $row)
                    <tr>
                        @foreach($row as $photo)
                            <td>
                                @if(!empty($photo['data_uri']))
                                    <img src="{{ $photo['data_uri'] }}" alt="Dokumentasi">
                                @endif
                                <div class="foto-caption">{{ $photo['caption'] ?? '-' }}</div>
                            </td>
                        @endforeach
                        @if(count($row) === 1)
                            <td class="foto-kosong"></td>
                        @endif
                    </tr>
                @endforeach
            </table>
        </div>
    @endif
</body>
</html>

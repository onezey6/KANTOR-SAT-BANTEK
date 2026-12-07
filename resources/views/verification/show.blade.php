<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Keaslian Berita Acara — Ruang Logistik</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 flex items-center justify-center p-4 relative overflow-x-hidden">
    <div class="sal-bg-armor"></div>
    <img src="{{ asset('assets/images/logo-satuan.png') }}" alt="" class="sal-watermark" aria-hidden="true">

    <main class="w-full max-w-2xl sal-card sal-card-split rounded-2xl p-6 sm:p-8 space-y-6 relative z-10 shadow-2xl">
        <div class="flex items-center justify-between gap-3 border-b border-yellow-400/15 pb-4">
            <div class="flex items-center gap-3.5">
                <img src="{{ asset('assets/images/logo-satuan.png') }}" alt="Logo Satya Acitya Lokatara" class="w-12 h-12 object-contain shrink-0">
                <div>
                    <div class="font-mono text-xs text-yellow-400">VERIFIKASI DOKUMEN ELEKTRONIK // LOGISTIK</div>
                    <h1 class="mt-1 text-xl font-bold text-slate-50">Keaslian Berita Acara Logistik</h1>
                </div>
            </div>
            @if ($document)
                <span class="px-3 py-1 rounded-full bg-emerald-400/15 border border-emerald-400/40 text-emerald-400 text-xs font-semibold">
                    TERVERIFIKASI SAH
                </span>
            @else
                <span class="px-3 py-1 rounded-full bg-rose-500/15 border border-rose-500/40 text-rose-400 text-xs font-semibold">
                    TIDAK DITEMUKAN
                </span>
            @endif
        </div>

        @if ($document)
            @php $snap = $document->content_snapshot ?? []; @endphp
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div class="p-3.5 rounded-lg bg-slate-950 border border-slate-800">
                    <dt class="text-xs text-slate-400">Jenis &amp; Nomor Dokumen</dt>
                    <dd class="mt-1 font-mono text-cyan-400 font-semibold">{{ $document->number }}</dd>
                    <dd class="text-xs text-slate-300 mt-0.5">{{ $document->type->label() }}</dd>
                </div>
                <div class="p-3.5 rounded-lg bg-slate-950 border border-slate-800">
                    <dt class="text-xs text-slate-400">Status &amp; Tanggal Terbit</dt>
                    <dd class="mt-1 font-semibold text-emerald-400">{{ $document->status->label() }}</dd>
                    <dd class="text-xs text-slate-300 mt-0.5">{{ $document->issued_at?->locale('id')->translatedFormat('d F Y H:i') }} WIB</dd>
                </div>
                <div class="p-3.5 rounded-lg bg-slate-950 border border-slate-800">
                    <dt class="text-xs text-slate-400">Peminjam / Pihak Kedua</dt>
                    <dd class="mt-1 font-medium text-slate-100">{{ $snap['peminjam']['nama'] ?? $document->subject?->displayName() ?? '-' }}</dd>
                    <dd class="text-xs text-slate-400">{{ $snap['peminjam']['unit'] ?? '-' }}</dd>
                </div>
                <div class="p-3.5 rounded-lg bg-slate-950 border border-slate-800">
                    <dt class="text-xs text-slate-400">Kode Peminjaman &amp; Pejabat</dt>
                    <dd class="mt-1 font-mono text-xs text-slate-200">{{ $snap['loan_code'] ?? $document->loan?->code ?? '-' }}</dd>
                    <dd class="text-xs text-slate-400 mt-0.5">Penerbit: {{ $snap['issued_by'] ?? $document->issuer?->displayName() ?? '-' }}</dd>
                </div>
            </dl>

            @if (! empty($snap['items']))
                <div class="rounded-lg border border-slate-800 overflow-hidden">
                    <div class="px-4 py-2.5 bg-slate-950 text-xs font-medium text-slate-400 border-b border-slate-800">
                        Rincian Barang Tercatat pada Berita Acara ({{ count($snap['items']) }} item)
                    </div>
                    <div class="divide-y divide-slate-800 text-sm">
                        @foreach ($snap['items'] as $row)
                            <div class="px-4 py-2.5 flex items-center justify-between gap-3">
                                <div>
                                    <span class="font-mono text-xs text-cyan-400">{{ $row['code'] }}</span>
                                    <span class="text-slate-200 ml-2">{{ $row['name'] }}</span>
                                </div>
                                <div class="text-xs font-mono text-slate-300">{{ $row['qty'] }} unit &bull; {{ $row['condition'] ?? '-' }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @else
            <div class="p-4 rounded-lg bg-rose-950/40 border border-rose-500/30 text-sm text-rose-300">
                Kode verifikasi <span class="font-mono">{{ $code }}</span> tidak terdaftar pada arsip Berita Acara Ruang Logistik.
            </div>
        @endif

        <div class="text-xs text-slate-500 border-t border-slate-800 pt-4 flex items-center justify-between">
            <span>Kode QR: <span class="font-mono">{{ $code }}</span></span>
            <a href="{{ route('login') }}" class="text-cyan-400 hover:underline">Masuk ke Konsol</a>
        </div>
    </main>
</body>
</html>

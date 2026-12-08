<x-room-layout :room="$room" title="Terminal Scan Barcode — Ruang Logistik" header="Terminal Scan Barcode Masuk & Keluar" subheader="Scan barcode lewat Kamera Aktif, Scanner USB, atau Upload Foto Barcode">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-4 rounded-2xl sal-card">
            <div class="text-xs text-slate-400">Transaksi Masuk Hari Ini</div>
            <div class="mt-1.5 flex items-baseline justify-between">
                <span class="text-2xl font-bold font-mono text-emerald-400">{{ $todaySummary['in_count'] }}</span>
                <span class="text-xs font-mono text-slate-400">+{{ $todaySummary['in_qty'] }} unit</span>
            </div>
        </div>
        <div class="p-4 rounded-2xl sal-card">
            <div class="text-xs text-slate-400">Transaksi Keluar Hari Ini</div>
            <div class="mt-1.5 flex items-baseline justify-between">
                <span class="text-2xl font-bold font-mono text-yellow-400">{{ $todaySummary['out_count'] }}</span>
                <span class="text-xs font-mono text-slate-400">-{{ $todaySummary['out_qty'] }} unit</span>
            </div>
        </div>
        <div class="p-4 rounded-2xl sal-card">
            <div class="text-xs text-slate-400">Total Master Barang</div>
            <div class="mt-1.5 flex items-baseline justify-between">
                <span class="text-2xl font-bold font-mono text-slate-100">{{ $items->count() }}</span>
                <span class="text-xs font-mono text-slate-400">SKU aktif</span>
            </div>
        </div>
        <div class="p-4 rounded-2xl sal-card flex items-center justify-between gap-3">
            <div>
                <div class="text-xs text-slate-400">Laporan &amp; Ekspor</div>
                <div class="text-sm font-semibold text-slate-100 mt-0.5">Rekap Mutasi Scan</div>
            </div>
            <a href="{{ route('rooms.logistik.reports.index') }}" class="px-3 py-2 rounded-xl sal-btn-gradient text-xs font-bold whitespace-nowrap">
                Buka Laporan
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Panel Kamera & Form Scan -->
        <section class="lg:col-span-5 p-6 rounded-2xl sal-card sal-card-split space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-50">Pemindai Barcode Kamera &amp; USB</h2>
                    <p class="text-xs text-slate-400">Mendukung Code 128, Code 39, EAN-13, dan QR Code.</p>
                </div>
                <span id="cam-badge" class="px-2.5 py-1 rounded-full bg-slate-950 border border-slate-700 font-mono text-[11px] text-slate-400">Kamera Siaga</span>
            </div>

            <!-- Kotak Kamera Aktif (Html5Qrcode Lokal) -->
            <div class="p-3 rounded-2xl bg-slate-950/90 border border-yellow-400/25 space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" id="start-cam-btn" class="px-3.5 py-2 rounded-xl sal-btn-gradient text-xs font-bold cursor-pointer">
                        📷 Aktifkan Kamera Scan
                    </button>
                    <button type="button" id="stop-cam-btn" class="hidden px-3.5 py-2 rounded-xl bg-rose-500/20 border border-rose-500/40 text-xs font-semibold text-rose-300 cursor-pointer">
                        ⏹ Matikan Kamera
                    </button>
                    <label class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs text-slate-200 hover:border-yellow-400 cursor-pointer">
                        🖼 Scan dari Foto
                        <input type="file" id="barcode-file-input" accept="image/*" class="hidden">
                    </label>
                </div>

                <div id="camera-select-wrap" class="hidden">
                    <select id="camera-select" class="w-full px-3 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-xs text-slate-200"></select>
                </div>

                <div class="relative w-full rounded-xl overflow-hidden bg-slate-900 min-h-[220px] border border-emerald-500/20">
                    <div id="reader" class="w-full min-h-[220px] flex items-center justify-center text-xs text-slate-500">
                        Menyalakan kamera barcode otomatis...
                    </div>

                    <!-- Tactical Laser Scan Overlay -->
                    <div id="scan-hud-overlay" class="pointer-events-none absolute inset-0 z-10 flex items-center justify-center transition-opacity duration-300 opacity-90">
                        <!-- Subtle darkened outer vignette -->
                        <div class="absolute inset-0 bg-gradient-to-b from-slate-950/40 via-transparent to-slate-950/40"></div>

                        <!-- Target Reticle Box -->
                        <div id="scan-reticle" class="relative w-[78%] max-w-[280px] h-[145px] transition-all duration-200">
                            <!-- 4 Tactical Corners -->
                            <span class="absolute top-0 left-0 w-6 h-6 border-t-[3px] border-l-[3px] border-emerald-400 rounded-tl-md drop-shadow-[0_0_6px_rgba(16,185,129,0.9)]"></span>
                            <span class="absolute top-0 right-0 w-6 h-6 border-t-[3px] border-r-[3px] border-yellow-400 rounded-tr-md drop-shadow-[0_0_6px_rgba(250,204,21,0.9)]"></span>
                            <span class="absolute bottom-0 left-0 w-6 h-6 border-b-[3px] border-l-[3px] border-yellow-400 rounded-bl-md drop-shadow-[0_0_6px_rgba(250,204,21,0.9)]"></span>
                            <span class="absolute bottom-0 right-0 w-6 h-6 border-b-[3px] border-r-[3px] border-emerald-400 rounded-br-md drop-shadow-[0_0_6px_rgba(16,185,129,0.9)]"></span>

                            <!-- Sweeping Laser Line -->
                            <div id="scan-laser" class="sal-scan-laser absolute inset-x-2 h-[2px] rounded-full"></div>

                            <!-- Center Crosshair Dot -->
                            <div class="absolute inset-0 flex items-center justify-center">
                                <span class="w-2 h-2 rounded-full bg-yellow-400/50 animate-ping"></span>
                            </div>

                            <!-- Detected Flash Label -->
                            <div id="scan-flash-pill" class="hidden absolute inset-0 flex items-center justify-center bg-emerald-400/20 rounded-md">
                                <span class="px-3 py-1 rounded-full bg-emerald-400 text-slate-950 font-mono text-xs font-bold shadow-lg">TERBACA ✓</span>
                            </div>
                        </div>

                        <div class="absolute bottom-2 inset-x-0 text-center">
                            <span id="scan-hud-label" class="px-2.5 py-0.5 rounded-full bg-slate-950/75 border border-emerald-400/30 font-mono text-[10px] text-emerald-300 tracking-wider">
                                ARAHKAN BARCODE KE KOTAK BIDIK
                            </span>
                        </div>
                    </div>
                </div>
                <div id="reader-temp" class="hidden"></div>

                <style>
                    @keyframes salLaserSweep {
                        0% { top: 8px; opacity: 0.85; }
                        50% { top: calc(100% - 10px); opacity: 1; }
                        100% { top: 8px; opacity: 0.85; }
                    }
                    .sal-scan-laser {
                        background: linear-gradient(90deg, transparent 0%, #10b981 20%, #facc15 50%, #10b981 80%, transparent 100%);
                        box-shadow: 0 0 12px rgba(16, 185, 129, 0.95), 0 0 22px rgba(250, 204, 21, 0.65);
                        animation: salLaserSweep 2.1s ease-in-out infinite;
                    }
                    .sal-scan-laser.paused {
                        animation-play-state: paused;
                        opacity: 0.25;
                    }
                </style>

                <div class="flex items-center justify-between text-[11px] text-slate-400">
                    <span id="cam-status-text">Mendukung kamera laptop, webcam USB, &amp; kamera HP.</span>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer text-yellow-300 font-semibold">
                        <input type="checkbox" id="auto-submit-scan" checked class="rounded border-slate-700 bg-slate-900 text-yellow-400">
                        <span>Auto-Simpan Langsung</span>
                    </label>
                </div>
            </div>

            <div id="scan-feedback" class="hidden p-3.5 rounded-xl border text-xs font-medium"></div>

            <form id="terminal-scan-form" method="POST" action="{{ route('rooms.logistik.scan.process') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="scan_method" id="scan-method" value="scanner_device">

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1.5">Jenis Mutasi</label>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="cursor-pointer">
                            <input type="radio" name="movement_type" value="in" class="peer sr-only" @checked($initialMode === 'in')>
                            <div class="text-center py-2.5 px-3 rounded-xl border border-slate-700 bg-slate-950/80 text-xs font-bold text-slate-300 peer-checked:bg-emerald-500/20 peer-checked:border-emerald-400 peer-checked:text-emerald-300 transition">
                                📥 BARANG MASUK
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="movement_type" value="out" class="peer sr-only" @checked($initialMode === 'out')>
                            <div class="text-center py-2.5 px-3 rounded-xl border border-slate-700 bg-slate-950/80 text-xs font-bold text-slate-300 peer-checked:bg-yellow-400/20 peer-checked:border-yellow-400 peer-checked:text-yellow-300 transition">
                                📤 BARANG KELUAR
                            </div>
                        </label>
                    </div>
                </div>

                <div>
                    <label for="barcode-input" class="block text-xs font-medium text-slate-300 mb-1.5">Kode Barcode / Kode Barang</label>
                    <div class="flex gap-2">
                        <input
                            id="barcode-input"
                            name="barcode"
                            type="text"
                            value="{{ old('barcode', $preselectedBarcode) }}"
                            required
                            autofocus
                            autocomplete="off"
                            placeholder="Hasil scan kamera/USB muncul di sini..."
                            class="flex-1 px-3.5 py-2.5 rounded-xl bg-slate-950 border border-yellow-400/40 font-mono text-sm text-slate-100 focus:outline-none focus:border-yellow-400"
                        >
                        <button type="button" id="lookup-btn" class="px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-xs font-semibold text-slate-200 hover:border-yellow-400 cursor-pointer">
                            Cek
                        </button>
                    </div>
                </div>

                <details class="rounded-xl border border-slate-800 bg-slate-950/50 px-3.5 py-2.5">
                    <summary class="text-xs font-medium text-slate-400 cursor-pointer select-none hover:text-yellow-300">
                        Isian Opsional (Otomatis terisi dari data pemegang senjata)
                    </summary>
                    <div class="mt-3 space-y-3">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="scan-qty" class="block text-xs font-medium text-slate-300 mb-1.5">Jumlah (Qty)</label>
                                <input
                                    id="scan-qty"
                                    name="quantity"
                                    type="number"
                                    min="1"
                                    value="{{ old('quantity', 1) }}"
                                    required
                                    class="w-full px-3.5 py-2 rounded-xl bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100 focus:outline-none focus:border-yellow-400"
                                >
                            </div>
                            <div>
                                <label for="partner-name" class="block text-xs font-medium text-slate-300 mb-1.5">Pengantar / Penerima</label>
                                <input
                                    id="partner-name"
                                    name="partner_name"
                                    type="text"
                                    list="scan-personnel-list"
                                    value="{{ old('partner_name') }}"
                                    placeholder="Otomatis dari pemegang senjata / pilih personel"
                                    class="w-full px-3.5 py-2 rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100 focus:outline-none focus:border-yellow-400"
                                >
                                <datalist id="scan-personnel-list">
                                    @foreach ($personnelSuggestions as $person)
                                        <option value="{{ trim(($person['rank'] ? $person['rank'].' ' : '').$person['name']) }}">{{ $person['nrp'] ? 'NRP '.$person['nrp'] : '' }}</option>
                                    @endforeach
                                </datalist>
                            </div>
                        </div>

                        <div>
                            <label for="source-dest" class="block text-xs font-medium text-slate-300 mb-1.5">Sumber / Tujuan</label>
                            <input
                                id="source-dest"
                                name="source_destination"
                                type="text"
                                value="{{ old('source_destination') }}"
                                placeholder="Otomatis: Shift Piket 12 Jam / Gudang Senpi"
                                class="w-full px-3.5 py-2 rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100 focus:outline-none focus:border-yellow-400"
                            >
                        </div>

                        <div>
                            <label for="scan-notes" class="block text-xs font-medium text-slate-300 mb-1.5">Catatan (Opsional)</label>
                            <input
                                id="scan-notes"
                                name="notes"
                                type="text"
                                value="{{ old('notes') }}"
                                placeholder="Keterangan tambahan mutasi..."
                                class="w-full px-3.5 py-2 rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100 focus:outline-none focus:border-yellow-400"
                            >
                        </div>
                    </div>
                </details>

                <button type="submit" id="process-btn" class="w-full py-3 rounded-xl sal-btn-gradient font-bold text-sm cursor-pointer">
                    Proses &amp; Simpan Mutasi Scan
                </button>
            </form>
        </section>

        <!-- Preview Barang & Riwayat Terbaru -->
        <section class="lg:col-span-7 space-y-6">
            <div class="p-6 rounded-2xl sal-card space-y-4">
                <div class="flex items-center justify-between border-b border-yellow-400/15 pb-3">
                    <h2 class="text-base font-bold text-slate-100">Informasi Barang Terdeteksi</h2>
                    <span class="font-mono text-xs text-yellow-400">LOOKUP REALTIME</span>
                </div>

                <div id="lookup-empty" class="py-6 text-center text-sm text-slate-400">
                    Scan barcode lewat kamera atau masukkan kode barcode di sebelah kiri untuk melihat detail stok, lokasi rak, dan 5 mutasi terakhir.
                </div>

                <div id="lookup-result" class="hidden space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div id="res-code" class="font-mono text-xs text-yellow-400"></div>
                            <h3 id="res-name" class="text-lg font-bold text-slate-50 mt-0.5"></h3>
                            <div id="res-meta" class="text-xs text-slate-400 mt-1"></div>
                        </div>
                        <div class="px-4 py-2 rounded-xl bg-slate-950 border border-emerald-400/35 text-right">
                            <div class="text-[11px] text-slate-400">Stok Saat Ini</div>
                            <div id="res-qty" class="text-2xl font-bold font-mono text-emerald-400">0</div>
                        </div>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-slate-400 mb-2">5 Riwayat Mutasi Terakhir</div>
                        <div id="res-history" class="space-y-1.5 text-xs"></div>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl sal-card overflow-hidden">
                <div class="px-5 py-4 border-b border-yellow-400/15 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        <h2 id="recent-scans-title" class="text-base font-bold text-slate-100">Riwayat Scan Terbaru (Live)</h2>
                    </div>
                    <a href="{{ route('rooms.logistik.reports.index') }}" class="text-xs font-mono text-yellow-400 hover:underline">Lihat Semua &rarr;</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-950/80 text-slate-400 border-b border-yellow-400/15">
                            <tr>
                                <th class="px-4 py-3">Ref &amp; Waktu</th>
                                <th class="px-4 py-3">Barang</th>
                                <th class="px-4 py-3">Jenis</th>
                                <th class="px-4 py-3">Qty &amp; Stok</th>
                                <th class="px-4 py-3">Petugas</th>
                            </tr>
                        </thead>
                        <tbody id="recent-scans-body" class="divide-y divide-slate-800/70">
                            @forelse ($recentScans as $m)
                                <tr class="hover:bg-slate-800/30">
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <div class="font-mono text-yellow-400">{{ $m->reference_no }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $m->scanned_at?->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-slate-100">{{ $m->item?->name ?? '-' }}</div>
                                        <div class="font-mono text-[11px] text-slate-400">{{ $m->item?->barcode ?? $m->item?->code }}</div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        @if ($m->movement_type === 'in')
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-400/15 border border-emerald-400/35 text-emerald-300 font-mono">MASUK</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full bg-amber-400/15 border border-amber-400/35 text-amber-300 font-mono">KELUAR</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 font-mono whitespace-nowrap">
                                        <span class="font-bold text-slate-100">{{ $m->movement_type === 'in' ? '+' : '-' }}{{ $m->quantity }}</span>
                                        <span class="text-slate-400 ml-1">({{ $m->stock_before }} &rarr; {{ $m->stock_after }})</span>
                                    </td>
                                    <td class="px-4 py-3 text-slate-300 whitespace-nowrap">{{ $m->user?->displayName() ?? 'Sistem' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-slate-400">Belum ada transaksi scan barcode pada Ruang Logistik.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>

    <script src="{{ asset('assets/vendor/html5-qrcode/html5-qrcode.min.js') }}"></script>
    <script>
        (function () {
            const lookupUrl = @json(route('rooms.logistik.scan.lookup'));
            const processUrl = @json(route('rooms.logistik.scan.process'));
            const monitorUrl = @json(route('rooms.logistik.scan.monitor'));
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            const form = document.getElementById('terminal-scan-form');
            const barcodeInput = document.getElementById('barcode-input');
            const lookupBtn = document.getElementById('lookup-btn');
            const feedback = document.getElementById('scan-feedback');
            const emptyBox = document.getElementById('lookup-empty');
            const resultBox = document.getElementById('lookup-result');
            const tbody = document.getElementById('recent-scans-body');
            const autoSubmitCheck = document.getElementById('auto-submit-scan');

            const startCamBtn = document.getElementById('start-cam-btn');
            const stopCamBtn = document.getElementById('stop-cam-btn');
            const camBadge = document.getElementById('cam-badge');
            const camStatusText = document.getElementById('cam-status-text');
            const camSelectWrap = document.getElementById('camera-select-wrap');
            const camSelect = document.getElementById('camera-select');
            const fileInput = document.getElementById('barcode-file-input');
            const scanLaser = document.getElementById('scan-laser');
            const scanFlashPill = document.getElementById('scan-flash-pill');
            const scanHudLabel = document.getElementById('scan-hud-label');

            function setLaserActive(active, labelText) {
                if (scanLaser) {
                    scanLaser.classList.toggle('paused', !active);
                }
                if (scanHudLabel && labelText) {
                    scanHudLabel.textContent = labelText;
                }
            }

            function triggerScanFlash() {
                if (!scanFlashPill) return;
                scanFlashPill.classList.remove('hidden');
                setTimeout(function () {
                    scanFlashPill.classList.add('hidden');
                }, 700);
            }

            let html5Qr = null;
            let cameraRunning = false;
            let lastScannedCode = '';
            let lastScannedAt = 0;

            function beep(ok) {
                try {
                    const ctx = new (window.AudioContext || window.webkitAudioContext)();
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = ok ? 'sine' : 'sawtooth';
                    osc.frequency.value = ok ? 920 : 220;
                    gain.gain.value = 0.09;
                    osc.connect(gain); gain.connect(ctx.destination);
                    osc.start(); osc.stop(ctx.currentTime + (ok ? 0.12 : 0.25));
                } catch (e) {}
            }

            function showFeedback(type, text) {
                feedback.classList.remove('hidden', 'bg-emerald-950/60', 'border-emerald-400/40', 'text-emerald-300', 'bg-rose-950/60', 'border-rose-400/40', 'text-rose-300');
                if (type === 'ok') {
                    feedback.classList.add('bg-emerald-950/60', 'border-emerald-400/40', 'text-emerald-300');
                } else {
                    feedback.classList.add('bg-rose-950/60', 'border-rose-400/40', 'text-rose-300');
                }
                feedback.textContent = text;
            }

            async function doLookup() {
                const code = barcodeInput.value.trim();
                if (!code) return false;

                try {
                    const res = await fetch(lookupUrl + '?barcode=' + encodeURIComponent(code), {
                        headers: { 'Accept': 'application/json' },
                        credentials: 'same-origin'
                    });
                    const data = await res.json();
                    if (!res.ok || !data.found) {
                        emptyBox.classList.remove('hidden');
                        resultBox.classList.add('hidden');
                        showFeedback('err', data.message || 'Barang tidak ditemukan.');
                        beep(false);
                        return false;
                    }

                    const item = data.item;
                    emptyBox.classList.add('hidden');
                    resultBox.classList.remove('hidden');
                    document.getElementById('res-code').textContent = (item.barcode || item.code) + ' // ' + item.category_name;
                    document.getElementById('res-name').textContent = item.name;
                    let metaText = 'Lokasi: ' + item.storage_location + ' • Kondisi: ' + item.condition_label + ' • Status: ' + item.status_label;
                    if (item.is_weapon) {
                        metaText += ' • Keterangan: ' + (item.deployment_status || 'GUDANG');
                        if (item.holder_label) {
                            metaText += ' • Pemegang: ' + item.holder_label;
                        }
                    }
                    document.getElementById('res-meta').textContent = metaText;
                    document.getElementById('res-qty').textContent = item.is_weapon
                        ? (item.is_checked_out ? 'KELUAR' : 'DI GUDANG')
                        : (item.quantity + ' unit');

                    const hist = document.getElementById('res-history');
                    hist.innerHTML = '';
                    if (!item.last_movements || item.last_movements.length === 0) {
                        hist.innerHTML = '<div class="text-slate-500">Belum ada riwayat scan untuk barang ini.</div>';
                    } else {
                        item.last_movements.forEach(function (m) {
                            const row = document.createElement('div');
                            row.className = 'flex items-center justify-between px-3 py-1.5 rounded-lg bg-slate-950/75 border border-slate-800';
                            row.innerHTML = '<span class="font-mono text-yellow-400">' + m.reference_no + '</span>' +
                                '<span>' + (m.movement_type === 'in' ? '+MASUK ' : '-KELUAR ') + m.quantity + ' (Stok ' + m.stock_after + ')</span>' +
                                '<span class="text-slate-500">' + m.scanned_at + '</span>';
                            hist.appendChild(row);
                        });
                    }
                    return true;
                } catch (e) {
                    return false;
                }
            }

            async function submitMovement() {
                const btn = document.getElementById('process-btn');
                btn.disabled = true;
                btn.textContent = 'Menyimpan Mutasi...';

                try {
                    const res = await fetch(processUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: new FormData(form),
                        credentials: 'same-origin'
                    });
                    const data = await res.json();

                    if (!res.ok || !data.success) {
                        showFeedback('err', data.message || 'Gagal memproses scan barcode.');
                        beep(false);
                    } else {
                        showFeedback('ok', data.message);
                        beep(true);
                        await doLookup();
                        if (typeof refreshRecentScans === 'function') {
                            await refreshRecentScans();
                        }
                        barcodeInput.value = '';
                        barcodeInput.focus();
                    }
                } catch (e) {
                    form.submit();
                } finally {
                    btn.disabled = false;
                    btn.textContent = 'Proses & Simpan Mutasi Scan';
                }
            }

            async function handleDetectedBarcode(decodedText) {
                const now = Date.now();
                if (decodedText === lastScannedCode && (now - lastScannedAt) < 2200) {
                    return;
                }
                lastScannedCode = decodedText;
                lastScannedAt = now;

                barcodeInput.value = decodedText.trim();
                document.getElementById('scan-method').value = 'camera';
                camStatusText.textContent = 'Terbaca dari kamera: ' + decodedText.trim();
                triggerScanFlash();
                beep(true);

                const found = await doLookup();
                if (found && autoSubmitCheck.checked) {
                    await submitMovement();
                }
            }

            async function startCamera(deviceId) {
                if (typeof Html5Qrcode === 'undefined') {
                    camStatusText.textContent = 'Pustaka kamera lokal belum termuat.';
                    return;
                }
                if (!window.isSecureContext && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
                    camBadge.textContent = 'Butuh HTTPS';
                    camBadge.className = 'px-2.5 py-1 rounded-full bg-amber-500/20 border border-amber-400/40 font-mono text-[11px] text-amber-300';
                    camStatusText.textContent = 'Browser mewajibkan akses lewat http://127.0.0.1:8000, localhost, atau HTTPS agar kamera menyala.';
                    return;
                }
                if (cameraRunning && html5Qr) {
                    await html5Qr.stop().catch(function () {});
                    cameraRunning = false;
                }
                if (!html5Qr) {
                    html5Qr = new Html5Qrcode('reader');
                }

                const config = {
                    fps: 12,
                    qrbox: { width: 250, height: 140 },
                    aspectRatio: 1.5
                };

                camBadge.textContent = 'Menyalakan...';
                camBadge.className = 'px-2.5 py-1 rounded-full bg-amber-500/20 border border-amber-400/40 font-mono text-[11px] text-amber-300';
                camStatusText.textContent = 'Menyalakan kamera scan otomatis...';

                const candidates = [];
                let detectedCameras = [];

                if (deviceId) {
                    candidates.push(deviceId);
                } else {
                    try {
                        detectedCameras = await Html5Qrcode.getCameras();
                        if (detectedCameras && detectedCameras.length > 0) {
                            const preferred = detectedCameras.find(function (c) {
                                return /back|rear|environment/i.test(c.label || '');
                            }) || detectedCameras[0];
                            candidates.push(preferred.id);
                            detectedCameras.forEach(function (c) {
                                if (c.id !== preferred.id) {
                                    candidates.push(c.id);
                                }
                            });
                        }
                    } catch (e) {}

                    candidates.push({ facingMode: 'environment' });
                    candidates.push({ facingMode: 'user' });
                }

                let started = false;
                let lastError = null;
                let activeDeviceId = deviceId || null;

                for (let i = 0; i < candidates.length; i++) {
                    const target = candidates[i];
                    try {
                        await html5Qr.start(target, config, handleDetectedBarcode, function () {});
                        started = true;
                        if (typeof target === 'string') {
                            activeDeviceId = target;
                        }
                        break;
                    } catch (err) {
                        lastError = err;
                    }
                }

                if (started) {
                    cameraRunning = true;
                    startCamBtn.classList.add('hidden');
                    stopCamBtn.classList.remove('hidden');
                    camBadge.textContent = 'Kamera Aktif';
                    camBadge.className = 'px-2.5 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/40 font-mono text-[11px] text-emerald-300';
                    camStatusText.textContent = 'Kamera aktif — arahkan barcode ke kotak bidik.';
                    setLaserActive(true, 'SCANNER AKTIF • ARAHKAN BARCODE');

                    const populateCameras = function (cameras) {
                        if (cameras && cameras.length > 1) {
                            camSelectWrap.classList.remove('hidden');
                            camSelect.innerHTML = '';
                            cameras.forEach(function (c, idx) {
                                const opt = document.createElement('option');
                                opt.value = c.id;
                                opt.textContent = c.label || ('Kamera ' + (idx + 1));
                                if (activeDeviceId && c.id === activeDeviceId) opt.selected = true;
                                camSelect.appendChild(opt);
                            });
                        }
                    };

                    if (detectedCameras.length > 0) {
                        populateCameras(detectedCameras);
                    } else {
                        Html5Qrcode.getCameras().then(populateCameras).catch(function () {});
                    }
                } else {
                    camBadge.textContent = 'Kamera Gagal';
                    camBadge.className = 'px-2.5 py-1 rounded-full bg-rose-500/20 border border-rose-500/40 font-mono text-[11px] text-rose-300';
                    setLaserActive(false, 'KAMERA TIDAK AKTIF');
                    const errMsg = String(lastError || '');
                    if (/NotAllowed|Permission/i.test(errMsg)) {
                        camStatusText.textContent = 'Izin kamera diblokir browser. Klik ikon kamera/gembok di address bar lalu pilih Izinkan (Allow), kemudian klik Aktifkan Kamera.';
                    } else if (/NotFound|Requested device not found/i.test(errMsg)) {
                        camStatusText.textContent = 'Tidak ada webcam/kamera yang terdeteksi di perangkat ini. Anda tetap bisa pakai Scanner USB atau Scan dari Foto.';
                    } else if (/NotReadable|TrackStartError/i.test(errMsg)) {
                        camStatusText.textContent = 'Kamera sedang dipakai aplikasi lain (Zoom/Meet/Camera). Tutup aplikasi tersebut lalu klik Aktifkan Kamera.';
                    } else {
                        camStatusText.textContent = 'Gagal menyalakan kamera otomatis. Pastikan izin kamera diizinkan & webcam terhubung.';
                    }
                }
            }

            async function stopCamera() {
                if (cameraRunning && html5Qr) {
                    await html5Qr.stop().catch(function () {});
                    cameraRunning = false;
                }
                startCamBtn.classList.remove('hidden');
                stopCamBtn.classList.add('hidden');
                camBadge.textContent = 'Kamera Siaga';
                camBadge.className = 'px-2.5 py-1 rounded-full bg-slate-950 border border-slate-700 font-mono text-[11px] text-slate-400';
                camStatusText.textContent = 'Kamera dimatikan.';
                setLaserActive(false, 'KAMERA DIMATIKAN');
                document.getElementById('scan-method').value = 'scanner_device';
            }

            startCamBtn.addEventListener('click', function () { startCamera(); });
            stopCamBtn.addEventListener('click', stopCamera);
            camSelect.addEventListener('change', function () {
                if (camSelect.value) startCamera(camSelect.value);
            });

            fileInput.addEventListener('change', async function (e) {
                const file = e.target.files && e.target.files[0];
                if (!file || typeof Html5Qrcode === 'undefined') return;
                try {
                    const fileScanner = new Html5Qrcode('reader-temp');
                    const decoded = await fileScanner.scanFile(file, true);
                    await handleDetectedBarcode(decoded);
                } catch (err) {
                    showFeedback('err', 'Barcode tidak terbaca dari foto tersebut. Pastikan gambar jelas & tidak blur.');
                    beep(false);
                }
                fileInput.value = '';
            });

            lookupBtn.addEventListener('click', doLookup);
            barcodeInput.addEventListener('change', doLookup);
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                submitMovement();
            });

            if (barcodeInput.value.trim() !== '') {
                doLookup();
            }

            const recentTitle = document.getElementById('recent-scans-title');
            function selectedMovementMode() {
                const checked = form.querySelector('input[name="movement_type"]:checked');
                return checked ? checked.value : '';
            }

            function escScanHtml(str) {
                return String(str ?? '').replace(/[&<>"']/g, (ch) => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#39;',
                }[ch]));
            }

            async function refreshRecentScans() {
                const mode = selectedMovementMode();
                if (recentTitle) {
                    recentTitle.textContent = mode === 'in'
                        ? 'Riwayat Scan BARANG MASUK (Live)'
                        : (mode === 'out' ? 'Riwayat Scan BARANG KELUAR (Live)' : 'Riwayat Scan Terbaru (Live)');
                }
                try {
                    const url = monitorUrl + (mode ? ('?mode=' + encodeURIComponent(mode)) : '');
                    const res = await fetch(url, {
                        headers: { 'Accept': 'application/json' },
                        credentials: 'same-origin'
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (!tbody || !Array.isArray(data.recent_scans)) return;

                    if (data.recent_scans.length === 0) {
                        const emptyLabel = mode === 'in'
                            ? 'Belum ada riwayat scan BARANG MASUK.'
                            : (mode === 'out' ? 'Belum ada riwayat scan BARANG KELUAR.' : 'Belum ada transaksi scan barcode pada Ruang Logistik.');
                        tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-6 text-center text-slate-400">' + emptyLabel + '</td></tr>';
                        return;
                    }

                    tbody.innerHTML = data.recent_scans.map((m) => {
                        const isIn = m.movement_type === 'in';
                        const badgeClass = isIn
                            ? 'bg-emerald-400/15 border border-emerald-400/35 text-emerald-300'
                            : 'bg-amber-400/15 border border-amber-400/35 text-amber-300';
                        const sign = isIn ? '+' : '-';
                        return '<tr class="hover:bg-slate-800/30">' +
                            '<td class="px-4 py-3 whitespace-nowrap"><div class="font-mono text-yellow-400">' + escScanHtml(m.reference_no) + '</div><div class="text-[11px] text-slate-500">' + escScanHtml(m.scanned_at_table) + ' WIB</div></td>' +
                            '<td class="px-4 py-3"><div class="font-medium text-slate-100">' + escScanHtml(m.item_name) + '</div><div class="font-mono text-[11px] text-slate-400">' + escScanHtml(m.item_barcode || m.item_code) + '</div></td>' +
                            '<td class="px-4 py-3 whitespace-nowrap"><span class="px-2 py-0.5 rounded-full font-mono ' + badgeClass + '">' + (isIn ? 'MASUK' : 'KELUAR') + '</span></td>' +
                            '<td class="px-4 py-3 font-mono whitespace-nowrap"><span class="font-bold text-slate-100">' + sign + escScanHtml(m.quantity) + '</span> <span class="text-slate-400 ml-1">(' + escScanHtml(m.stock_before) + ' &rarr; ' + escScanHtml(m.stock_after) + ')</span></td>' +
                            '<td class="px-4 py-3 text-slate-300 whitespace-nowrap">' + escScanHtml(m.user_name) + '</td>' +
                            '</tr>';
                    }).join('');
                } catch (e) {}
            }

            form.querySelectorAll('input[name="movement_type"]').forEach(function (radio) {
                radio.addEventListener('change', refreshRecentScans);
            });
            refreshRecentScans();
            setInterval(refreshRecentScans, 3000);
            document.addEventListener('visibilitychange', function () {
                if (!document.hidden) refreshRecentScans();
            });
            window.addEventListener('focus', refreshRecentScans);

            // Auto-nyalakan kamera begitu halaman Terminal Scan Barcode dibuka
            setTimeout(function () {
                startCamera();
            }, 250);

            window.addEventListener('beforeunload', function () {
                if (cameraRunning && html5Qr) {
                    html5Qr.stop().catch(function () {});
                }
            });
        })();
    </script>
</x-room-layout>

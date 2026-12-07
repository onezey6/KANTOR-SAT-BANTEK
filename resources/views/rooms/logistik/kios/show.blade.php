<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $device->name }} — Kios Piket Logistik</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 relative overflow-x-hidden">
    <div class="sal-bg-armor"></div>
    <img src="{{ asset('assets/images/logo-satuan.png') }}" alt="" class="sal-watermark" aria-hidden="true">

    <header class="sticky top-0 z-30 bg-slate-950/85 backdrop-blur-md border-b border-yellow-400/20">
        <div class="h-1 w-full sal-split-bar"></div>
        <div class="h-16 px-4 sm:px-6 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <img src="{{ asset('assets/images/logo-satuan.png') }}" alt="Logo Satya Acitya Lokatara" class="w-10 h-10 object-contain shrink-0">
                <span class="px-2.5 py-1 rounded-md font-mono text-xs font-bold {{ $device->direction->value === 'keluar' ? 'bg-amber-400/15 border border-amber-400/40 text-amber-400' : 'bg-emerald-400/15 border border-emerald-400/40 text-emerald-400' }}">
                    {{ strtoupper($device->direction->label()) }}
                </span>
                <div class="min-w-0">
                    <div class="text-sm font-bold text-slate-100 truncate">{{ $device->name }}</div>
                    <div class="text-xs text-slate-400 truncate">Operator: {{ auth()->user()->displayName() }} &bull; Ambang Wajah: {{ number_format($faceThreshold, 2) }}</div>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div id="kios-clock" class="hidden sm:block font-mono text-sm text-yellow-400"></div>
                <form method="POST" action="{{ route('rooms.logistik.kios.shift.close', $device->token) }}" onsubmit="return confirm('Tutup shift piket saat ini?')">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-500/15 border border-rose-500/30 text-xs text-rose-300 hover:bg-rose-500/25 cursor-pointer">
                        Tutup Shift
                    </button>
                </form>
                <a href="{{ route('rooms.logistik.kios.index') }}" class="px-3 py-1.5 rounded-lg bg-slate-900/90 border border-yellow-400/25 text-xs text-slate-200 hover:border-yellow-400">
                    Kembali ke Ruang Logistik
                </a>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto p-4 sm:p-6 grid grid-cols-1 lg:grid-cols-12 gap-6 relative z-10">
        <section class="lg:col-span-5 space-y-4">
            <div class="p-4 rounded-2xl sal-card sal-card-split space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-300">Kamera Bukti &amp; Pengenalan Wajah (Lokal)</span>
                    <span id="face-status" class="px-2 py-0.5 rounded bg-slate-950 border border-slate-700 font-mono text-[11px] text-amber-400">Memuat model...</span>
                </div>

                <div class="relative aspect-4/3 bg-slate-950 rounded-lg overflow-hidden border border-slate-800">
                    <video id="kios-video" autoplay muted playsinline class="w-full h-full object-cover"></video>
                    <canvas id="kios-canvas" class="hidden"></canvas>
                    <div id="camera-status" class="absolute bottom-0 inset-x-0 px-3 py-1.5 bg-slate-950/80 text-xs text-slate-300">
                        Menyiapkan kamera...
                    </div>
                </div>

                <form id="scan-form" method="POST" action="{{ route('rooms.logistik.kios.scan', $device->token) }}" class="space-y-2.5">
                    @csrf
                    <input type="hidden" name="photo_data" id="photo-data">
                    <input type="hidden" name="face_descriptor" id="face-descriptor">
                    <label class="block text-xs text-slate-400">Scan Kartu Piket / NRP / Nomor Pengajuan / Barcode Barang:</label>
                    <div class="flex gap-2">
                        <input
                            id="scan-input"
                            name="code"
                            type="text"
                            required
                            autofocus
                            autocomplete="off"
                            placeholder="Arahkan scanner ke kartu atau barang..."
                            class="flex-1 px-3.5 py-2.5 rounded-lg bg-slate-950 border border-cyan-400/50 font-mono text-sm text-slate-100 focus:outline-none focus:border-cyan-400"
                        >
                        <button type="submit" id="scan-submit" class="px-4 py-2.5 rounded-lg sal-btn-gradient font-bold text-sm cursor-pointer">
                            Scan
                        </button>
                    </div>
                </form>
            </div>

            <div class="p-4 rounded-2xl sal-card text-xs text-slate-300 space-y-1">
                <div><strong>Alur {{ $device->direction->label() }}:</strong></div>
                @if ($device->direction->value === 'keluar')
                    <div>1. Scan kartu piket / NRP peminjam (wajah otomatis diperiksa).</div>
                    <div>2. Scan barcode barang satu per satu (foto bukti terekam otomatis).</div>
                    <div>3. Klik <strong>Selesaikan &amp; Terbitkan BA Serah Terima</strong>.</div>
                @else
                    <div>1. Scan kartu piket / nomor peminjaman yang sedang berjalan.</div>
                    <div>2. Scan barang kembali &amp; sesuaikan kondisi bila ada kerusakan.</div>
                    <div>3. Klik <strong>Selesaikan &amp; Terbitkan BA Pengembalian</strong>.</div>
                @endif
            </div>
        </section>

        <section class="lg:col-span-7 space-y-4">
            @if (! empty($state['message']))
                @php
                    $msgTone = match ($state['message']['type'] ?? 'info') {
                        'success' => 'bg-emerald-950/60 border-emerald-400/40 text-emerald-300',
                        'warning' => 'bg-amber-950/60 border-amber-400/40 text-amber-300',
                        'danger' => 'bg-rose-950/60 border-rose-500/40 text-rose-300',
                        default => 'bg-slate-900 border-slate-700 text-slate-200',
                    };
                @endphp
                <div class="p-4 rounded-xl border {{ $msgTone }} text-sm">
                    {{ $state['message']['text'] }}
                </div>
            @endif

            @if ($faceBlock)
                <div class="p-5 rounded-xl bg-rose-950/50 border border-rose-500/50 space-y-3">
                    <div class="text-sm font-bold text-rose-300">Peringatan Keamanan: Wajah Tidak Cocok ({{ $faceBlock['name'] }})</div>
                    <p class="text-xs text-rose-200">{{ $faceBlock['message'] }}</p>
                    <form method="POST" action="{{ route('rooms.logistik.kios.face.override', $device->token) }}" class="flex flex-col sm:flex-row gap-2">
                        @csrf
                        <input type="text" name="reason" required minlength="5" placeholder="Wajib isi alasan override operator (min. 5 karakter)..." class="flex-1 px-3 py-2 rounded-lg bg-slate-950 border border-rose-500/40 text-xs text-slate-100">
                        <button type="submit" class="px-4 py-2 rounded-lg bg-amber-400 hover:bg-amber-300 text-slate-950 font-semibold text-xs cursor-pointer">
                            Catat Override &amp; Scan Ulang
                        </button>
                    </form>
                </div>
            @endif

            <div class="p-5 rounded-2xl sal-card sal-card-split space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-800 pb-3">
                    <div>
                        <div class="text-xs text-slate-400">Personel Peminjam</div>
                        <div class="text-base font-semibold text-slate-100">{{ $person?->displayName() ?? 'Belum discan' }}</div>
                        @if ($face)
                            <div class="text-xs font-mono text-cyan-400 mt-0.5">{{ $face['message'] }}</div>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('rooms.logistik.kios.reset', $device->token) }}">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-300 hover:border-amber-400 cursor-pointer">
                            Reset Sesi Scan
                        </button>
                    </form>
                </div>

                @if (! $loan && $candidates->isNotEmpty())
                    <div class="space-y-2">
                        <div class="text-xs font-medium text-amber-300">Pilih Peminjaman Aktif ({{ $candidates->count() }}):</div>
                        @foreach ($candidates as $cand)
                            <form method="POST" action="{{ route('rooms.logistik.kios.loan', $device->token) }}" class="p-3 rounded-lg bg-slate-950 border border-slate-800 flex items-center justify-between gap-3">
                                @csrf
                                <input type="hidden" name="loan_id" value="{{ $cand->id }}">
                                <div>
                                    <div class="font-mono text-xs text-cyan-400">{{ $cand->code }} &bull; {{ $cand->loan_type->label() }}</div>
                                    <div class="text-xs text-slate-300">{{ $cand->purpose }} ({{ $cand->items->count() }} item)</div>
                                </div>
                                <button type="submit" class="px-3 py-1.5 rounded bg-cyan-400 text-slate-950 font-semibold text-xs cursor-pointer">Pilih</button>
                            </form>
                        @endforeach
                    </div>
                @endif

                @if ($loan)
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-sm font-bold text-cyan-400">{{ $loan->code }}</span>
                            <span class="text-xs text-slate-400">{{ $loan->purpose }}</span>
                        </div>

                        <div class="divide-y divide-slate-800 rounded-lg border border-slate-800 overflow-hidden">
                            @foreach ($progress as $row)
                                @php $line = $row['line']; $scanned = $row['scan'] !== null; @endphp
                                <div class="p-3.5 bg-slate-950/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="px-2 py-0.5 rounded font-mono text-[11px] {{ $scanned ? 'bg-emerald-400/15 text-emerald-400 border border-emerald-400/30' : 'bg-slate-900 text-slate-400 border border-slate-700' }}">
                                                {{ $scanned ? 'TERSCAN' : 'MENUNGGU' }}
                                            </span>
                                            <span class="font-mono text-xs text-cyan-400">{{ $line->item?->code }}</span>
                                        </div>
                                        <div class="text-sm font-medium text-slate-100 mt-1">{{ $line->item?->name }} ({{ $line->qty }} unit)</div>
                                    </div>

                                    @if ($device->direction->value === 'masuk' && $scanned)
                                        <form method="POST" action="{{ route('rooms.logistik.kios.condition', $device->token) }}">
                                            @csrf
                                            <input type="hidden" name="loan_item_id" value="{{ $line->id }}">
                                            <select name="condition" onchange="this.form.submit()" class="px-2.5 py-1.5 rounded bg-slate-900 border border-slate-700 text-xs text-slate-100">
                                                @foreach ($conditions as $val => $label)
                                                    <option value="{{ $val }}" @selected($row['condition'] === $val)>Kondisi: {{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        @if ($canFinish)
                            <form method="POST" action="{{ route('rooms.logistik.kios.finish', $device->token) }}">
                                @csrf
                                <button type="submit" class="w-full py-3 rounded-lg bg-emerald-400 hover:bg-emerald-300 text-slate-950 font-bold text-sm cursor-pointer">
                                    Selesaikan &amp; Terbitkan {{ $device->direction->finishDocumentType()->label() }}
                                </button>
                            </form>
                        @endif
                    </div>
                @endif

                @if ($document)
                    <div class="p-4 rounded-xl bg-emerald-950/50 border border-emerald-400/40 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="text-xs text-emerald-300">Dokumen Berita Acara Terbit</div>
                            <div class="font-mono text-sm font-bold text-slate-100">{{ $document->number }}</div>
                        </div>
                        <a href="{{ route('rooms.logistik.documents.show', $document->id) }}" target="_blank" class="px-4 py-2 rounded-lg bg-emerald-400 text-slate-950 font-semibold text-xs">
                            Cetak / Unduh BA PDF
                        </a>
                    </div>
                @endif
            </div>
        </section>
    </main>

    <script src="{{ asset('assets/vendor/face-api/face-api.min.js') }}"></script>
    <script>
        (function () {
            const modelUrl = @json(asset('assets/models'));
            const cameraId = @json($device->camera_device_id);
            const video = document.getElementById('kios-video');
            const canvas = document.getElementById('kios-canvas');
            const status = document.getElementById('camera-status');
            const faceStatus = document.getElementById('face-status');
            const form = document.getElementById('scan-form');
            const input = document.getElementById('scan-input');
            const photoInput = document.getElementById('photo-data');
            const descriptorInput = document.getElementById('face-descriptor');
            const clock = document.getElementById('kios-clock');

            let faceModelsReady = false;
            let submitting = false;

            function updateClock() {
                if (clock) {
                    clock.textContent = new Date().toLocaleTimeString('id-ID', { hour12: false }) + ' WIB';
                }
            }
            updateClock();
            setInterval(updateClock, 1000);

            async function loadFaceModels() {
                if (typeof faceapi === 'undefined') {
                    faceStatus.textContent = 'Wajah: pustaka tidak ada';
                    return;
                }
                try {
                    await faceapi.nets.tinyFaceDetector.loadFromUri(modelUrl);
                    await faceapi.nets.faceLandmark68Net.loadFromUri(modelUrl);
                    await faceapi.nets.faceRecognitionNet.loadFromUri(modelUrl);
                    faceModelsReady = true;
                    faceStatus.textContent = 'Wajah: siap offline';
                    faceStatus.className = 'px-2 py-0.5 rounded bg-emerald-400/15 border border-emerald-400/30 font-mono text-[11px] text-emerald-400';
                } catch (e) {
                    faceStatus.textContent = 'Wajah: model gagal';
                }
            }

            async function startCamera() {
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    status.textContent = 'Browser tidak mendukung kamera. Scan barcode tetap berfungsi.';
                    return;
                }
                try {
                    const videoConstraints = cameraId
                        ? { width: { ideal: 1280 }, height: { ideal: 720 }, deviceId: { exact: cameraId } }
                        : { width: { ideal: 1280 }, height: { ideal: 720 } };
                    const stream = await navigator.mediaDevices.getUserMedia({ audio: false, video: videoConstraints });
                    video.srcObject = stream;
                    await video.play().catch(function () {});
                    const track = stream.getVideoTracks()[0];
                    status.textContent = 'Kamera aktif: ' + (track && track.label ? track.label : 'webcam');
                } catch (e) {
                    status.textContent = 'Kamera tidak aktif. Scan barcode tetap berfungsi tanpa foto.';
                }
            }

            function capturePhoto() {
                if (!video.videoWidth || video.readyState < 2) {
                    return '';
                }
                canvas.width = 640;
                canvas.height = 480;
                const ctx = canvas.getContext('2d');
                ctx.drawImage(video, 0, 0, 640, 480);
                return canvas.toDataURL('image/jpeg', 0.72);
            }

            function detectDescriptor() {
                if (!faceModelsReady || !video.videoWidth || video.readyState < 2) {
                    return Promise.resolve(null);
                }
                const options = new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 });
                const detection = faceapi
                    .detectSingleFace(video, options)
                    .withFaceLandmarks()
                    .withFaceDescriptor()
                    .then(function (res) { return res ? Array.from(res.descriptor) : null; })
                    .catch(function () { return null; });

                return Promise.race([
                    detection,
                    new Promise(function (resolve) { setTimeout(function () { resolve(null); }, 1800); })
                ]);
            }

            form.addEventListener('submit', async function (event) {
                if (submitting) {
                    return;
                }
                event.preventDefault();
                if (input.value.trim() === '') {
                    return;
                }
                submitting = true;
                photoInput.value = capturePhoto();
                const desc = await detectDescriptor();
                descriptorInput.value = desc ? JSON.stringify(desc) : '';
                form.submit();
            });

            startCamera();
            loadFaceModels();
        })();
    </script>
</body>
</html>

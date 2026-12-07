<x-room-layout :room="$room" :title="'Daftarkan Wajah — ' . $person->displayName()" :header="'Pendaftaran Wajah: ' . $person->displayName()" subheader="Deteksi wajah lokal (tanpa internet/CDN) untuk menghasilkan 128-angka face descriptor">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <section class="lg:col-span-7 p-5 rounded-xl bg-slate-900 border border-slate-800 space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <div class="font-semibold text-slate-100">{{ $person->displayName() }}</div>
                    <div class="font-mono text-xs text-cyan-400">{{ $person->badge_code ?? $person->username }}</div>
                </div>
                <a href="{{ route('rooms.logistik.faces.index') }}" class="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-300">Kembali</a>
            </div>

            <div class="relative aspect-4/3 bg-slate-950 rounded-lg overflow-hidden border border-slate-800">
                <video id="face-video" autoplay muted playsinline class="w-full h-full object-cover"></video>
                <div id="face-overlay" class="absolute bottom-0 inset-x-0 p-2.5 bg-slate-950/80 text-xs text-slate-200">
                    Kamera belum aktif. Klik Nyalakan Kamera atau Unggah Foto.
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <button id="face-start" type="button" class="px-3.5 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-cyan-400 cursor-pointer">Nyalakan Kamera</button>
                <button id="face-capture" type="button" disabled class="px-3.5 py-2 rounded-lg bg-cyan-400 text-slate-950 font-semibold text-xs disabled:opacity-40 cursor-pointer">Ambil Wajah</button>
                <label class="px-3.5 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-200 cursor-pointer">
                    Unggah Foto
                    <input id="face-file" type="file" accept="image/*" hidden>
                </label>
            </div>

            <div id="face-status" class="p-3 rounded-lg bg-slate-950 border border-slate-800 text-xs text-slate-300">
                Memuat model pengenalan wajah lokal...
            </div>
            <img id="face-source" alt="Sumber" class="hidden">
        </section>

        <section class="lg:col-span-5 space-y-4">
            <div class="p-5 rounded-xl bg-slate-900 border border-slate-800 space-y-4">
                <h2 class="text-base font-semibold text-slate-100">Pratinjau &amp; Simpan</h2>
                <div class="flex items-center gap-4">
                    <div class="w-28 h-28 rounded-lg bg-slate-950 border border-slate-800 overflow-hidden flex items-center justify-center shrink-0">
                        <img id="face-preview" alt="Pratinjau" class="hidden w-full h-full object-cover">
                        <span id="face-empty" class="text-[11px] text-slate-500 text-center px-2">Belum ada gambar</span>
                    </div>
                    <p class="text-xs text-slate-400">
                        Pastikan wajah menghadap lurus ke kamera, pencahayaan cukup, dan hanya satu orang dalam bingkai.
                    </p>
                </div>

                <form method="POST" action="{{ route('rooms.logistik.faces.store', $person->id) }}">
                    @csrf
                    <input type="hidden" name="descriptor" id="input-descriptor">
                    <input type="hidden" name="photo_data" id="input-photo">
                    <button id="face-save" type="submit" disabled class="w-full py-2.5 rounded-lg bg-emerald-400 hover:bg-emerald-300 text-slate-950 font-semibold text-sm disabled:opacity-40 cursor-pointer">
                        Simpan Data Wajah ke Private Storage
                    </button>
                </form>
            </div>

            @if ($person->hasFace() && $person->facePhotoUrl())
                <div class="p-5 rounded-xl bg-slate-900 border border-slate-800 flex items-center gap-4">
                    <img src="{{ $person->facePhotoUrl() }}" alt="Wajah Tersimpan" class="w-20 h-20 rounded-lg object-cover border border-slate-700">
                    <div class="text-xs text-slate-300">
                        <div class="font-semibold text-emerald-400">Wajah Referensi Tersimpan</div>
                        <div class="text-slate-400 mt-0.5">{{ $person->face_enrolled_at?->format('d/m/Y H:i') }}</div>
                    </div>
                </div>
            @endif
        </section>
    </div>

    <script src="{{ asset('assets/vendor/face-api/face-api.min.js') }}"></script>
    <script>
        (function () {
            const modelUrl = @json(asset('assets/models'));
            const video = document.getElementById('face-video');
            const overlay = document.getElementById('face-overlay');
            const statusBox = document.getElementById('face-status');
            const preview = document.getElementById('face-preview');
            const emptyBox = document.getElementById('face-empty');
            const sourceImg = document.getElementById('face-source');
            const startBtn = document.getElementById('face-start');
            const captureBtn = document.getElementById('face-capture');
            const saveBtn = document.getElementById('face-save');
            const fileInput = document.getElementById('face-file');
            const inputDescriptor = document.getElementById('input-descriptor');
            const inputPhoto = document.getElementById('input-photo');

            let stream = null;
            let modelsReady = false;

            async function loadModels() {
                if (typeof faceapi === 'undefined') {
                    statusBox.textContent = 'Pustaka face-api.min.js tidak ditemukan.';
                    return;
                }
                try {
                    await faceapi.nets.tinyFaceDetector.loadFromUri(modelUrl);
                    await faceapi.nets.faceLandmark68Net.loadFromUri(modelUrl);
                    await faceapi.nets.faceRecognitionNet.loadFromUri(modelUrl);
                    modelsReady = true;
                    statusBox.textContent = 'Model wajah lokal siap. Nyalakan kamera atau unggah foto.';
                    captureBtn.disabled = !stream;
                } catch (err) {
                    statusBox.textContent = 'Gagal memuat model wajah lokal.';
                }
            }

            async function startCamera() {
                try {
                    stream = await navigator.mediaDevices.getUserMedia({ audio: false, video: { width: { ideal: 1280 }, height: { ideal: 720 }, facingMode: 'user' } });
                    video.srcObject = stream;
                    await video.play().catch(function () {});
                    overlay.textContent = 'Kamera aktif. Posisikan wajah lurus di tengah bingkai.';
                    captureBtn.disabled = !modelsReady;
                } catch (e) {
                    overlay.textContent = 'Kamera gagal diaktifkan. Gunakan Unggah Foto sebagai alternatif.';
                }
            }

            function cropFace(source, box, sw, sh) {
                const side = Math.min(Math.max(box.width, box.height) * 1.5, Math.min(sw, sh));
                let sx = Math.max(0, Math.min(sw - side, box.x + box.width / 2 - side / 2));
                let sy = Math.max(0, Math.min(sh - side, box.y + box.height / 2 - side / 2));
                const canvas = document.createElement('canvas');
                canvas.width = 400;
                canvas.height = 400;
                canvas.getContext('2d').drawImage(source, sx, sy, side, side, 0, 0, 400, 400);
                return canvas.toDataURL('image/jpeg', 0.85);
            }

            async function detectFrom(source, sw, sh) {
                if (!modelsReady) {
                    return;
                }
                statusBox.textContent = 'Mendeteksi wajah...';
                const options = new faceapi.TinyFaceDetectorOptions({ inputSize: 416, scoreThreshold: 0.5 });
                const res = await faceapi.detectSingleFace(source, options).withFaceLandmarks().withFaceDescriptor();
                if (!res) {
                    statusBox.textContent = 'Wajah tidak terdeteksi. Pastikan cahaya cukup dan wajah terlihat jelas.';
                    return;
                }
                const photo = cropFace(source, res.detection.box, sw, sh);
                inputDescriptor.value = JSON.stringify(Array.from(res.descriptor));
                inputPhoto.value = photo;
                preview.src = photo;
                preview.classList.remove('hidden');
                emptyBox.classList.add('hidden');
                saveBtn.disabled = false;
                statusBox.textContent = 'Wajah terdeteksi (' + Math.round(res.detection.score * 100) + '%). Klik Simpan Data Wajah.';
            }

            startBtn.addEventListener('click', startCamera);
            captureBtn.addEventListener('click', function () {
                if (video.videoWidth && video.readyState >= 2) {
                    detectFrom(video, video.videoWidth, video.videoHeight);
                }
            });
            fileInput.addEventListener('change', function () {
                const file = fileInput.files && fileInput.files[0];
                if (!file) return;
                const url = URL.createObjectURL(file);
                sourceImg.onload = function () {
                    detectFrom(sourceImg, sourceImg.naturalWidth, sourceImg.naturalHeight).finally(function () { URL.revokeObjectURL(url); });
                };
                sourceImg.src = url;
            });

            loadModels();
        })();
    </script>
</x-room-layout>

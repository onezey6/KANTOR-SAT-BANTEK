<x-room-layout :room="$room" title="Dokumentasi & Fungsi Umum — Ruangan PID" header="Ruangan PID (Dokumentasi & Informasi)" subheader="Upload foto, video, dan media kegiatan berdasarkan jenis kegiatan & fungsi umum PID">
    <!-- Ringkasan Media PID -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('rooms.pid.index') }}" class="p-4 rounded-2xl sal-card hover:border-yellow-400/50 transition">
            <div class="text-xs text-slate-400">Total Media &amp; Data PID</div>
            <div class="mt-1.5 text-2xl font-bold font-mono text-yellow-400">{{ $summary['total'] }}</div>
        </a>
        <a href="{{ route('rooms.pid.index', ['media_type' => 'foto']) }}" class="p-4 rounded-2xl sal-card hover:border-emerald-400/50 transition">
            <div class="text-xs text-slate-400">Dokumentasi Foto</div>
            <div class="mt-1.5 text-2xl font-bold font-mono text-emerald-400">{{ $summary['foto'] }}</div>
        </a>
        <a href="{{ route('rooms.pid.index', ['media_type' => 'video']) }}" class="p-4 rounded-2xl sal-card hover:border-yellow-400/50 transition">
            <div class="text-xs text-slate-400">Dokumentasi Video</div>
            <div class="mt-1.5 text-2xl font-bold font-mono text-amber-300">{{ $summary['video'] }}</div>
        </a>
        <a href="{{ route('rooms.pid.index', ['media_type' => 'dokumen']) }}" class="p-4 rounded-2xl sal-card hover:border-emerald-400/50 transition">
            <div class="text-xs text-slate-400">Dokumen &amp; Rilis Media</div>
            <div class="mt-1.5 text-2xl font-bold font-mono text-slate-100">{{ $summary['dokumen'] }}</div>
        </a>
    </div>

    <!-- Filter Kegiatan & Tombol Upload Foto/Video -->
    <div class="p-4 rounded-2xl sal-card space-y-4">
        <form id="pid-filter-form" method="GET" action="{{ route('rooms.pid.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
            <div class="lg:col-span-3">
                <input id="pid-search-input" type="text" name="q" value="{{ $search }}" placeholder="Cari judul / lokasi / kegiatan..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100 focus:outline-none focus:border-yellow-400">
            </div>
            <div class="lg:col-span-3">
                <select name="activity_type" onchange="this.form.submit()" class="w-full px-3 py-2.5 rounded-xl bg-slate-950 border border-yellow-400/35 text-xs text-slate-100 focus:outline-none focus:border-yellow-400">
                    <option value="">-- Untuk Kegiatan Apa (Semua) --</option>
                    @foreach ($activityOptions as $act)
                        <option value="{{ $act }}" @selected($selectedActivityType === $act)>{{ $act }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <select name="media_type" onchange="this.form.submit()" class="w-full px-3 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100 focus:outline-none focus:border-yellow-400">
                    <option value="">Semua Media</option>
                    <option value="foto" @selected($selectedMediaType === 'foto')>Foto</option>
                    <option value="video" @selected($selectedMediaType === 'video')>Video</option>
                    <option value="dokumen" @selected($selectedMediaType === 'dokumen')>Dokumen / PDF</option>
                    <option value="lainnya" @selected($selectedMediaType === 'lainnya')>Media Lainnya</option>
                </select>
            </div>
            <div class="lg:col-span-2">
                <select name="category" onchange="this.form.submit()" class="w-full px-3 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100 focus:outline-none focus:border-yellow-400">
                    <option value="">Semua Fungsi PID</option>
                    <option value="dokumentasi" @selected($selectedCategory === 'dokumentasi')>Dokumentasi</option>
                    <option value="rilis_media" @selected($selectedCategory === 'rilis_media')>Rilis Media</option>
                    <option value="informasi_publik" @selected($selectedCategory === 'informasi_publik')>Informasi Publik</option>
                    <option value="permohonan_info" @selected($selectedCategory === 'permohonan_info')>Permohonan Info</option>
                    <option value="umum" @selected($selectedCategory === 'umum')>Fungsi Umum PID</option>
                </select>
            </div>
            <div class="lg:col-span-2 flex items-center justify-end gap-2">
                @if ($search !== '' || $selectedActivityType !== '' || $selectedMediaType !== '' || $selectedCategory !== '' || $selectedStatus !== '')
                    <a href="{{ route('rooms.pid.index') }}" class="px-2.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-300 hover:border-yellow-400">Reset</a>
                @endif
                <button type="button" onclick="document.getElementById('pid-add-panel').classList.toggle('hidden')" class="flex-1 px-3 py-2.5 rounded-xl sal-btn-gradient text-xs font-bold whitespace-nowrap cursor-pointer">
                    + Upload Foto / Video
                </button>
            </div>
        </form>

        <!-- Form Upload Multi Foto / Video / Media (Tersembunyi Default) -->
        <div id="pid-add-panel" class="hidden pt-4 border-t border-yellow-400/15 space-y-3">
            <form id="pid-upload-form" method="POST" action="{{ route('rooms.pid.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
                @csrf
                <div class="lg:col-span-4">
                    <label for="pid-activity-input" class="block text-[11px] text-slate-300 mb-1">Untuk Kegiatan Apa * (Ketik Bebas / Pilih Saran)</label>
                    <input
                        id="pid-activity-input"
                        type="text"
                        name="activity_type"
                        list="pid-activity-datalist"
                        required
                        placeholder="Ketik nama kegiatan, misal: Kunjungan Kerja..."
                        class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-yellow-400/35 text-xs text-slate-100 focus:outline-none focus:border-yellow-400"
                    >
                    <datalist id="pid-activity-datalist">
                        @foreach ($activityOptions as $act)
                            @if ($act !== 'Lainnya')
                                <option value="{{ $act }}"></option>
                            @endif
                        @endforeach
                    </datalist>
                </div>
                <div class="lg:col-span-5">
                    <label class="block text-[11px] text-slate-300 mb-1">Judul Dokumentasi / Media *</label>
                    <input type="text" name="title" required placeholder="Misal: Apel Gabungan Satbantek" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                </div>
                <div class="lg:col-span-3">
                    <label class="block text-[11px] text-slate-300 mb-1">Tanggal</label>
                    <input type="date" name="event_date" value="{{ now('Asia/Jakarta')->toDateString() }}" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                </div>
                <div class="lg:col-span-3">
                    <label class="block text-[11px] text-slate-300 mb-1">Fungsi PID *</label>
                    <select name="category" required class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                        <option value="dokumentasi">Dokumentasi Kegiatan</option>
                        <option value="rilis_media">Rilis Media &amp; Humas</option>
                        <option value="informasi_publik">Informasi Publik (PPID)</option>
                        <option value="permohonan_info">Permohonan Informasi</option>
                        <option value="umum">Fungsi Umum PID</option>
                    </select>
                </div>
                <div class="lg:col-span-3">
                    <label class="block text-[11px] text-slate-300 mb-1">Lokasi Kegiatan</label>
                    <input type="text" name="location" placeholder="Mako Satbantek / Lapangan" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-[11px] text-slate-300 mb-1">Status *</label>
                    <select name="status" required class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                        <option value="terverifikasi">Terverifikasi</option>
                        <option value="publik">Siap Publikasi</option>
                        <option value="draft">Draft</option>
                        <option value="arsip">Arsip</option>
                    </select>
                </div>
                <div class="lg:col-span-4">
                    <label class="block text-[11px] text-slate-300 mb-1">Pilih Foto / Video / Media (Otomatis Antre Aman Banyak File)</label>
                    <input id="pid-files-input" type="file" name="files[]" multiple accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx" class="w-full px-2.5 py-1.5 rounded-xl bg-slate-950 border border-yellow-400/30 text-xs text-slate-200 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:bg-yellow-400/20 file:text-yellow-300">
                </div>
                <div class="lg:col-span-7">
                    <label class="block text-[11px] text-slate-300 mb-1">Keterangan / Narasi</label>
                    <input type="text" name="description" placeholder="Catatan singkat kegiatan untuk rilis atau arsip..." class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                </div>
                <div class="lg:col-span-2 flex items-end">
                    <button id="pid-upload-btn" type="submit" class="w-full py-2 px-3 rounded-xl sal-btn-gradient text-xs font-bold cursor-pointer">Unggah &amp; Simpan</button>
                </div>
            </form>

            <!-- Progress Bar Upload Bertahap -->
            <div id="pid-progress-wrap" class="hidden p-3.5 rounded-xl bg-slate-950/90 border border-emerald-400/35 space-y-2">
                <div class="flex items-center justify-between text-xs">
                    <span id="pid-progress-text" class="font-mono text-emerald-300">Menyiapkan unggahan...</span>
                    <span id="pid-progress-pct" class="font-mono font-bold text-yellow-300">0%</span>
                </div>
                <div class="w-full h-2.5 rounded-full bg-slate-900 overflow-hidden border border-slate-800">
                    <div id="pid-progress-bar" class="h-full w-0 bg-gradient-to-r from-emerald-500 to-amber-400 transition-all duration-200"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const input = document.getElementById('pid-search-input');
            const form = document.getElementById('pid-filter-form');
            if (input && form) {
                let timer = null;
                input.addEventListener('input', function () {
                    clearTimeout(timer);
                    timer = setTimeout(function () { form.submit(); }, 450);
                });
            }

            // Chunked / Sequential Upload Queue (bypasses PHP max_file_uploads=20 & post_max_size=40M)
            const uploadForm = document.getElementById('pid-upload-form');
            const filesInput = document.getElementById('pid-files-input');
            const uploadBtn = document.getElementById('pid-upload-btn');
            const progWrap = document.getElementById('pid-progress-wrap');
            const progText = document.getElementById('pid-progress-text');
            const progPct = document.getElementById('pid-progress-pct');
            const progBar = document.getElementById('pid-progress-bar');

            if (uploadForm && filesInput) {
                uploadForm.addEventListener('submit', async function (event) {
                    const files = Array.from(filesInput.files || []);
                    if (files.length <= 1) {
                        return; // standard single/zero file submit
                    }
                    event.preventDefault();

                    const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                    const baseEntries = [];
                    for (const [k, v] of new FormData(uploadForm).entries()) {
                        if (k !== 'files[]') {
                            baseEntries.push([k, v]);
                        }
                    }

                    uploadBtn.disabled = true;
                    uploadBtn.textContent = 'Mengunggah...';
                    progWrap.classList.remove('hidden');

                    let uploaded = 0;
                    let failed = 0;
                    const total = files.length;

                    // Upload 1 file per request so even 60-200 large photos/videos never hit PHP limits
                    for (let i = 0; i < total; i++) {
                        const fd = new FormData();
                        for (const [k, v] of baseEntries) {
                            fd.append(k, v);
                        }
                        fd.append('files[]', files[i]);
                        fd.append('batch_offset', String(i));
                        fd.append('total_count', String(total));

                        progText.textContent = 'Mengunggah file ' + (i + 1) + ' / ' + total + ': ' + files[i].name;

                        try {
                            const res = await fetch(uploadForm.action, {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'X-CSRF-TOKEN': csrf
                                },
                                body: fd,
                                credentials: 'same-origin'
                            });
                            if (res.ok) {
                                uploaded++;
                            } else {
                                failed++;
                            }
                        } catch (err) {
                            failed++;
                        }

                        const pct = Math.round(((i + 1) / total) * 100);
                        progBar.style.width = pct + '%';
                        progPct.textContent = pct + '%';
                    }

                    progText.textContent = failed === 0
                        ? 'Selesai! ' + uploaded + ' file berhasil diunggah. Memuat ulang...'
                        : 'Selesai: ' + uploaded + ' berhasil, ' + failed + ' gagal (ukuran > 40MB). Memuat ulang...';

                    setTimeout(function () {
                        window.location.reload();
                    }, 700);
                });
            }
        })();
    </script>

    <!-- Galeri Visual Foto, Video & Media PID -->
    <section class="space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-100">Galeri Dokumentasi &amp; Media PID ({{ $contents->total() }} item)</h2>
            <span class="font-mono text-xs text-emerald-400">PENYIMPANAN PRIVAT PID</span>
        </div>

        @if ($contents->isEmpty())
            <div class="p-10 rounded-2xl sal-card text-center text-sm text-slate-400">
                Belum ada foto, video, atau media yang cocok. Klik tombol <strong>+ Upload Foto / Video</strong> di atas untuk menambahkan dokumentasi.
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach ($contents as $item)
                    <article class="rounded-2xl sal-card sal-card-split flex flex-col justify-between overflow-hidden">
                        <div>
                            <!-- Preview Media Langsung -->
                            <div class="aspect-video bg-slate-950 border-b border-yellow-400/15 flex items-center justify-center overflow-hidden relative">
                                @if ($item->file_path && $item->isPreviewableImage())
                                    <a href="{{ route('rooms.pid.preview', $item) }}" target="_blank" class="w-full h-full block">
                                        <img src="{{ route('rooms.pid.preview', $item) }}" alt="{{ $item->title }}" class="w-full h-full object-cover hover:scale-105 transition duration-300">
                                    </a>
                                @elseif ($item->file_path && $item->isPreviewableVideo())
                                    <video controls preload="metadata" class="w-full h-full object-cover bg-black">
                                        <source src="{{ route('rooms.pid.preview', $item) }}" type="{{ $item->mime_type }}">
                                    </video>
                                @else
                                    <div class="text-center p-4">
                                        <div class="font-mono text-xs font-bold text-yellow-400 uppercase">{{ $item->media_type }}</div>
                                        <div class="text-[11px] text-slate-400 mt-1 truncate max-w-[220px]">{{ $item->original_name ?? 'Tanpa berkas' }}</div>
                                    </div>
                                @endif
                                <span class="absolute top-2.5 left-2.5 px-2 py-0.5 rounded-full bg-slate-950/85 border border-yellow-400/35 font-mono text-[10px] text-yellow-300">
                                    {{ $item->activity_type ?? 'Umum' }}
                                </span>
                            </div>

                            <div class="p-4 space-y-2">
                                <div class="flex items-center justify-between gap-2 text-[11px]">
                                    <span class="font-mono text-emerald-300">{{ $item->categoryLabel() }}</span>
                                    <span class="font-mono text-slate-400">{{ $item->event_date?->format('d/m/Y') ?? '-' }}</span>
                                </div>
                                <h3 class="text-sm font-bold text-slate-50 line-clamp-2">{{ $item->title }}</h3>
                                @if ($item->location || $item->description)
                                    <p class="text-xs text-slate-400 line-clamp-2">
                                        {{ $item->location ? $item->location . ' • ' : '' }}{{ $item->description }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        <div class="px-4 py-3 border-t border-yellow-400/15 bg-slate-950/50 flex items-center justify-between gap-2">
                            <form method="POST" action="{{ route('rooms.pid.status', $item) }}">
                                @csrf
                                @method('PATCH')
                                <select name="status" onchange="this.form.submit()" class="px-2 py-1 rounded-lg bg-slate-900 border border-slate-700 text-[11px] text-slate-200">
                                    <option value="draft" @selected($item->status === 'draft')>Draft</option>
                                    <option value="terverifikasi" @selected($item->status === 'terverifikasi')>Terverifikasi</option>
                                    <option value="publik" @selected($item->status === 'publik')>Siap Publikasi</option>
                                    <option value="arsip" @selected($item->status === 'arsip')>Arsip</option>
                                </select>
                            </form>

                            <div class="flex items-center gap-1.5">
                                @if ($item->file_path)
                                    <a href="{{ route('rooms.pid.download', $item) }}" class="px-2.5 py-1 rounded-lg bg-emerald-500/15 border border-emerald-400/35 text-[11px] text-emerald-300">Unduh</a>
                                @endif
                                <form method="POST" action="{{ route('rooms.pid.destroy', $item) }}" onsubmit="return confirm('Hapus konten PID ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-500/15 border border-rose-500/30 text-[11px] text-rose-300 cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        @if ($contents->hasPages())
            <div class="pt-2">
                {{ $contents->links() }}
            </div>
        @endif
    </section>
</x-room-layout>

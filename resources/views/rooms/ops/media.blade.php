<x-room-layout :room="$room" title="Pemantauan Kegiatan, Foto, Video & Dokumentasi — Ruang Ops" header="Pemantauan Kegiatan Terlaksana & Paket Dokumentasi Pimpinan" subheader="Pengumpulan foto & video kegiatan tersusun per tanggal, unggah paket dokumentasi PDF/PowerPoint, serta kirim laporan dokumentasi ke pimpinan">
    <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="p-4 rounded-xl bg-slate-900 border border-slate-800">
            <div class="text-xs text-slate-400">Total Item Dokumentasi</div>
            <div class="mt-1 text-2xl font-bold font-mono text-cyan-400">{{ $totalCount }}</div>
        </div>
        <div class="p-4 rounded-xl bg-slate-900 border border-slate-800">
            <div class="text-xs text-slate-400">Terkirim ke Pimpinan</div>
            <div class="mt-1 text-2xl font-bold font-mono text-emerald-400">{{ $sentCount }}</div>
        </div>
        <div class="p-4 rounded-xl bg-slate-900 border border-slate-800">
            <div class="text-xs text-slate-400">Menunggu Pengiriman</div>
            <div class="mt-1 text-2xl font-bold font-mono text-amber-400">{{ max(0, $totalCount - $sentCount) }}</div>
        </div>
    </section>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-4 p-5 rounded-xl bg-slate-900 border border-slate-800 h-fit">
            <h2 class="text-base font-semibold text-slate-100">Kumpulkan Media / Dokumentasi</h2>
            <p class="text-xs text-slate-400 mt-1">Mendukung Foto (JPG/PNG), Video (MP4/MOV/AVI/WEBM), PDF, dan PowerPoint (PPT/PPTX) maks. 50 MB.</p>

            <form method="POST" action="{{ route('rooms.ops.media.store') }}" enctype="multipart/form-data" class="mt-4 space-y-3.5">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Tanggal Kegiatan</label>
                        <input type="date" name="activity_date" value="{{ old('activity_date', now()->toDateString()) }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Jenis Dokumentasi</label>
                        <select name="media_type" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                            @foreach ($mediaTypes as $mt)
                                <option value="{{ $mt }}">{{ $mt }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs text-slate-300 mb-1">Nama Kegiatan Terlaksana</label>
                    <input type="text" name="title" required placeholder="Dokumentasi Pelaksanaan Tugas Pengamanan" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                </div>

                <div>
                    <label class="block text-xs text-slate-300 mb-1">Lokasi Kegiatan</label>
                    <input type="text" name="location" placeholder="Mako / Sektor Tugas" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                </div>

                <div>
                    <label class="block text-xs text-slate-300 mb-1">Berkas Foto / Video / PDF / PPT</label>
                    <input type="file" name="file" required accept=".jpg,.jpeg,.png,.mp4,.mov,.avi,.webm,.pdf,.ppt,.pptx" class="w-full text-xs text-slate-300 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-cyan-400/15 file:text-cyan-300">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Status Pengiriman</label>
                        <select name="dispatch_status" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                            <option value="belum_dikirim">Siap / Belum Dikirim</option>
                            <option value="terkirim_pimpinan">Langsung Kirim Pimpinan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Tujuan Pimpinan</label>
                        <input type="text" name="leader_recipient" placeholder="Dansat / Pimpinan" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    </div>
                </div>

                <textarea name="notes" rows="2" placeholder="Catatan susunan dokumentasi..." class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100"></textarea>

                <button type="submit" class="w-full py-2.5 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm transition cursor-pointer">
                    Simpan ke Susunan Tanggal
                </button>
            </form>
        </section>

        <section class="xl:col-span-8 space-y-5">
            <div class="p-4 rounded-xl bg-slate-900 border border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h2 class="text-base font-semibold text-slate-100">Susunan Foto, Video, PDF &amp; PowerPoint per Tanggal</h2>
                <form method="GET" action="{{ route('rooms.ops.media.index') }}" class="flex flex-wrap items-center gap-2">
                    <select name="media_type" class="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                        <option value="">Semua Media/Format</option>
                        @foreach ($mediaTypes as $mt)
                            <option value="{{ $mt }}" @selected($selectedMediaType === $mt)>{{ $mt }}</option>
                        @endforeach
                    </select>
                    <input type="date" name="activity_date" value="{{ $selectedDate }}" class="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs text-cyan-400 cursor-pointer">Filter</button>
                </form>
            </div>

            @forelse ($groupedByDate as $dateKey => $items)
                <div class="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
                    <div class="px-5 py-3 bg-slate-950/70 border-b border-slate-800 flex items-center justify-between">
                        <div class="font-mono text-xs font-semibold text-cyan-400">
                            TANGGAL KEGIATAN: {{ \Illuminate\Support\Carbon::parse($dateKey)->format('d/m/Y') }}
                        </div>
                        <span class="text-xs text-slate-400">{{ $items->count() }} berkas dokumentasi</span>
                    </div>

                    <div class="divide-y divide-slate-800/80">
                        @foreach ($items as $item)
                            <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div class="space-y-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2 py-0.5 rounded bg-slate-950 border border-slate-700 text-[11px] font-medium text-cyan-300">{{ $item->media_type }}</span>
                                        <span class="font-mono text-xs text-slate-400">{{ strtoupper($item->file_type) }} &bull; {{ $item->formattedSize() }}</span>
                                        @if ($item->dispatch_status === 'terkirim_pimpinan')
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-400/15 border border-emerald-400/30 text-emerald-400 text-[11px] font-medium">
                                                Terkirim ke {{ $item->leader_recipient ?? 'Pimpinan' }}
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full bg-amber-400/15 border border-amber-400/30 text-amber-400 text-[11px] font-medium">
                                                Belum Dikirim Pimpinan
                                            </span>
                                        @endif
                                    </div>
                                    <div class="font-medium text-slate-100">{{ $item->title }}</div>
                                    <div class="text-xs text-slate-400">{{ $item->location ?? 'Mako' }} &bull; File: {{ $item->original_name }}</div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    @if (in_array($item->file_type, ['jpg', 'jpeg', 'png', 'pdf', 'mp4', 'webm'], true))
                                        <a href="{{ route('rooms.ops.media.preview', $item->id) }}" target="_blank" class="px-2.5 py-1.5 rounded bg-slate-950 border border-slate-700 text-xs text-slate-200 hover:border-cyan-400">
                                            Lihat
                                        </a>
                                    @endif
                                    <a href="{{ route('rooms.ops.media.download', $item->id) }}" class="px-2.5 py-1.5 rounded bg-cyan-400/15 border border-cyan-400/30 text-xs text-cyan-300">
                                        Unduh
                                    </a>

                                    @if ($item->dispatch_status !== 'terkirim_pimpinan')
                                        <form method="POST" action="{{ route('rooms.ops.media.send', $item->id) }}" class="inline-flex items-center gap-1.5">
                                            @csrf
                                            <input type="text" name="leader_recipient" value="Pimpinan Satuan" class="w-28 px-2 py-1 rounded bg-slate-950 border border-slate-700 text-xs text-slate-200">
                                            <button type="submit" class="px-2.5 py-1.5 rounded bg-emerald-400 hover:bg-emerald-300 text-slate-950 font-semibold text-xs cursor-pointer">
                                                Kirim ke Pimpinan
                                            </button>
                                        </form>
                                    @endif

                                    <form method="POST" action="{{ route('rooms.ops.media.destroy', $item->id) }}" onsubmit="return confirm('Hapus dokumentasi ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 rounded bg-rose-500/10 border border-rose-500/30 text-xs text-rose-400 cursor-pointer">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="p-10 rounded-xl bg-slate-900 border border-slate-800 text-center text-sm text-slate-400">
                    Belum ada foto, video, PDF, atau PowerPoint dokumentasi yang diunggah.
                </div>
            @endforelse
        </section>
    </div>
</x-room-layout>

<x-room-layout :room="$room" title="Perangkat Kios & Kamera — Logistik" header="Manajemen Perangkat Kios Piket" subheader="Pengaturan token unik terminal Kios Keluar / Kios Masuk dan konfigurasi kamera">
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-4 p-5 rounded-xl bg-slate-900 border border-slate-800 h-fit">
            <h2 class="text-base font-semibold text-slate-100">Daftarkan Perangkat Kios</h2>
            <form method="POST" action="{{ route('rooms.logistik.kios-devices.store') }}" class="mt-4 space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Nama Perangkat</label>
                    <input type="text" name="name" required placeholder="Kios Pintu Keluar Gudang" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Arah Kios</label>
                    <select name="direction" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                        @foreach ($directions as $dir)
                            <option value="{{ $dir->value }}">{{ $dir->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Lokasi</label>
                    <select name="location_id" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                        <option value="">-- Pilih Lokasi --</option>
                        @foreach ($locations as $loc)
                            <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <textarea name="notes" rows="2" placeholder="Catatan perangkat..." class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100"></textarea>
                <button type="submit" class="w-full py-2.5 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm cursor-pointer">
                    Simpan Perangkat Kios
                </button>
            </form>
        </section>

        <section class="xl:col-span-8 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="p-4 border-b border-slate-800">
                <h2 class="text-base font-semibold text-slate-100">Daftar Perangkat Kios Terdaftar</h2>
            </div>
            <div class="divide-y divide-slate-800/80">
                @forelse ($devices as $device)
                    <div class="p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded bg-slate-950 border border-slate-700 font-mono text-xs text-cyan-400">{{ $device->direction->label() }}</span>
                                    <span class="font-semibold text-slate-100">{{ $device->name }}</span>
                                </div>
                                <div class="font-mono text-xs text-slate-500 mt-1">Token: {{ $device->token }}</div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('rooms.logistik.kios-devices.token', $device->id) }}">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 rounded bg-slate-950 border border-slate-700 text-xs text-amber-300 cursor-pointer">Regenerate Token</button>
                                </form>
                                <form method="POST" action="{{ route('rooms.logistik.kios-devices.toggle', $device->id) }}">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 rounded border text-xs cursor-pointer {{ $device->is_active ? 'bg-emerald-400/10 border-emerald-400/30 text-emerald-400' : 'bg-rose-500/10 border-rose-500/30 text-rose-400' }}">
                                        {{ $device->is_active ? 'Aktif (Klik Nonaktifkan)' : 'Nonaktif (Klik Aktifkan)' }}
                                    </button>
                                </form>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('rooms.logistik.kios-devices.camera', $device->id) }}" class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                            @csrf
                            <input type="text" name="camera_label" value="{{ $device->camera_label }}" placeholder="Label Kamera (mis. Webcam USB)" class="px-2.5 py-1.5 rounded bg-slate-950 border border-slate-700 text-xs text-slate-100">
                            <input type="text" name="camera_device_id" value="{{ $device->camera_device_id }}" placeholder="Camera Device ID (opsional)" class="px-2.5 py-1.5 rounded bg-slate-950 border border-slate-700 font-mono text-xs text-slate-100">
                            <button type="submit" class="px-3 py-1.5 rounded bg-slate-800 hover:bg-slate-700 text-xs text-cyan-400 cursor-pointer">Simpan Kamera</button>
                        </form>
                    </div>
                @empty
                    <div class="p-8 text-center text-sm text-slate-400">Belum ada perangkat kios terdaftar.</div>
                @endforelse
            </div>
        </section>
    </div>
</x-room-layout>

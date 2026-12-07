<x-room-layout :room="$room" title="Protokoler, Rapat & Korsik — Yanma Bantek" header="Protokoler, Fasilitas Rapat & Pembinaan Korsik" subheader="Penyiapan tata upacara, ruang rapat komando, pengawalan protokoler, dan latihan Korps Musik (Korsik)">
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-4 p-5 rounded-xl bg-slate-900 border border-slate-800 h-fit">
            <h2 class="text-base font-semibold text-slate-100">Jadwalkan Dukungan Protokoler</h2>
            <form method="POST" action="{{ route('rooms.yanma.protocols.store') }}" class="mt-4 space-y-3.5">
                @csrf
                <select name="service_type" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    <option value="Upacara & Protokoler">Upacara &amp; Protokoler</option>
                    <option value="Penyiapan Ruang Rapat">Penyiapan Ruang Rapat</option>
                    <option value="Pengawalan Protokoler">Pengawalan Protokoler</option>
                    <option value="Pembinaan Korsik">Pembinaan Korsik</option>
                </select>
                <div class="grid grid-cols-2 gap-3">
                    <input type="date" name="event_date" value="{{ now()->toDateString() }}" required class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    <input type="number" name="personnel_assigned" min="1" value="8" required placeholder="Jml Personel" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-xs text-slate-100">
                </div>
                <input type="text" name="title" required placeholder="Nama Upacara / Rapat / Latihan Korsik" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" name="location" placeholder="Aula / Lapangan Apel" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    <select name="status" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                        <option value="terjadwal">Terjadwal</option>
                        <option value="berlangsung">Berlangsung</option>
                        <option value="selesai">Selesai</option>
                    </select>
                </div>
                <textarea name="notes" rows="2" placeholder="Kebutuhan sound system / instrumen Korsik..." class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100"></textarea>
                <button type="submit" class="w-full py-2.5 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm cursor-pointer">
                    Simpan Kegiatan Protokoler
                </button>
            </form>
        </section>

        <section class="xl:col-span-8 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="p-4 border-b border-slate-800">
                <h2 class="text-base font-semibold text-slate-100">Agenda Protokoler, Rapat &amp; Korsik</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-medium">Tanggal</th>
                            <th class="px-4 py-3 font-medium">Layanan</th>
                            <th class="px-4 py-3 font-medium">Kegiatan &amp; Lokasi</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($events as $ev)
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs text-slate-300">{{ $ev->event_date->format('d/m/Y') }}</td>
                                <td class="px-4 py-3 text-xs text-cyan-400">{{ $ev->service_type }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-100">{{ $ev->title }}</div>
                                    <div class="text-xs text-slate-400">{{ $ev->location ?? 'Markas' }} &bull; {{ $ev->personnel_assigned }} personel</div>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-emerald-400">{{ $ev->status }}</td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('rooms.yanma.protocols.destroy', $ev->id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada agenda protokoler atau Korsik.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-room-layout>

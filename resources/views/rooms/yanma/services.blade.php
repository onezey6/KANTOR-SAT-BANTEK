<x-room-layout :room="$room" title="Pelayanan Umum & Internal — Yanma Bantek" header="Pelayanan Umum Markas & Administrasi Internal Yanma" subheader="Pencatatan dukungan kebutuhan umum satuan serta administrasi internal Yanma Bantek">
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-4 p-5 rounded-xl bg-slate-900 border border-slate-800 h-fit">
            <h2 class="text-base font-semibold text-slate-100">Catat Layanan Umum / Internal</h2>
            <form method="POST" action="{{ route('rooms.yanma.services.store') }}" class="mt-4 space-y-3.5">
                @csrf
                <input type="date" name="request_date" value="{{ now()->toDateString() }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                <select name="category" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    <option value="Kebutuhan Umum Markas">Kebutuhan Umum Markas</option>
                    <option value="Dukungan Logistik Internal">Dukungan Logistik Internal</option>
                    <option value="Administrasi Internal Yanma">Administrasi Internal Yanma</option>
                </select>
                <input type="text" name="title" required placeholder="Perihal Kebutuhan / Administrasi" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" name="requester_unit" required placeholder="Subsatker Pemohon" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    <select name="status" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                        <option value="diproses">Diproses</option>
                        <option value="selesai">Selesai</option>
                    </select>
                </div>
                <textarea name="notes" rows="2" placeholder="Tindak lanjut pelayanan..." class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100"></textarea>
                <button type="submit" class="w-full py-2.5 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm cursor-pointer">
                    Simpan Layanan Umum
                </button>
            </form>
        </section>

        <section class="xl:col-span-8 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="p-4 border-b border-slate-800">
                <h2 class="text-base font-semibold text-slate-100">Daftar Pelayanan Umum &amp; Internal</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-medium">Tanggal</th>
                            <th class="px-4 py-3 font-medium">Uraian &amp; Pemohon</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($services as $srv)
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs text-slate-300 whitespace-nowrap">{{ $srv->request_date->format('d/m/Y') }}</td>
                                <td class="px-4 py-3">
                                    <div class="text-xs text-cyan-400">{{ $srv->category }}</div>
                                    <div class="font-medium text-slate-100">{{ $srv->title }}</div>
                                    <div class="text-xs text-slate-400">Unit: {{ $srv->requester_unit }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <form method="POST" action="{{ route('rooms.yanma.services.status', $srv->id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" onchange="this.form.submit()" class="px-2 py-1 rounded bg-slate-950 border border-slate-700 text-xs text-slate-200">
                                            <option value="diproses" @selected($srv->status === 'diproses')>Diproses</option>
                                            <option value="selesai" @selected($srv->status === 'selesai')>Selesai</option>
                                        </select>
                                    </form>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('rooms.yanma.services.destroy', $srv->id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Belum ada data pelayanan umum Yanma.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-room-layout>

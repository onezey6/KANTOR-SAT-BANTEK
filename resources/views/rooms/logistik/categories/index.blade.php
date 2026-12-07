<x-room-layout :room="$room" title="Kategori Barang — Logistik" header="Master Kategori Barang Logistik" subheader="Pengaturan tipe serial (1 unit/baris vs stok massal) dan kebutuhan pemeliharaan">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-lg bg-slate-900 border border-slate-800 p-1 text-xs">
            <a href="{{ route('rooms.logistik.categories.index') }}" class="px-3 py-1.5 rounded-md bg-cyan-400 text-slate-950 font-semibold">Kategori Barang</a>
            <a href="{{ route('rooms.logistik.locations.index') }}" class="px-3 py-1.5 rounded-md text-slate-300 hover:text-cyan-400">Lokasi Gudang</a>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-4 p-5 rounded-xl bg-slate-900 border border-slate-800 h-fit">
            <h2 class="text-base font-semibold text-slate-100">Tambah Kategori Baru</h2>
            <form method="POST" action="{{ route('rooms.logistik.categories.store') }}" class="mt-4 space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Kode Kategori</label>
                    <input type="text" name="code" value="{{ old('code') }}" required placeholder="ALSUS / RAN / ATK" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Nama Kategori</label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Alat Khusus Taktis" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                </div>
                <div class="space-y-2 text-xs text-slate-300">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="is_serialized" value="1" checked class="rounded bg-slate-950 border-slate-700 text-cyan-400">
                        <span>Barang Berseri (1 unit per baris)</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="needs_maintenance" value="1" class="rounded bg-slate-950 border-slate-700 text-cyan-400">
                        <span>Memerlukan Pemeliharaan Berkala</span>
                    </label>
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Deskripsi</label>
                    <textarea name="description" rows="2" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">{{ old('description') }}</textarea>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm cursor-pointer">
                    Simpan Kategori
                </button>
            </form>
        </section>

        <section class="xl:col-span-8 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="p-4 border-b border-slate-800">
                <h2 class="text-base font-semibold text-slate-100">Daftar Kategori Inventaris Logistik</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-medium">Kode &amp; Nama</th>
                            <th class="px-4 py-3 font-medium">Sifat Barang</th>
                            <th class="px-4 py-3 font-medium">Jumlah Item</th>
                            <th class="px-4 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($categories as $cat)
                            <tr>
                                <td class="px-4 py-3">
                                    <span class="font-mono text-xs text-cyan-400">{{ $cat->code }}</span>
                                    <div class="font-medium text-slate-100">{{ $cat->name }}</div>
                                    @if ($cat->description)
                                        <div class="text-xs text-slate-400">{{ $cat->description }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs space-y-1">
                                    <span class="inline-block px-2 py-0.5 rounded bg-slate-950 border border-slate-700 text-slate-300">
                                        {{ $cat->is_serialized ? 'Serial (1 Unit)' : 'Non-Serial (Qty)' }}
                                    </span>
                                    @if ($cat->needs_maintenance)
                                        <span class="inline-block px-2 py-0.5 rounded bg-amber-400/10 border border-amber-400/30 text-amber-400">Harwat Berkala</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-emerald-400">{{ $cat->items_count }} item</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <form method="POST" action="{{ route('rooms.logistik.categories.destroy', $cat->id) }}" onsubmit="return confirm('Hapus kategori ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Belum ada kategori barang logistik.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-room-layout>

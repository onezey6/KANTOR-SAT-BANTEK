<x-room-layout :room="$room" title="Personel & Peran Logistik" header="Manajemen Personel & Kartu Piket Logistik" subheader="Pengaturan peran granular Logistik (admin, petugas_gudang, petugas_piket, pimpinan, peminjam), kode kartu, dan NRP/NIP">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-lg bg-slate-900 border border-slate-800 p-1 text-xs">
            <a href="{{ route('rooms.logistik.settings.index') }}" class="px-3 py-1.5 rounded-md text-slate-300 hover:text-cyan-400">Pengaturan Logistik</a>
            <a href="{{ route('rooms.logistik.users.index') }}" class="px-3 py-1.5 rounded-md bg-cyan-400 text-slate-950 font-semibold">Personel &amp; Peran Logistik</a>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-4 p-5 rounded-xl bg-slate-900 border border-slate-800 h-fit">
            <h2 class="text-base font-semibold text-slate-100">Tambah Personel Logistik</h2>
            <form method="POST" action="{{ route('rooms.logistik.users.store') }}" class="mt-4 space-y-3">
                @csrf
                <input type="text" name="name" required placeholder="Nama Lengkap" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" name="username" required placeholder="Username login" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-xs text-slate-100">
                    <input type="password" name="password" required placeholder="Password min 6" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Peran Logistik</label>
                    <select name="logistik_role" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                        @foreach ($logistikRoles as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" name="badge_code" placeholder="Kode Kartu (CARD-001)" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-xs text-slate-100">
                    <input type="text" name="nip" placeholder="NRP / NIP" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-xs text-slate-100">
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <input type="text" name="rank_name" placeholder="Pangkat" class="px-2.5 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    <input type="text" name="position" placeholder="Jabatan" class="px-2.5 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    <input type="text" name="unit" placeholder="Unit" class="px-2.5 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm cursor-pointer">
                    Simpan Personel
                </button>
            </form>
        </section>

        <section class="xl:col-span-8 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="p-4 border-b border-slate-800">
                <h2 class="text-base font-semibold text-slate-100">Daftar Personel Terhubung Logistik</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-medium">Personel</th>
                            <th class="px-4 py-3 font-medium">Kartu / NRP</th>
                            <th class="px-4 py-3 font-medium">Peran Logistik</th>
                            <th class="px-4 py-3 font-medium">Wajah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($users as $person)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-100">{{ $person->displayName() }}</div>
                                    <div class="font-mono text-xs text-slate-500">{{ $person->username }}</div>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-cyan-400">
                                    <div>{{ $person->badge_code ?? '-' }}</div>
                                    <div class="text-slate-400">{{ $person->nip ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-200">{{ $person->effectiveLogistikRole()?->label() ?? '-' }}</td>
                                <td class="px-4 py-3 text-xs">
                                    @if ($person->hasFace())
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-400/15 border border-emerald-400/30 text-emerald-400">Terdaftar</span>
                                    @else
                                        <a href="{{ route('rooms.logistik.faces.edit', $person->id) }}" class="text-amber-400 hover:underline">Daftarkan</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Belum ada personel terdaftar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-room-layout>

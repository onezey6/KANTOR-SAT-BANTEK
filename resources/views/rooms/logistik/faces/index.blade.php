<x-room-layout :room="$room" title="Pendaftaran Wajah Offline — Logistik" header="Pendaftaran Data Wajah Personel (Offline AI)" subheader="Simpan 128-dimensi face descriptor dan foto referensi privat untuk verifikasi biometrik di Kios Piket">
    <section class="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
        <div class="p-4 border-b border-slate-800">
            <h2 class="text-base font-semibold text-slate-100">Daftar Personel &amp; Status Biometrik Wajah</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                    <tr>
                        <th class="px-4 py-3 font-medium">Nama &amp; Username</th>
                        <th class="px-4 py-3 font-medium">Kode Kartu / NRP</th>
                        <th class="px-4 py-3 font-medium">Status Wajah</th>
                        <th class="px-4 py-3 font-medium text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/80">
                    @foreach ($users as $person)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-100">{{ $person->displayName() }}</div>
                                <div class="font-mono text-xs text-slate-500">{{ $person->username }}</div>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-cyan-400">
                                {{ $person->badge_code ?? '-' }} / {{ $person->nip ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-xs">
                                @if ($person->hasFace())
                                    <span class="px-2.5 py-1 rounded-full bg-emerald-400/15 border border-emerald-400/30 text-emerald-400">
                                        Terdaftar ({{ $person->face_enrolled_at?->format('d/m/Y') }})
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-amber-400/15 border border-amber-400/30 text-amber-400">Belum Terdaftar</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('rooms.logistik.faces.edit', $person->id) }}" class="px-3 py-1.5 rounded-lg bg-cyan-400/15 border border-cyan-400/30 text-xs text-cyan-300">
                                        {{ $person->hasFace() ? 'Perbarui Wajah' : 'Daftarkan Wajah' }}
                                    </a>
                                    @if ($person->hasFace())
                                        <form method="POST" action="{{ route('rooms.logistik.faces.destroy', $person->id) }}" onsubmit="return confirm('Hapus data wajah personel ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-room-layout>

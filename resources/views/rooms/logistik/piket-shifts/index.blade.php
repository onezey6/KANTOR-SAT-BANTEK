<x-room-layout :room="$room" title="Riwayat Shift & Log Scan Kios — Logistik" header="Riwayat Shift Piket & Log Scan Gerbang" subheader="Rekapitulasi jumlah scan, hasil verifikasi wajah, dan bukti foto privat per transaksi">
    <section class="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
        <div class="p-4 border-b border-slate-800">
            <h2 class="text-base font-semibold text-slate-100">Riwayat Shift Piket</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                    <tr>
                        <th class="px-4 py-3 font-medium">Operator Piket</th>
                        <th class="px-4 py-3 font-medium">Mulai / Selesai</th>
                        <th class="px-4 py-3 font-medium">Total Scan</th>
                        <th class="px-4 py-3 font-medium">Verifikasi Wajah</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/80">
                    @forelse ($shifts as $shift)
                        <tr>
                            <td class="px-4 py-3 font-medium text-slate-100">{{ $shift->operator?->displayName() ?? '-' }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-300">
                                {{ $shift->started_at?->format('d/m/Y H:i') }} &rarr; {{ $shift->ended_at ? $shift->ended_at->format('d/m/Y H:i') : 'Aktif' }}
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-cyan-400">{{ $shift->scans_count }} scan</td>
                            <td class="px-4 py-3 font-mono text-xs">
                                <span class="text-emerald-400">{{ $shift->face_match_count }} cocok</span> &bull;
                                <span class="text-rose-400">{{ $shift->face_mismatch_count }} beda</span> &bull;
                                <span class="text-amber-400">{{ $shift->face_override_count }} override</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded bg-slate-950 border border-slate-700 font-mono text-xs text-slate-200">{{ $shift->status->label() }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada riwayat shift piket kios.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
        <div class="p-4 border-b border-slate-800">
            <h2 class="text-base font-semibold text-slate-100">25 Log Scan Kios Terbaru</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                    <tr>
                        <th class="px-4 py-3 font-medium">Waktu &amp; Kios</th>
                        <th class="px-4 py-3 font-medium">Kode / Objek</th>
                        <th class="px-4 py-3 font-medium">Hasil &amp; Wajah</th>
                        <th class="px-4 py-3 font-medium">Pesan</th>
                        <th class="px-4 py-3 font-medium text-right">Bukti Foto</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/80">
                    @forelse ($recentScans as $scan)
                        <tr>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="font-mono text-xs text-slate-300">{{ $scan->scanned_at?->format('d/m H:i:s') }}</div>
                                <div class="text-xs text-cyan-400">{{ $scan->device?->name }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-mono text-xs text-slate-100">{{ $scan->raw_code }} ({{ $scan->kind->label() }})</div>
                                <div class="text-xs text-slate-400">{{ $scan->user?->displayName() ?? $scan->item?->name ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs space-y-1">
                                <span class="px-2 py-0.5 rounded bg-slate-950 border border-slate-700 text-{{ $scan->result->badgeTone() }}-400">{{ $scan->result->label() }}</span>
                                @if ($scan->face_result)
                                    <span class="px-2 py-0.5 rounded bg-slate-950 border border-slate-700 text-{{ $scan->face_result->badgeTone() }}-400">{{ $scan->face_result->label() }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-300">{{ $scan->message }}</td>
                            <td class="px-4 py-3 text-right">
                                @if ($scan->hasPhoto())
                                    <a href="{{ route('rooms.logistik.captures.show', $scan->id) }}" target="_blank" class="px-2.5 py-1 rounded bg-cyan-400/15 border border-cyan-400/30 text-xs text-cyan-300">Lihat Foto</a>
                                @else
                                    <span class="text-xs text-slate-500">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada aktivitas scan pada kios piket.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-room-layout>

<x-room-layout :room="$room" title="Peminjaman & Berita Acara — Logistik" header="Peminjaman Barang & Berita Acara Resmi" subheader="Alur pengajuan, persetujuan, serah terima, dan penerbitan PDF Berita Acara dengan QR verifikasi">
    <section class="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
        <div class="p-4 border-b border-slate-800 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                <a href="{{ route('rooms.logistik.loans.index') }}" class="px-3 py-1.5 rounded-lg border {{ $selectedStatus === '' ? 'bg-cyan-400 text-slate-950 border-cyan-400 font-semibold' : 'bg-slate-950 text-slate-300 border-slate-800' }}">Semua</a>
                @foreach ($statuses as $st)
                    <a href="{{ route('rooms.logistik.loans.index', ['status' => $st->value]) }}" class="px-3 py-1.5 rounded-lg border {{ $selectedStatus === $st->value ? 'bg-cyan-400 text-slate-950 border-cyan-400 font-semibold' : 'bg-slate-950 text-slate-300 border-slate-800' }}">
                        {{ $st->label() }}
                    </a>
                @endforeach
            </div>

            <a href="{{ route('rooms.logistik.loans.create') }}" class="px-4 py-2 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-xs">
                + Ajukan Peminjaman
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-slate-800">
                    <tr>
                        <th class="px-4 py-3 font-medium">Kode &amp; Tipe</th>
                        <th class="px-4 py-3 font-medium">Peminjam &amp; Keperluan</th>
                        <th class="px-4 py-3 font-medium">Jatuh Tempo</th>
                        <th class="px-4 py-3 font-medium">Status &amp; Berita Acara</th>
                        <th class="px-4 py-3 font-medium text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/80">
                    @forelse ($loans as $loan)
                        <tr class="hover:bg-slate-800/30">
                            <td class="px-4 py-3 whitespace-nowrap">
                                <a href="{{ route('rooms.logistik.loans.show', $loan->id) }}" class="font-mono text-xs font-bold text-cyan-400 hover:underline">{{ $loan->code }}</a>
                                <div class="text-xs text-slate-400">{{ $loan->loan_type->label() }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-100">{{ $loan->borrower?->displayName() ?? '-' }}</div>
                                <div class="text-xs text-slate-400">{{ $loan->purpose }} ({{ $loan->items->count() }} item)</div>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-300 whitespace-nowrap">
                                {{ $loan->start_date->format('d/m/Y') }} &rarr; {{ $loan->due_date->format('d/m/Y') }}
                            </td>
                            <td class="px-4 py-3 space-y-1">
                                <span class="inline-block px-2 py-0.5 rounded-full border border-{{ $loan->status->badgeTone() }}-400/30 bg-{{ $loan->status->badgeTone() }}-400/10 text-{{ $loan->status->badgeTone() }}-400 text-xs font-medium">
                                    {{ $loan->status->label() }}
                                </span>
                                @if ($loan->documents->isNotEmpty())
                                    <div class="flex flex-wrap gap-1 pt-0.5">
                                        @foreach ($loan->documents as $doc)
                                            <a href="{{ route('rooms.logistik.documents.show', $doc->id) }}" target="_blank" class="px-2 py-0.5 rounded bg-slate-950 border border-slate-700 text-[11px] font-mono text-cyan-300 hover:border-cyan-400">
                                                {{ $doc->type->prefix() }}
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('rooms.logistik.loans.show', $loan->id) }}" class="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 hover:border-cyan-400 text-xs text-cyan-400">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-slate-400">Belum ada data peminjaman pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($loans->hasPages())
            <div class="p-4 border-t border-slate-800">{{ $loans->links() }}</div>
        @endif
    </section>
</x-room-layout>

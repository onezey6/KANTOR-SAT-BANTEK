<x-room-layout :room="$room" :title="'Detail Peminjaman ' . $loan->code" :header="'Peminjaman ' . $loan->code" :subheader="$loan->loan_type->label() . ' — ' . $loan->status->label()">
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-5 p-5 rounded-xl bg-slate-900 border border-slate-800 space-y-4 h-fit">
            <div class="flex items-center justify-between">
                <span class="font-mono text-sm font-bold text-cyan-400">{{ $loan->code }}</span>
                <span class="px-2.5 py-1 rounded-full border border-{{ $loan->status->badgeTone() }}-400/30 bg-{{ $loan->status->badgeTone() }}-400/10 text-{{ $loan->status->badgeTone() }}-400 text-xs font-semibold">
                    {{ $loan->status->label() }}
                </span>
            </div>

            <dl class="space-y-2 text-xs">
                <div class="flex justify-between"><dt class="text-slate-400">Peminjam</dt><dd class="text-slate-100 font-medium">{{ $loan->borrower?->displayName() }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">Tipe</dt><dd class="text-slate-200">{{ $loan->loan_type->label() }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">Periode</dt><dd class="font-mono text-slate-200">{{ $loan->start_date->format('d/m/Y') }} - {{ $loan->due_date->format('d/m/Y') }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">Tujuan</dt><dd class="text-slate-200">{{ $loan->destination ?? '-' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">Penyetuju</dt><dd class="text-slate-200">{{ $loan->approver?->displayName() ?? '-' }}</dd></div>
                @if ($loan->rejected_reason)
                    <div class="p-2.5 rounded bg-rose-950/40 border border-rose-500/30 text-rose-300">
                        Alasan Penolakan: {{ $loan->rejected_reason }}
                    </div>
                @endif
            </dl>

            <div class="text-xs text-slate-300 border-t border-slate-800 pt-3">
                <div class="text-slate-400 mb-1">Keperluan:</div>
                <p>{{ $loan->purpose }}</p>
            </div>

            <div class="pt-3 border-t border-slate-800 space-y-2">
                @if (auth()->user()->hasLogistikRole(\App\Enums\Logistik\LogistikRole::Admin, \App\Enums\Logistik\LogistikRole::PetugasGudang))
                    @if ($loan->status === \App\Enums\Logistik\LoanStatus::Diajukan)
                        <form method="POST" action="{{ route('rooms.logistik.loans.approve', $loan->id) }}">
                            @csrf
                            <button type="submit" class="w-full py-2 rounded-lg bg-emerald-400 hover:bg-emerald-300 text-slate-950 font-semibold text-xs cursor-pointer">
                                Setujui &amp; Terbitkan BA Pinjam Pakai
                            </button>
                        </form>
                        <form method="POST" action="{{ route('rooms.logistik.loans.reject', $loan->id) }}" class="flex gap-2">
                            @csrf
                            <input type="text" name="rejected_reason" required placeholder="Alasan penolakan..." class="flex-1 px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-500/15 border border-rose-500/30 text-xs text-rose-400 cursor-pointer">Tolak</button>
                        </form>
                    @elseif ($loan->status === \App\Enums\Logistik\LoanStatus::Disetujui)
                        <form method="POST" action="{{ route('rooms.logistik.loans.handover', $loan->id) }}">
                            @csrf
                            <button type="submit" class="w-full py-2 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-xs cursor-pointer">
                                Serahkan Barang (Manual Gudang)
                            </button>
                        </form>
                    @endif
                @endif

                @if ($loan->status === \App\Enums\Logistik\LoanStatus::Diajukan)
                    <form method="POST" action="{{ route('rooms.logistik.loans.cancel', $loan->id) }}">
                        @csrf
                        <button type="submit" class="w-full py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-300 hover:border-rose-400 cursor-pointer">
                            Batalkan Pengajuan
                        </button>
                    </form>
                @endif
            </div>
        </section>

        <div class="xl:col-span-7 space-y-6">
            <section class="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
                <div class="p-4 border-b border-slate-800">
                    <h2 class="text-base font-semibold text-slate-100">Rincian Barang Dipinjam</h2>
                </div>
                <div class="divide-y divide-slate-800/80">
                    @foreach ($loan->items as $line)
                        <div class="p-4 flex items-center justify-between gap-3">
                            <div>
                                <div class="font-mono text-xs text-cyan-400">{{ $line->item?->code }}</div>
                                <div class="font-medium text-slate-100">{{ $line->item?->name }}</div>
                                @if ($line->accessories->isNotEmpty())
                                    <div class="text-xs text-slate-400 mt-0.5">
                                        Aksesori:
                                        @foreach ($line->accessories as $acc)
                                            {{ $acc->name }} ({{ $acc->qty_out }}){{ !$loop->last ? ', ' : '' }}
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                            <div class="text-right text-xs font-mono text-slate-300">
                                <div>Qty: {{ $line->qty }} (Kembali: {{ $line->qty_returned }})</div>
                                <div class="text-slate-400">{{ $line->condition_out?->label() ?? '-' }} / {{ $line->condition_in?->label() ?? '-' }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
                <div class="p-4 border-b border-slate-800">
                    <h2 class="text-base font-semibold text-slate-100">Berita Acara Resmi (PDF + QR Verifikasi)</h2>
                </div>
                <div class="divide-y divide-slate-800/80">
                    @forelse ($loan->documents as $doc)
                        <div class="p-4 flex items-center justify-between gap-3">
                            <div>
                                <div class="font-mono text-xs text-cyan-400">{{ $doc->number }}</div>
                                <div class="text-sm font-medium text-slate-100">{{ $doc->type->label() }}</div>
                                <div class="text-xs text-slate-400">Terbit {{ $doc->issued_at?->format('d/m/Y H:i') }} &bull; Kode QR: <span class="font-mono">{{ $doc->verification_code }}</span></div>
                            </div>
                            <div class="flex items-center gap-2">
                                <a href="{{ route('verification.show', $doc->verification_code) }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-200">Cek QR</a>
                                <a href="{{ route('rooms.logistik.documents.show', $doc->id) }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-cyan-400 text-slate-950 font-semibold text-xs">Buka PDF</a>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-sm text-slate-400">Berita Acara akan terbit otomatis saat pengajuan disetujui atau diproses di Kios Piket.</div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-room-layout>

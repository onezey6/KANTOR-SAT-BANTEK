<x-room-layout :room="$room" title="Ajukan Peminjaman Barang — Logistik" header="Formulir Pengajuan Peminjaman Barang" subheader="Hanya barang yang tersedia dan tidak sedang dipinjam aktif yang ditampilkan">
    <form method="POST" action="{{ route('rooms.logistik.loans.store') }}" class="space-y-6">
        @csrf
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <section class="xl:col-span-5 p-5 rounded-xl bg-slate-900 border border-slate-800 space-y-4 h-fit">
                <h2 class="text-base font-semibold text-slate-100">Detail Peminjaman</h2>

                @if ($borrowers->count() > 1)
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Peminjam</label>
                        <select name="borrower_user_id" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                            @foreach ($borrowers as $b)
                                <option value="{{ $b->id }}" @selected(auth()->id() === $b->id)>{{ $b->displayName() }} ({{ $b->badge_code ?: $b->username }})</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div>
                    <label class="block text-xs text-slate-300 mb-1">Tipe Peminjaman</label>
                    <select name="loan_type" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                        @foreach ($loanTypes as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs text-slate-300 mb-1">Keperluan Dinas *</label>
                    <textarea name="purpose" rows="2" required placeholder="Dukungan operasi / pengamanan lapangan..." class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">{{ old('purpose') }}</textarea>
                </div>

                <div>
                    <label class="block text-xs text-slate-300 mb-1">Tujuan / Lokasi Penggunaan</label>
                    <input type="text" name="destination" value="{{ old('destination') }}" placeholder="Posko / Wilayah Tugas" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Tanggal Mulai</label>
                        <input type="date" name="start_date" value="{{ old('start_date', now()->toDateString()) }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-300 mb-1">Jatuh Tempo</label>
                        <input type="date" name="due_date" value="{{ old('due_date', now()->addDays(7)->toDateString()) }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    </div>
                </div>

                <div>
                    <label class="block text-xs text-slate-300 mb-1">Catatan Tambahan</label>
                    <textarea name="notes" rows="2" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">{{ old('notes') }}</textarea>
                </div>

                <button type="submit" class="w-full py-2.5 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm cursor-pointer">
                    Ajukan Peminjaman
                </button>
            </section>

            <section class="xl:col-span-7 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
                <div class="p-4 border-b border-slate-800">
                    <h2 class="text-base font-semibold text-slate-100">Pilih Barang Tersedia ({{ $availableItems->count() }})</h2>
                    <p class="text-xs text-slate-400">Centang barang yang akan dipinjam. Anda juga dapat mengisi kelengkapan/aksesori opsional.</p>
                </div>

                <div class="divide-y divide-slate-800/80 max-h-[640px] overflow-y-auto">
                    @forelse ($availableItems as $item)
                        <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-800/30">
                            <label class="flex items-start gap-3 cursor-pointer min-w-0">
                                <input type="checkbox" name="item_ids[]" value="{{ $item->id }}" class="mt-1 rounded bg-slate-950 border-slate-700 text-cyan-400">
                                <div class="min-w-0">
                                    <div class="font-mono text-xs text-cyan-400">{{ $item->code }} &bull; {{ $item->category?->name }}</div>
                                    <div class="font-medium text-slate-100">{{ $item->name }}</div>
                                    <div class="text-xs text-slate-400">Stok tersedia: {{ $item->quantity }} &bull; Lokasi: {{ $item->location?->name ?? '-' }}</div>
                                </div>
                            </label>

                            <div class="flex items-center gap-2 shrink-0">
                                @if (! $item->category?->is_serialized)
                                    <input type="number" name="quantities[{{ $item->id }}]" value="1" min="1" max="{{ $item->quantity }}" class="w-16 px-2 py-1 rounded bg-slate-950 border border-slate-700 font-mono text-xs text-slate-100" title="Jumlah">
                                @endif
                                <input type="text" name="accessory_name[{{ $item->id }}]" placeholder="Aksesori (opsional)" class="w-36 px-2.5 py-1 rounded bg-slate-950 border border-slate-700 text-xs text-slate-100">
                                <input type="number" name="accessory_qty[{{ $item->id }}]" value="1" min="1" class="w-14 px-2 py-1 rounded bg-slate-950 border border-slate-700 font-mono text-xs text-slate-100">
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center text-sm text-slate-400">Tidak ada barang tersedia untuk dipinjam saat ini.</div>
                    @endforelse
                </div>
            </section>
        </div>
    </form>
</x-room-layout>

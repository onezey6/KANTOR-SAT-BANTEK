<x-room-layout :room="$room" :title="'Kegiatan Ruangan — ' . $room->name" :header="'Kegiatan Ruangan ' . $room->name" subheader="Pencatatan agenda harian/bulanan beserta foto dokumentasi privat">
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <section class="xl:col-span-4 p-5 rounded-xl bg-slate-900 border border-slate-800 h-fit">
            <h2 class="text-base font-semibold text-slate-100">Catat Kegiatan Baru</h2>
            <p class="text-xs text-slate-400 mt-1">Dokumentasi kegiatan tersimpan aman di private storage.</p>

            <form method="POST" action="{{ route('rooms.activities.store', $room->slug) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Nama Kegiatan</label>
                    <input type="text" name="title" value="{{ old('title') }}" required placeholder="Contoh: Apel Pemeriksaan Alsus & Kendaraan" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100 focus:outline-none focus:border-cyan-400">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Tanggal</label>
                        <input type="date" name="activity_date" value="{{ old('activity_date', now()->toDateString()) }}" required class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100 focus:outline-none focus:border-cyan-400">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Status</label>
                        <select name="status" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100 focus:outline-none focus:border-cyan-400">
                            <option value="planned" @selected(old('status') === 'planned')>Planned</option>
                            <option value="ongoing" @selected(old('status') === 'ongoing')>Ongoing</option>
                            <option value="done" @selected(old('status') === 'done')>Done</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Lokasi Pelaksanaan</label>
                    <input type="text" name="location" value="{{ old('location') }}" placeholder="Lapangan Apel / Ruang Rapat Komando" class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100 focus:outline-none focus:border-cyan-400">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Foto Dokumentasi (JPG/PNG maks 5 MB)</label>
                    <input type="file" name="photo" accept=".jpg,.jpeg,.png" class="w-full text-xs text-slate-300 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-cyan-400/15 file:text-cyan-300">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Catatan Hasil / Evaluasi</label>
                    <textarea name="notes" rows="3" placeholder="Ringkasan hasil pelaksanaan kegiatan..." class="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100 focus:outline-none focus:border-cyan-400">{{ old('notes') }}</textarea>
                </div>

                <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-sm transition cursor-pointer">
                    Simpan Kegiatan
                </button>
            </form>
        </section>

        <section class="xl:col-span-8 space-y-4">
            <div class="p-4 rounded-xl bg-slate-900 border border-slate-800 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-base font-semibold text-slate-100">Daftar Kegiatan {{ $room->code }}</h2>
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    @foreach (['' => 'Semua', 'planned' => 'Planned', 'ongoing' => 'Ongoing', 'done' => 'Done'] as $key => $label)
                        <a
                            href="{{ route('rooms.activities.index', array_filter(['room' => $room->slug, 'status' => $key])) }}"
                            class="px-3 py-1.5 rounded-lg border transition {{ $selectedStatus === $key ? 'bg-cyan-400 text-slate-950 border-cyan-400 font-semibold' : 'bg-slate-950 text-slate-300 border-slate-800 hover:border-slate-700' }}"
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            @forelse ($activities as $activity)
                <article class="p-5 rounded-xl bg-slate-900 border border-slate-800 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                @php
                                    $badgeStyle = match ($activity->status) {
                                        'done' => 'text-emerald-400 bg-emerald-400/10 border-emerald-400/30',
                                        'ongoing' => 'text-amber-400 bg-amber-400/10 border-amber-400/30',
                                        default => 'text-cyan-400 bg-cyan-400/10 border-cyan-400/30',
                                    };
                                @endphp
                                <span class="px-2 py-0.5 rounded border font-mono text-xs {{ $badgeStyle }}">{{ strtoupper($activity->status) }}</span>
                                <span class="font-mono text-xs text-slate-400">{{ $activity->activity_date->format('d/m/Y') }}</span>
                                @if ($activity->location)
                                    <span class="text-xs text-slate-400">&bull; {{ $activity->location }}</span>
                                @endif
                            </div>
                            <h3 class="mt-1.5 text-base font-semibold text-slate-100">{{ $activity->title }}</h3>
                            @if ($activity->notes)
                                <p class="mt-1 text-sm text-slate-300">{{ $activity->notes }}</p>
                            @endif
                            <p class="mt-2 text-xs text-slate-500">Dicatat oleh {{ $activity->creator?->name ?? '-' }}</p>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            @if ($activity->photo_path)
                                <a href="{{ route('rooms.activities.photo', [$room->slug, $activity->id]) }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-cyan-400/15 border border-cyan-400/30 text-xs font-medium text-cyan-300 hover:bg-cyan-400 hover:text-slate-950 transition">
                                    Lihat Foto
                                </a>
                            @endif
                            <form method="POST" action="{{ route('rooms.activities.destroy', [$room->slug, $activity->id]) }}" onsubmit="return confirm('Hapus data kegiatan ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-500/10 border border-rose-500/30 text-xs font-medium text-rose-400 hover:bg-rose-500/20 cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>

                    <details class="pt-3 border-t border-slate-800/80">
                        <summary class="text-xs font-medium text-cyan-400 cursor-pointer select-none">Perbarui Status / Detail Kegiatan</summary>
                        <form method="POST" action="{{ route('rooms.activities.update', [$room->slug, $activity->id]) }}" enctype="multipart/form-data" class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @csrf
                            @method('PUT')
                            <input type="text" name="title" value="{{ $activity->title }}" required class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                            <div class="grid grid-cols-2 gap-2">
                                <input type="date" name="activity_date" value="{{ $activity->activity_date->toDateString() }}" required class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                                <select name="status" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                                    <option value="planned" @selected($activity->status === 'planned')>Planned</option>
                                    <option value="ongoing" @selected($activity->status === 'ongoing')>Ongoing</option>
                                    <option value="done" @selected($activity->status === 'done')>Done</option>
                                </select>
                            </div>
                            <input type="text" name="location" value="{{ $activity->location }}" placeholder="Lokasi" class="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">
                            <input type="file" name="photo" accept=".jpg,.jpeg,.png" class="text-xs text-slate-400">
                            <textarea name="notes" rows="2" class="sm:col-span-2 px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100">{{ $activity->notes }}</textarea>
                            <div class="sm:col-span-2 flex justify-end">
                                <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-400 hover:bg-emerald-300 text-slate-950 text-xs font-semibold cursor-pointer">
                                    Simpan Perubahan
                                </button>
                            </div>
                        </form>
                    </details>
                </article>
            @empty
                <div class="p-10 rounded-xl bg-slate-900 border border-slate-800 text-center text-sm text-slate-400">
                    Belum ada kegiatan pada filter ini. Gunakan formulir di samping untuk mencatat kegiatan baru.
                </div>
            @endforelse

            @if ($activities->hasPages())
                <div class="pt-2">
                    {{ $activities->links() }}
                </div>
            @endif
        </section>
    </div>
</x-room-layout>

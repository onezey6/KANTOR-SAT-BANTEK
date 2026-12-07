<x-room-layout :room="$room" :title="$moduleTitle . ' — ' . $room->name" :header="$moduleTitle" :subheader="'Kerangka modul khusus ' . $room->name . ' (' . $room->code . ')'">
    <section class="p-6 rounded-xl bg-slate-900 border border-slate-800 space-y-4">
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-cyan-400/10 border border-cyan-400/30 font-mono text-xs text-cyan-400">
            <span>MODUL TERISOLASI // {{ strtoupper($room->slug) }}::{{ strtoupper($moduleKey) }}</span>
        </div>
        <h2 class="text-lg font-semibold text-slate-100">{{ $moduleTitle }}</h2>
        <p class="text-sm text-slate-300 max-w-2xl leading-relaxed">
            Struktur Controller, proteksi middleware <code class="font-mono text-cyan-400">room.access:{{ $room->slug }}</code>, serta konfigurasi menu dinamis pada <code class="font-mono text-cyan-400">config/room_menus.php</code> telah aktif untuk ruangan ini. Selama tahap operasional berjalan, berkas dan agenda bidang {{ $room->name }} dikelola penuh melalui modul <strong>Arsip Digital</strong> dan <strong>Kegiatan Ruangan</strong>.
        </p>
        <div class="pt-2 flex flex-wrap gap-3">
            <a href="{{ route('rooms.documents.index', $room->slug) }}" class="px-4 py-2 rounded-lg bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-semibold text-xs transition">
                Buka Arsip Digital {{ $room->code }}
            </a>
            <a href="{{ route('rooms.activities.index', $room->slug) }}" class="px-4 py-2 rounded-lg bg-slate-950 hover:bg-slate-800 border border-slate-700 text-slate-200 font-medium text-xs transition">
                Buka Kegiatan Ruangan {{ $room->code }}
            </a>
        </div>
    </section>
</x-room-layout>

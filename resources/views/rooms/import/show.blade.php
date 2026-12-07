<x-room-layout :room="$room" title="{{ $batch->title }} — Import Data" header="{{ $batch->title }}" subheader="File: {{ $batch->original_filename }} ({{ $batch->row_count }} baris)">
    <div class="p-4 rounded-2xl sal-card flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('rooms.import.show', [$room->slug, $batch->id]) }}" class="flex gap-2 flex-1 max-w-md">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari isi data..." class="flex-1 px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
            <button type="submit" class="px-3.5 py-2 rounded-xl sal-btn-gradient text-xs font-bold cursor-pointer">Cari</button>
        </form>
        <div class="flex items-center gap-2">
            <a href="{{ route('rooms.import.export', [$room->slug, $batch->id]) }}" class="px-3.5 py-2 rounded-xl bg-emerald-500/20 border border-emerald-400/40 text-xs font-semibold text-emerald-300">
                ⬇ Export CSV
            </a>
            <a href="{{ route('rooms.import.index', $room->slug) }}" class="px-3.5 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-200">
                &larr; Kembali
            </a>
        </div>
    </div>

    <div class="rounded-2xl sal-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-950/90 text-yellow-300 border-b border-yellow-400/15">
                    <tr>
                        <th class="px-4 py-3 font-mono">#</th>
                        @foreach ($batch->headers ?? [] as $h)
                            <th class="px-4 py-3 whitespace-nowrap">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/70">
                    @forelse ($rows as $row)
                        <tr class="hover:bg-slate-800/30">
                            <td class="px-4 py-2.5 font-mono text-slate-500">{{ $row->row_index }}</td>
                            @foreach ($batch->headers ?? [] as $h)
                                <td class="px-4 py-2.5 text-slate-200">{{ $row->data[$h] ?? '' }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($batch->headers ?? []) + 1 }}" class="px-4 py-8 text-center text-slate-400">Tidak ada baris data yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($rows->hasPages())
            <div class="px-4 py-3 border-t border-yellow-400/15">
                {{ $rows->links() }}
            </div>
        @endif
    </div>
</x-room-layout>

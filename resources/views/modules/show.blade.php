<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $module->title }} — Modul Satuan Bantek</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 relative overflow-x-hidden">
    <div class="sal-bg-armor"></div>
    <img src="{{ asset('assets/images/logo-satuan.png') }}" alt="" class="sal-watermark" aria-hidden="true">

    <header class="sticky top-0 z-30 bg-slate-950/90 backdrop-blur-md border-b border-yellow-400/20">
        <div class="h-1 w-full sal-split-bar"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route('modules.index') }}" class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 border border-slate-700 text-xs font-semibold text-slate-200 shrink-0">
                    &larr; Daftar Modul
                </a>
                <div class="text-sm font-bold text-slate-100 truncate hidden sm:block">{{ $module->title }}</div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                @if ($dashboardUrl)
                    <a href="{{ $dashboardUrl }}" class="px-3 py-1.5 rounded-xl bg-emerald-500/15 border border-emerald-400/35 text-xs font-semibold text-emerald-300">
                        {{ $dashboardLabel }}
                    </a>
                @endif
                <a href="{{ route('modules.download', $module) }}" class="px-4 py-1.5 rounded-xl sal-btn-gradient text-xs font-extrabold">
                    Download ({{ strtoupper($module->file_type) }})
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-rose-950/80 border border-slate-700 hover:border-rose-500/40 text-xs font-semibold text-slate-200 transition cursor-pointer">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 pb-12 space-y-6 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Metadata & Description --}}
            <section class="lg:col-span-5 p-6 rounded-2xl sal-card space-y-5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-400/15 border border-emerald-400/35 font-mono text-xs font-semibold text-emerald-300">
                        {{ $module->category }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full bg-slate-950 border border-yellow-400/30 font-mono text-xs text-yellow-300">
                        {{ strtoupper($module->file_type) }} &bull; {{ $module->formattedFileSize() }}
                    </span>
                    @if ($module->visibility === \App\Models\LearningModule::VISIBILITY_ROOM_ONLY)
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-400/15 border border-amber-400/40 font-mono text-xs text-amber-300">
                            Khusus {{ $module->room?->name }}
                        </span>
                    @endif
                </div>

                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-white leading-snug">{{ $module->title }}</h1>
                    @if ($module->summary)
                        <p class="mt-2 text-sm text-emerald-200/90 leading-relaxed">{{ $module->summary }}</p>
                    @endif
                </div>

                @if ($module->description)
                    <div class="p-4 rounded-xl bg-slate-950/75 border border-slate-800 text-xs sm:text-sm text-slate-300 leading-relaxed whitespace-pre-line">
                        {{ $module->description }}
                    </div>
                @endif

                <dl class="grid grid-cols-2 gap-3 text-xs pt-2 border-t border-yellow-400/15">
                    <div>
                        <dt class="text-slate-400">Unit / Sumber</dt>
                        <dd class="font-semibold text-slate-100 mt-0.5">{{ $module->room ? $module->room->name : 'Lintas Satuan Bantek' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400">Diunggah Oleh</dt>
                        <dd class="font-semibold text-slate-100 mt-0.5">{{ $module->uploader?->name ?? 'Admin Satuan' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400">Nama Berkas</dt>
                        <dd class="font-mono text-[11px] text-yellow-300 mt-0.5 break-all">{{ $module->original_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400">Total Unduhan</dt>
                        <dd class="font-mono font-bold text-emerald-400 mt-0.5">{{ $module->download_count }}x</dd>
                    </div>
                    <div class="col-span-2">
                        <dt class="text-slate-400">Waktu Modul Ditambahkan</dt>
                        <dd class="font-mono text-[11px] text-emerald-300 mt-0.5">
                            {{ $module->created_at?->timezone('Asia/Jakarta')->format('d M Y • H:i') }} WIB
                            @if ($module->created_at)
                                <span class="text-slate-400">({{ $module->created_at->timezone('Asia/Jakarta')->diffForHumans() }})</span>
                            @endif
                        </dd>
                    </div>
                </dl>

                <div class="flex flex-wrap gap-2.5 pt-2">
                    <a href="{{ route('modules.download', $module) }}" class="flex-1 py-3 px-4 rounded-xl sal-btn-gradient font-extrabold text-sm text-center">
                        Unduh Dokumen Modul
                    </a>
                    @if ($canManageModule)
                        <a href="{{ route('modules.manage') }}" class="py-3 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 border border-slate-700 text-xs font-semibold text-slate-200 flex items-center">
                            Kelola
                        </a>
                        <form
                            method="POST"
                            action="{{ route('modules.destroy', $module) }}"
                            onsubmit="return confirm('Yakin ingin menghapus modul ini?')"
                            class="flex"
                        >
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                title="Hapus Modul"
                                aria-label="Hapus Modul"
                                class="py-3 px-3.5 rounded-xl bg-rose-500/15 hover:bg-rose-500/30 border border-rose-400/40 text-rose-300 hover:text-rose-200 transition cursor-pointer flex items-center justify-center"
                            >
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 6h18"/>
                                    <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/>
                                    <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                                    <line x1="10" x2="10" y1="11" y2="17"/>
                                    <line x1="14" x2="14" y1="11" y2="17"/>
                                </svg>
                            </button>
                        </form>
                    @endif
                </div>

                @if ($canManageModule && $recentDownloads->isNotEmpty())
                    <div class="pt-4 border-t border-yellow-400/15 space-y-2">
                        <div class="text-xs font-bold text-slate-300">Riwayat Unduhan Terbaru</div>
                        <div class="space-y-1.5 max-h-40 overflow-y-auto pr-1">
                            @foreach ($recentDownloads as $dl)
                                <div class="p-2 rounded-lg bg-slate-950/75 border border-slate-800 flex items-center justify-between text-[11px]">
                                    <span class="text-slate-200 font-medium">{{ $dl->user?->name ?? 'Personel' }}</span>
                                    <span class="font-mono text-slate-400">{{ $dl->downloaded_at?->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>

            {{-- Inline Multi-Format Preview --}}
            <section class="lg:col-span-7 p-4 sm:p-5 rounded-2xl sal-card flex flex-col gap-3">
                <div class="flex items-center justify-between border-b border-yellow-400/15 pb-3">
                    <h2 class="text-sm font-bold text-slate-100">Pratinjau Dokumen Pembelajaran</h2>
                    <span class="font-mono text-[11px] text-emerald-400">STORAGE PRIVAT TERPROTEKSI</span>
                </div>

                @php
                    $mode = $preview['mode'] ?? ($module->isPdf() ? 'pdf' : 'unsupported');
                @endphp

                @if ($mode === 'pdf')
                    <div class="w-full h-[640px] rounded-xl overflow-hidden border border-slate-800 bg-slate-950">
                        <iframe
                            src="{{ route('modules.preview', $module) }}#navpanes=0&view=FitH"
                            title="Pratinjau {{ $module->title }}"
                            class="w-full h-full"
                        ></iframe>
                    </div>
                @elseif ($mode === 'video')
                    <div class="w-full rounded-xl overflow-hidden border border-slate-800 bg-black flex items-center justify-center">
                        <video
                            src="{{ route('modules.preview', $module) }}"
                            controls
                            preload="metadata"
                            class="w-full max-h-[600px]"
                        >
                            Browser Anda tidak mendukung pemutar video HTML5.
                        </video>
                    </div>
                @elseif ($mode === 'image')
                    <div class="w-full max-h-[640px] overflow-auto rounded-xl border border-slate-800 bg-slate-950 p-3 flex items-center justify-center">
                        <img
                            src="{{ route('modules.preview', $module) }}"
                            alt="Pratinjau {{ $module->title }}"
                            class="max-w-full max-h-[600px] rounded-lg object-contain"
                        >
                    </div>
                @elseif ($mode === 'xlsx' && !empty($preview['sheets']))
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center gap-2">
                            @foreach ($preview['sheets'] as $sIdx => $sheet)
                                <button
                                    type="button"
                                    onclick="switchPreviewSheet({{ $sIdx }})"
                                    data-sheet-tab="{{ $sIdx }}"
                                    class="px-3 py-1.5 rounded-lg text-xs font-bold border transition cursor-pointer {{ $sIdx === 0 ? 'bg-yellow-400 text-[#02140d] border-yellow-300' : 'bg-slate-900 text-slate-300 border-slate-700 hover:border-yellow-400/50' }}"
                                >
                                    {{ $sheet['name'] }}
                                </button>
                            @endforeach
                        </div>
                        @foreach ($preview['sheets'] as $sIdx => $sheet)
                            <div data-sheet-panel="{{ $sIdx }}" class="{{ $sIdx === 0 ? '' : 'hidden' }} rounded-xl border border-slate-800 bg-slate-950/90 overflow-auto max-h-[560px]">
                                <table class="w-full text-left border-collapse text-xs">
                                    <tbody>
                                        @forelse ($sheet['rows'] as $rIdx => $row)
                                            <tr class="{{ $rIdx === 0 ? 'bg-emerald-950/70 text-yellow-300 font-bold sticky top-0' : 'border-t border-slate-800/80 hover:bg-slate-900/60' }}">
                                                <td class="px-2.5 py-1.5 font-mono text-[10px] text-slate-500 border-r border-slate-800 select-none">{{ $rIdx + 1 }}</td>
                                                @foreach ($row as $cell)
                                                    <td class="px-3 py-1.5 border-r border-slate-800/60 whitespace-nowrap max-w-[260px] truncate" title="{{ $cell }}">{{ $cell }}</td>
                                                @endforeach
                                            </tr>
                                        @empty
                                            <tr><td class="p-4 text-slate-400">Sheet ini kosong.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                                @if ($sheet['truncated'])
                                    <div class="p-2.5 text-[11px] font-mono text-yellow-300 bg-slate-900/90 border-t border-slate-800">
                                        Menampilkan 200 baris pertama. Unduh berkas untuk melihat seluruh data.
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <script>
                        function switchPreviewSheet(idx) {
                            document.querySelectorAll('[data-sheet-panel]').forEach((el) => {
                                el.classList.toggle('hidden', Number(el.getAttribute('data-sheet-panel')) !== idx);
                            });
                            document.querySelectorAll('[data-sheet-tab]').forEach((btn) => {
                                const active = Number(btn.getAttribute('data-sheet-tab')) === idx;
                                btn.className = active
                                    ? 'px-3 py-1.5 rounded-lg text-xs font-bold border transition cursor-pointer bg-yellow-400 text-[#02140d] border-yellow-300'
                                    : 'px-3 py-1.5 rounded-lg text-xs font-bold border transition cursor-pointer bg-slate-900 text-slate-300 border-slate-700 hover:border-yellow-400/50';
                            });
                        }
                    </script>
                @elseif ($mode === 'csv' && !empty($preview['rows']))
                    <div class="rounded-xl border border-slate-800 bg-slate-950/90 overflow-auto max-h-[600px]">
                        <table class="w-full text-left border-collapse text-xs">
                            <tbody>
                                @foreach ($preview['rows'] as $rIdx => $row)
                                    <tr class="{{ $rIdx === 0 ? 'bg-emerald-950/70 text-yellow-300 font-bold sticky top-0' : 'border-t border-slate-800/80 hover:bg-slate-900/60' }}">
                                        <td class="px-2.5 py-1.5 font-mono text-[10px] text-slate-500 border-r border-slate-800 select-none">{{ $rIdx + 1 }}</td>
                                        @foreach ($row as $cell)
                                            <td class="px-3 py-1.5 border-r border-slate-800/60 whitespace-nowrap max-w-[260px] truncate">{{ $cell }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @if (!empty($preview['truncated']))
                            <div class="p-2.5 text-[11px] font-mono text-yellow-300 bg-slate-900/90 border-t border-slate-800">
                                Menampilkan 200 baris pertama. Unduh berkas untuk melihat seluruh data.
                            </div>
                        @endif
                    </div>
                @elseif ($mode === 'docx' && !empty($preview['paragraphs']))
                    <div class="rounded-xl border border-slate-800 bg-slate-950/90 p-5 sm:p-6 overflow-y-auto max-h-[600px] space-y-3 text-sm text-slate-200 leading-relaxed">
                        @foreach ($preview['paragraphs'] as $para)
                            <p>{{ $para }}</p>
                        @endforeach
                        @if (!empty($preview['truncated']))
                            <div class="pt-3 border-t border-slate-800 text-xs font-mono text-yellow-300">
                                Pratinjau dibatasi 350 paragraf pertama. Unduh berkas untuk membaca dokumen lengkap.
                            </div>
                        @endif
                    </div>
                @elseif ($mode === 'pptx' && !empty($preview['slides']))
                    <div class="overflow-y-auto max-h-[600px] space-y-3 pr-1">
                        @foreach ($preview['slides'] as $slide)
                            <div class="p-4 rounded-xl border border-emerald-500/25 bg-slate-950/90 space-y-2">
                                <div class="font-mono text-[11px] font-bold text-yellow-300">SLIDE {{ $slide['number'] }}</div>
                                @forelse ($slide['lines'] as $line)
                                    <p class="text-sm text-slate-200 leading-snug">{{ $line }}</p>
                                @empty
                                    <p class="text-xs text-slate-500 italic">(Slide berisi gambar/grafik tanpa teks)</p>
                                @endforelse
                            </div>
                        @endforeach
                        @if (!empty($preview['truncated']))
                            <div class="p-2.5 text-xs font-mono text-yellow-300 bg-slate-900/90 rounded-lg">
                                Menampilkan 60 slide pertama. Unduh berkas untuk melihat presentasi lengkap beserta visualnya.
                            </div>
                        @endif
                    </div>
                @elseif ($mode === 'text' && isset($preview['text']))
                    <div class="rounded-xl border border-slate-800 bg-slate-950/95 p-4 overflow-auto max-h-[600px]">
                        <pre class="text-xs font-mono text-slate-200 whitespace-pre-wrap break-words leading-relaxed">{{ $preview['text'] }}</pre>
                        @if (!empty($preview['truncated']))
                            <div class="mt-3 pt-2 border-t border-slate-800 text-[11px] font-mono text-yellow-300">
                                Pratinjau dibatasi 128 KB pertama. Unduh berkas untuk melihat isi lengkap.
                            </div>
                        @endif
                    </div>
                @elseif ($mode === 'zip' && isset($preview['entries']))
                    <div class="rounded-xl border border-slate-800 bg-slate-950/90 overflow-auto max-h-[600px]">
                        <div class="px-4 py-2.5 bg-slate-900 border-b border-slate-800 text-xs font-mono text-emerald-300">
                            Daftar Isi Arsip ZIP ({{ count($preview['entries']) }} item{{ !empty($preview['truncated']) ? '+' : '' }})
                        </div>
                        <ul class="divide-y divide-slate-800/80 text-xs">
                            @forelse ($preview['entries'] as $entry)
                                <li class="px-4 py-2 flex items-center justify-between gap-3">
                                    <span class="font-mono text-slate-200 break-all">{{ $entry['name'] }}</span>
                                    <span class="font-mono text-[11px] text-slate-400 shrink-0">{{ number_format($entry['size'] / 1024, 1) }} KB</span>
                                </li>
                            @empty
                                <li class="px-4 py-3 text-slate-400">Arsip ZIP kosong.</li>
                            @endforelse
                        </ul>
                    </div>
                @else
                    <div class="flex-1 min-h-[320px] rounded-xl bg-slate-950/80 border border-dashed border-slate-700 flex flex-col items-center justify-center text-center p-8 space-y-4">
                        <div class="px-3 py-1 rounded-full bg-yellow-400/15 border border-yellow-400/35 font-mono text-xs text-yellow-300 uppercase">
                            Format {{ strtoupper($module->file_type) }}
                        </div>
                        <p class="text-sm text-slate-300 max-w-md">
                            {{ $preview['note'] ?? 'Format berkas ini tidak dapat ditampilkan langsung di browser.' }} Silakan unduh berkas <strong class="text-white">{{ $module->original_name }}</strong> untuk membukanya di perangkat Anda.
                        </p>
                        <a href="{{ route('modules.download', $module) }}" class="px-5 py-2.5 rounded-xl sal-btn-gradient font-bold text-xs">
                            Unduh Sekarang
                        </a>
                    </div>
                @endif
            </section>
        </div>
    </main>
</body>
</html>

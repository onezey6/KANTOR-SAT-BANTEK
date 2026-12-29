<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Kelola Modul Pembelajaran — Satuan Bantek</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 relative overflow-x-hidden">
    <div class="sal-bg-armor"></div>
    <img src="{{ asset('assets/images/logo-satuan.png') }}" alt="" class="sal-watermark" aria-hidden="true">

    <header class="sticky top-0 z-30 bg-slate-950/90 backdrop-blur-md border-b border-yellow-400/20">
        <div class="h-1 w-full sal-split-bar"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <img src="{{ asset('assets/images/logo-satuan.png') }}" alt="Logo Satuan Bantek" class="w-10 h-10 object-contain shrink-0">
                <div class="min-w-0">
                    <div class="text-sm sm:text-base font-bold text-slate-50 truncate">Manajemen Modul Pembelajaran</div>
                    <div class="text-[11px] font-mono text-yellow-400 truncate">UPLOAD &amp; KONTROL AKSES MATERI SATUAN BANTEK</div>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('modules.index') }}" class="px-3 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 border border-slate-700 text-xs font-semibold text-slate-200">
                    Pustaka Modul
                </a>
                <a href="{{ $dashboardUrl }}" class="px-3 py-2 rounded-xl bg-emerald-500/15 border border-emerald-400/35 text-xs font-bold text-emerald-300">
                    &larr; {{ $dashboardLabel }}
                </a>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 pb-12 space-y-6 relative z-10">
        @if (session('status'))
            <div class="p-4 rounded-2xl bg-emerald-950/70 border border-emerald-400/40 text-emerald-300 text-sm">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-rose-950/70 border border-rose-400/40 text-rose-200 text-xs space-y-1">
                <div class="font-bold">Periksa kembali data unggahan modul:</div>
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Form Upload Modul Baru --}}
            <section class="lg:col-span-5 p-6 rounded-2xl sal-card space-y-4">
                <div class="border-b border-yellow-400/15 pb-3">
                    <h1 class="text-base font-bold text-white">Unggah Modul Pembelajaran Baru</h1>
                    <p class="text-xs text-slate-400 mt-0.5">Mendukung berkas PDF, PPTX, dan DOCX (maks. 25 MB) di penyimpanan privat.</p>
                </div>

                <form method="POST" action="{{ route('modules.store') }}" enctype="multipart/form-data" class="space-y-3.5 text-xs">
                    @csrf
                    <div>
                        <label for="mod-title" class="block font-semibold text-slate-300 mb-1">Judul Modul</label>
                        <input id="mod-title" name="title" type="text" required value="{{ old('title') }}" placeholder="Contoh: SOP Penanganan Ancaman KBRN Tingkat Dasar" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100 focus:outline-none focus:border-yellow-400">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="mod-category" class="block font-semibold text-slate-300 mb-1">Kategori Materi</label>
                            <select id="mod-category" name="category" required class="w-full px-3 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100 focus:outline-none focus:border-yellow-400">
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat }}" @selected(old('category') === $cat)>{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="mod-visibility" class="block font-semibold text-slate-300 mb-1">Hak Akses Unduh</label>
                            <select id="mod-visibility" name="visibility" required class="w-full px-3 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100 focus:outline-none focus:border-yellow-400">
                                <option value="{{ \App\Models\LearningModule::VISIBILITY_ALL_PERSONNEL }}" @selected(old('visibility') === \App\Models\LearningModule::VISIBILITY_ALL_PERSONNEL)>Semua Personel Login</option>
                                <option value="{{ \App\Models\LearningModule::VISIBILITY_ROOM_ONLY }}" @selected(old('visibility') === \App\Models\LearningModule::VISIBILITY_ROOM_ONLY)>Khusus Ruangan Tertentu</option>
                            </select>
                        </div>
                    </div>

                    @if (auth()->user()->isSuperAdmin())
                        <div>
                            <label for="mod-room" class="block font-semibold text-slate-300 mb-1">Ruangan Terkait (Opsional untuk Semua Personel)</label>
                            <select id="mod-room" name="room_id" class="w-full px-3 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100 focus:outline-none focus:border-yellow-400">
                                <option value="">Lintas Satuan Bantek (Umum)</option>
                                @foreach ($rooms as $r)
                                    <option value="{{ $r->id }}" @selected((string) old('room_id') === (string) $r->id)>{{ $r->code }} — {{ $r->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <label for="mod-summary" class="block font-semibold text-slate-300 mb-1">Ringkasan Singkat (Tampil di Katalog)</label>
                        <textarea id="mod-summary" name="summary" rows="2" placeholder="Penjelasan ringkas isi modul (1–2 kalimat)..." class="w-full px-3.5 py-2 rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100 focus:outline-none focus:border-yellow-400">{{ old('summary') }}</textarea>
                    </div>

                    <div>
                        <label for="mod-description" class="block font-semibold text-slate-300 mb-1">Uraian Materi Lengkap</label>
                        <textarea id="mod-description" name="description" rows="4" placeholder="Daftar pokok bahasan atau tujuan pembelajaran..." class="w-full px-3.5 py-2 rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100 focus:outline-none focus:border-yellow-400">{{ old('description') }}</textarea>
                    </div>

                    <div>
                        <label for="mod-file" class="block font-semibold text-slate-300 mb-1">Berkas Modul (PDF / PPTX / DOCX)</label>
                        <input id="mod-file" name="file" type="file" required accept=".pdf,.ppt,.pptx,.doc,.docx" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-300 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-yellow-400 file:text-slate-950 file:font-bold">
                    </div>

                    <button type="submit" class="w-full py-3 rounded-xl sal-btn-gradient font-extrabold text-sm cursor-pointer">
                        Simpan &amp; Publikasikan Modul
                    </button>
                </form>
            </section>

            {{-- Daftar Modul & Audit Unduhan --}}
            <section class="lg:col-span-7 space-y-6">
                <div class="rounded-2xl sal-card overflow-hidden">
                    <div class="px-5 py-4 border-b border-yellow-400/15 flex items-center justify-between">
                        <h2 class="text-base font-bold text-white">Daftar Modul Terkelola ({{ $modules->total() }})</h2>
                    </div>

                    <div class="divide-y divide-slate-800/80">
                        @forelse ($modules as $mod)
                            <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2 py-0.5 rounded bg-emerald-400/15 border border-emerald-400/35 font-mono text-[10px] text-emerald-300">{{ $mod->category }}</span>
                                        <span class="px-2 py-0.5 rounded bg-slate-950 border border-slate-700 font-mono text-[10px] text-yellow-300 uppercase">{{ $mod->file_type }} &bull; {{ $mod->formattedFileSize() }}</span>
                                        @if ($mod->visibility === \App\Models\LearningModule::VISIBILITY_ROOM_ONLY)
                                            <span class="px-2 py-0.5 rounded bg-amber-400/15 border border-amber-400/40 font-mono text-[10px] text-amber-300">KHUSUS RUANG</span>
                                        @endif
                                    </div>
                                    <a href="{{ route('modules.show', $mod) }}" class="block text-sm font-bold text-slate-100 hover:text-yellow-300">{{ $mod->title }}</a>
                                    <div class="text-[11px] text-slate-400">
                                        {{ $mod->room ? $mod->room->name : 'Lintas Satuan' }} &bull; {{ $mod->download_count }} unduhan &bull; oleh {{ $mod->uploader?->name ?? 'Admin' }}
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <a href="{{ route('modules.download', $mod) }}" class="px-2.5 py-1.5 rounded-lg bg-emerald-500/20 border border-emerald-400/35 text-emerald-300 font-semibold hover:bg-emerald-500/30">
                                        Unduh
                                    </a>
                                    <form method="POST" action="{{ route('modules.destroy', $mod) }}" onsubmit="return confirm('Hapus modul pembelajaran ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-500/15 border border-rose-400/35 text-rose-300 font-semibold hover:bg-rose-500/25 cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <div class="p-8 text-center text-xs text-slate-400">Belum ada modul yang Anda kelola.</div>
                        @endforelse
                    </div>

                    @if ($modules->hasPages())
                        <div class="p-4 border-t border-slate-800">
                            {{ $modules->links() }}
                        </div>
                    @endif
                </div>

                {{-- Audit Unduhan --}}
                <div class="rounded-2xl sal-card overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-yellow-400/15 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-white">Audit Unduhan Modul Terbaru (WIB)</h2>
                        <span class="font-mono text-[11px] text-emerald-400">TERCATAT OTOMATIS</span>
                    </div>
                    <div class="divide-y divide-slate-800/70 text-xs max-h-64 overflow-y-auto">
                        @forelse ($recentDownloads as $dl)
                            <div class="px-5 py-3 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="font-semibold text-slate-100 truncate">{{ $dl->module?->title ?? 'Modul Dihapus' }}</div>
                                    <div class="text-[11px] text-slate-400">
                                        Diunduh oleh <strong class="text-emerald-300">{{ $dl->user?->name ?? '-' }}</strong> ({{ $dl->user?->username ?? '-' }}) &bull; IP {{ $dl->ip_address ?? '-' }}
                                    </div>
                                </div>
                                <span class="font-mono text-[11px] text-slate-400 whitespace-nowrap">
                                    {{ $dl->downloaded_at?->copy()->timezone('Asia/Jakarta')->format('d/m H:i') }} WIB
                                </span>
                            </div>
                        @empty
                            <div class="p-6 text-center text-slate-400">Belum ada aktivitas unduhan modul tercatat.</div>
                        @endforelse
                    </div>
                </div>
            </section>
        </div>
    </main>
</body>
</html>

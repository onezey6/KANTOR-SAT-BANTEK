<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Modul Pembelajaran Satuan Bantek — Sistem Komando Kantor</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo-satuan.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 relative overflow-x-hidden">
    <div class="sal-bg-armor"></div>
    <img src="{{ asset('assets/images/logo-satuan.png') }}" alt="" class="sal-watermark" aria-hidden="true">

    <header class="sticky top-0 z-30 bg-slate-950/90 backdrop-blur-md border-b border-yellow-400/20">
        <div class="h-1 w-full sal-split-bar"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 min-w-0">
                    <img src="{{ asset('assets/images/logo-satuan.png') }}" alt="Logo Satuan Bantek" class="w-10 h-10 object-contain shrink-0">
                    <div class="min-w-0">
                        <div class="text-sm sm:text-base font-bold text-slate-50 truncate">Modul Pembelajaran Satuan Bantek</div>
                        <div class="text-[11px] font-mono text-yellow-400 truncate">
                            {{ $isModuleOnly ? 'AKUN KHUSUS MODUL' : 'PUSTAKA MATERI INTERNAL' }} &bull; {{ auth()->user()->name }}
                        </div>
                    </div>
                </a>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('home') }}" class="hidden sm:inline-flex px-3 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 border border-slate-700 text-xs font-semibold text-slate-200 transition">
                    Profil Satuan
                </a>
                @if ($dashboardUrl)
                    <a href="{{ $dashboardUrl }}" class="px-3 py-2 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-400/35 text-xs font-bold text-emerald-300 transition">
                        &larr; {{ $dashboardLabel }}
                    </a>
                @endif
                @if ($canManage)
                    <a href="{{ route('modules.manage') }}" class="px-3.5 py-2 rounded-xl sal-btn-gradient text-xs font-bold whitespace-nowrap">
                        + Kelola / Upload
                    </a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-3 py-2 rounded-xl bg-slate-900 hover:bg-rose-950/80 border border-slate-700 hover:border-rose-500/40 text-xs font-semibold text-slate-200 transition cursor-pointer">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 pb-12 space-y-6 relative z-10">
        @if (session('status'))
            <div class="p-4 rounded-2xl bg-emerald-950/70 border border-emerald-400/40 text-emerald-300 text-sm">
                {{ session('status') }}
            </div>
        @endif

        <section class="p-5 sm:p-6 rounded-2xl sal-card space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-50">Katalog Materi &amp; SOP Satuan Bantek</h1>
                    <p class="text-xs sm:text-sm text-slate-400 mt-0.5">Baca pratinjau PDF langsung di browser atau unduh dokumen pembelajaran resmi. Setiap unduhan tercatat dalam log audit.</p>
                </div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-500/15 border border-emerald-400/30 font-mono text-xs text-emerald-300 self-start">
                    {{ $modules->total() }} Modul Tersedia
                </span>
            </div>

            <form method="GET" action="{{ route('modules.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 pt-1">
                <div class="md:col-span-5">
                    <input
                        type="text"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Cari judul atau ringkasan materi..."
                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100 placeholder-slate-500 focus:outline-none focus:border-yellow-400"
                    >
                </div>
                <div class="md:col-span-3">
                    <select name="category" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100 focus:outline-none focus:border-yellow-400">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}" @selected($selectedCategory === $cat)>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <select name="room" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100 focus:outline-none focus:border-yellow-400">
                        <option value="">Semua Sumber</option>
                        <option value="general" @selected($selectedRoom === 'general')>Lintas Satuan</option>
                        @foreach ($rooms as $r)
                            <option value="{{ $r->id }}" @selected($selectedRoom === (string) $r->id)>{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2 flex gap-2">
                    <button type="submit" class="flex-1 py-2.5 px-3 rounded-xl sal-btn-gradient font-bold text-xs cursor-pointer">
                        Filter
                    </button>
                    @if ($search !== '' || $selectedCategory !== '' || $selectedRoom !== '')
                        <a href="{{ route('modules.index') }}" class="py-2.5 px-3 rounded-xl bg-slate-900 border border-slate-700 text-xs text-slate-300 hover:border-yellow-400 flex items-center">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </section>

        <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse ($modules as $mod)
                <article class="p-5 rounded-2xl sal-card flex flex-col justify-between gap-5">
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-400/15 border border-emerald-400/35 font-mono text-[11px] font-semibold text-emerald-300">
                                {{ $mod->category }}
                            </span>
                            <div class="flex items-center gap-1.5">
                                @if ($mod->visibility === \App\Models\LearningModule::VISIBILITY_ROOM_ONLY)
                                    <span class="px-2 py-0.5 rounded bg-amber-400/15 border border-amber-400/35 font-mono text-[10px] text-amber-300">KHUSUS RUANG</span>
                                @endif
                                <span class="px-2 py-0.5 rounded bg-slate-950 border border-yellow-400/25 font-mono text-[10px] text-yellow-300 uppercase">
                                    {{ strtoupper($mod->file_type) }} &bull; {{ $mod->formattedFileSize() }}
                                </span>
                            </div>
                        </div>

                        <h2 class="text-base font-bold text-slate-50 leading-snug">
                            <a href="{{ route('modules.show', $mod) }}" class="hover:text-yellow-300 transition">{{ $mod->title }}</a>
                        </h2>

                        <p class="text-xs text-slate-300/90 leading-relaxed">
                            {{ $mod->summary ?: \Illuminate\Support\Str::limit((string) $mod->description, 140) }}
                        </p>
                    </div>

                    <div class="pt-4 border-t border-yellow-400/15 space-y-3">
                        <div class="flex items-center justify-between text-[11px] font-mono text-slate-400">
                            <span>{{ $mod->room ? $mod->room->name : 'Lintas Satuan Bantek' }}</span>
                            <span>{{ $mod->download_count }} unduhan</span>
                        </div>

                        <div class="flex items-center gap-2">
                            <a href="{{ route('modules.show', $mod) }}" class="flex-1 py-2 px-3 rounded-xl bg-emerald-500/20 hover:bg-emerald-500/30 border border-emerald-400/40 text-emerald-300 font-bold text-xs text-center transition">
                                Detail &amp; Pratinjau
                            </a>
                            <a href="{{ route('modules.download', $mod) }}" class="py-2 px-3.5 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-slate-950 font-extrabold text-xs transition">
                                Unduh
                            </a>
                        </div>
                    </div>
                </article>
            @empty
                <div class="col-span-full p-10 rounded-2xl sal-card text-center space-y-2">
                    <div class="text-sm font-semibold text-slate-200">Tidak ada modul pembelajaran yang sesuai filter.</div>
                    <p class="text-xs text-slate-400">Coba ubah kata kunci pencarian atau reset filter kategori.</p>
                </div>
            @endforelse
        </section>

        @if ($modules->hasPages())
            <div class="pt-2">
                {{ $modules->links() }}
            </div>
        @endif
    </main>
</body>
</html>

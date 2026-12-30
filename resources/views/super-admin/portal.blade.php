<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Portal Komando 9 Ruangan — Sistem Komando Kantor</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo-satuan.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 relative overflow-x-hidden">
    <div class="sal-bg-armor"></div>
    <img src="{{ asset('assets/images/logo-satuan.png') }}" alt="" class="sal-watermark" aria-hidden="true">

    <header class="sticky top-0 z-30 bg-slate-950/85 backdrop-blur-md border-b border-yellow-400/20">
        <div class="h-1 w-full sal-split-bar"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <img
                    src="{{ asset('assets/images/logo-satuan.png') }}"
                    alt="Logo Satya Acitya Lokatara"
                    class="w-11 h-11 object-contain shrink-0 drop-shadow-[0_0_12px_rgba(250,204,21,0.3)]"
                >
                <div>
                    <div class="text-sm sm:text-base font-bold text-slate-50 leading-tight">Sistem Komando Kantor</div>
                    <div class="text-[11px] text-yellow-400/90 font-mono tracking-wide">SATYA ACITYA LOKATARA // PORTAL SUPER ADMIN</div>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                <a href="{{ route('home') }}" class="hidden md:inline-flex px-3 py-2 rounded-xl bg-slate-900/90 hover:bg-slate-800 border border-slate-700 text-xs font-semibold text-slate-200 whitespace-nowrap transition">
                    Profil Satuan
                </a>
                <a href="{{ route('modules.manage') }}" class="px-3 py-2 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-400/35 text-xs font-bold text-emerald-300 whitespace-nowrap transition">
                    Kelola Modul
                </a>
                <a href="{{ route('super-admin.users.index') }}" class="px-3.5 py-2 rounded-xl sal-btn-gradient text-xs font-bold whitespace-nowrap">
                    Kelola User
                </a>
                <div class="hidden sm:block text-right">
                    <div class="text-sm font-semibold text-slate-100">{{ auth()->user()->name }}</div>
                    <div class="text-xs font-mono text-emerald-400">{{ auth()->user()->username }} &bull; super_admin</div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-900/90 hover:bg-rose-950/80 border border-yellow-400/25 hover:border-rose-500/40 text-xs font-semibold text-slate-200 hover:text-rose-200 transition cursor-pointer">
                        Keluar Sesi
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 pb-10 space-y-8 relative z-10">
        <section>
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-5">
                <div>
                    <h1 class="text-2xl font-bold text-slate-50">Pemantauan Global &amp; Pemilihan Ruangan</h1>
                    <p class="text-sm text-slate-400 mt-1">Pilih salah satu dari 9 ruangan untuk masuk ke konsol operasional masing-masing bidang.</p>
                </div>
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-slate-900/90 border border-emerald-400/35 text-xs font-mono text-emerald-400">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>Alokasi Server 1 TB: {{ $summary['total_allocated_gb'] }} / {{ $summary['total_server_gb'] }} GB (Terpakai {{ $summary['total_used_label'] }})</span>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="p-5 rounded-2xl sal-card">
                    <div class="text-xs font-medium text-slate-400">Ruangan Aktif</div>
                    <div class="mt-2 flex items-baseline justify-between">
                        <span class="text-3xl font-bold tabular-nums text-emerald-400">{{ $summary['active_rooms'] }}</span>
                        <span class="text-xs font-mono text-slate-400">dari {{ $rooms->count() }} ruang</span>
                    </div>
                </div>

                <div class="p-5 rounded-2xl sal-card">
                    <div class="text-xs font-medium text-slate-400">Total Arsip Digital</div>
                    <div class="mt-2 flex items-baseline justify-between">
                        <span class="text-3xl font-bold tabular-nums text-yellow-400">{{ $summary['total_documents'] }}</span>
                        <span class="text-xs font-mono text-slate-400">Private Disk</span>
                    </div>
                </div>

                <div class="p-5 rounded-2xl sal-card">
                    <div class="text-xs font-medium text-slate-400">Kegiatan Berjalan</div>
                    <div class="mt-2 flex items-baseline justify-between">
                        <span class="text-3xl font-bold tabular-nums text-amber-300">{{ $summary['ongoing_activities'] }}</span>
                        <span class="text-xs font-mono text-slate-400">Status Ongoing</span>
                    </div>
                </div>

                <div class="p-5 rounded-2xl sal-card">
                    <div class="text-xs font-medium text-slate-400">User Aktif</div>
                    <div class="mt-2 flex items-baseline justify-between">
                        <span class="text-3xl font-bold tabular-nums text-slate-100">{{ $summary['active_users'] }}</span>
                        <span class="text-xs font-mono text-slate-400">Personel</span>
                    </div>
                </div>
            </div>
        </section>

        <section>
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-bold text-slate-100">Matriks 9 Ruangan Komando</h2>
                <span class="text-xs text-yellow-400/90 font-mono">GRID 3x3 // ISOLASI PER SLUG</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach ($rooms as $room)
                    <article class="flex flex-col justify-between p-5 rounded-2xl sal-card sal-card-split hover:border-yellow-400/55 transition">
                        <div>
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-slate-950/90 border border-yellow-400/30 flex items-center justify-center text-yellow-400">
                                        <x-room-icon :name="$room->icon" class="w-5 h-5" />
                                    </div>
                                    <div>
                                        <span class="inline-block px-2 py-0.5 rounded-md bg-slate-950/90 border border-emerald-500/30 font-mono text-xs font-bold text-yellow-400">{{ $room->code }}</span>
                                        <h3 class="mt-1 text-base font-bold text-slate-50">{{ $room->name }}</h3>
                                    </div>
                                </div>

                                @if ($room->is_active)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-400/15 border border-emerald-400/35 text-emerald-300 text-xs font-medium">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-rose-400/15 border border-rose-400/35 text-rose-300 text-xs font-medium">
                                        Nonaktif
                                    </span>
                                @endif
                            </div>

                            @if ($room->description)
                                <p class="mt-3 text-xs text-slate-300/80 line-clamp-2">{{ $room->description }}</p>
                            @endif

                            <dl class="mt-4 pt-4 border-t border-yellow-400/15 grid grid-cols-3 gap-2 text-center">
                                <div class="p-2 rounded-xl bg-slate-950/75 border border-slate-800/80">
                                    <dt class="text-[11px] text-slate-400">Arsip</dt>
                                    <dd class="mt-0.5 font-mono text-sm font-bold tabular-nums text-slate-100">{{ $room->documents_count }}</dd>
                                </div>
                                <div class="p-2 rounded-xl bg-slate-950/75 border border-slate-800/80">
                                    <dt class="text-[11px] text-slate-400">Giat Aktif</dt>
                                    <dd class="mt-0.5 font-mono text-sm font-bold tabular-nums text-yellow-400">{{ $room->active_activities_count }}</dd>
                                </div>
                                <div class="p-2 rounded-xl bg-slate-950/75 border border-slate-800/80">
                                    <dt class="text-[11px] text-slate-400">Personel</dt>
                                    <dd class="mt-0.5 font-mono text-sm font-bold tabular-nums text-emerald-400">{{ $room->active_users_count }}</dd>
                                </div>
                            </dl>

                            @php
                                $rq = $roomQuotas[$room->id] ?? null;
                            @endphp
                            @if ($rq)
                                <div class="mt-3 p-3 rounded-xl bg-slate-950/80 border border-slate-800/90 space-y-2">
                                    <div class="flex items-center justify-between text-[11px]">
                                        <span class="text-slate-400">Kuota Storage</span>
                                        <span class="font-mono {{ $rq['is_full'] ? 'text-rose-400' : ($rq['is_warning'] ? 'text-amber-300' : 'text-emerald-300') }}">
                                            {{ $rq['used_label'] }} / {{ $rq['quota_label'] }}
                                        </span>
                                    </div>
                                    <div class="h-1.5 w-full rounded-full bg-slate-900 overflow-hidden">
                                        <div
                                            class="h-full {{ $rq['is_full'] ? 'bg-rose-500' : ($rq['is_warning'] ? 'bg-amber-400' : 'bg-emerald-400') }}"
                                            style="width: {{ max(2, $rq['percent']) }}%"
                                        ></div>
                                    </div>
                                    <form method="POST" action="{{ route('super-admin.rooms.quota', $room->slug) }}" class="flex items-center gap-1.5 pt-1">
                                        @csrf
                                        @method('PATCH')
                                        <input
                                            type="number"
                                            name="storage_quota_gb"
                                            min="5"
                                            max="4096"
                                            value="{{ $rq['quota_gb'] }}"
                                            class="w-20 px-2 py-1 rounded-lg bg-slate-900 border border-slate-700 font-mono text-[11px] text-slate-100"
                                            aria-label="Kuota GB {{ $room->name }}"
                                        >
                                        <span class="text-[11px] text-slate-400">GB</span>
                                        <button type="submit" class="ml-auto px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-slate-800 border border-yellow-400/30 text-[11px] font-semibold text-yellow-300 cursor-pointer">
                                            Simpan Kuota
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>

                        <div class="mt-5">
                            <a
                                href="{{ route('rooms.dashboard', $room->slug) }}"
                                class="w-full inline-flex items-center justify-center px-4 py-2.5 rounded-xl sal-btn-gradient font-bold text-sm transition shadow-md shadow-emerald-950/40"
                            >
                                Masuk Ruangan
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="rounded-2xl sal-card overflow-hidden">
            <div class="px-5 py-4 border-b border-yellow-400/15 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-100">6 Log Aktivitas Terbaru Lintas Ruangan</h2>
                    <p class="text-xs text-slate-400">Rekam jejak otomatis autentikasi, perubahan data, dan akses berkas privat.</p>
                </div>
                <span class="text-xs font-mono text-yellow-400">AUDIT TRAIL LIVE</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-950/80 text-xs text-slate-400 border-b border-yellow-400/15">
                        <tr>
                            <th class="px-4 py-3 font-medium">Waktu</th>
                            <th class="px-4 py-3 font-medium">Personel</th>
                            <th class="px-4 py-3 font-medium">Ruangan</th>
                            <th class="px-4 py-3 font-medium">Aksi</th>
                            <th class="px-4 py-3 font-medium">Deskripsi Aktivitas</th>
                            <th class="px-4 py-3 font-medium">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/70">
                        @forelse ($recentLogs as $log)
                            <tr class="hover:bg-slate-800/35">
                                <td class="px-4 py-3 font-mono text-xs text-slate-400 whitespace-nowrap">
                                    {{ $log->created_at?->format('d/m/Y H:i:s') }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="font-medium text-slate-200">{{ $log->user?->name ?? 'Sistem' }}</div>
                                    <div class="text-xs font-mono text-slate-500">{{ $log->user?->username }}</div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($log->room)
                                        <span class="px-2 py-0.5 rounded bg-slate-950 border border-yellow-400/25 font-mono text-xs text-yellow-400">{{ $log->room->code }}</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-slate-950 border border-slate-800 font-mono text-xs text-slate-400">PUSAT</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @php
                                        $actionColor = match ($log->action) {
                                            'create', 'login' => 'text-emerald-400 bg-emerald-400/10 border-emerald-400/30',
                                            'update', 'download' => 'text-amber-300 bg-amber-400/10 border-amber-400/30',
                                            'delete' => 'text-rose-400 bg-rose-400/10 border-rose-400/30',
                                            default => 'text-yellow-400 bg-yellow-400/10 border-yellow-400/30',
                                        };
                                    @endphp
                                    <span class="px-2 py-0.5 rounded border font-mono text-xs {{ $actionColor }}">{{ $log->action }}</span>
                                </td>
                                <td class="px-4 py-3 text-slate-300">{{ $log->description }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-500 whitespace-nowrap">{{ $log->ip_address ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada catatan log aktivitas pada sistem.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>

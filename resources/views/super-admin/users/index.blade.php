<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Manajemen User Komando — Super Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 relative overflow-x-hidden">
    <div class="sal-bg-armor"></div>
    <img src="{{ asset('assets/images/logo-satuan.png') }}" alt="" class="sal-watermark" aria-hidden="true">

    <header class="sticky top-0 z-30 bg-slate-950/85 backdrop-blur-md border-b border-yellow-400/20">
        <div class="h-1 w-full sal-split-bar"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <img src="{{ asset('assets/images/logo-satuan.png') }}" alt="Logo Satya Acitya Lokatara" class="w-10 h-10 object-contain shrink-0">
                <div>
                    <div class="text-sm sm:text-base font-bold text-slate-50 leading-tight">Manajemen Akun Personel &amp; Ruangan</div>
                    <div class="text-[11px] text-yellow-400/90 font-mono">SUPER ADMIN // BUAT &amp; KELOLA USER 9 RUANGAN</div>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <form method="POST" action="{{ route('super-admin.users.sync-sdm-modul') }}">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-400/35 text-xs font-bold text-emerald-300 whitespace-nowrap cursor-pointer">
                        ↻ Sinkron Akun Modul SDM ({{ $moduleAccountsCount }})
                    </button>
                </form>
                <a href="{{ route('super-admin.users.module-pdf') }}" class="px-3.5 py-2 rounded-xl bg-cyan-500/15 hover:bg-cyan-500/25 border border-cyan-400/35 text-xs font-bold text-cyan-300 whitespace-nowrap">
                    ⬇ PDF Akun Modul (SDM)
                </a>
                <a href="{{ route('super-admin.users.pdf') }}" class="px-3.5 py-2 rounded-xl sal-btn-gradient text-xs font-bold whitespace-nowrap">
                    ⬇ PDF Akun Ruangan
                </a>
                <a href="{{ route('super-admin.portal') }}" class="px-3.5 py-2 rounded-xl bg-slate-900/90 border border-yellow-400/30 text-xs font-semibold text-yellow-300 hover:bg-yellow-400/15 transition">
                    &larr; Kembali ke Portal 9R
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-900/90 hover:bg-rose-950/80 border border-slate-700 hover:border-rose-500/40 text-xs font-semibold text-slate-200 cursor-pointer">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 pb-28 space-y-8 relative z-10">
        @if (session('status'))
            <div class="p-4 rounded-2xl bg-emerald-950/60 border border-emerald-400/40 text-emerald-300 text-sm">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-rose-950/60 border border-rose-400/40 text-rose-300 text-sm space-y-1">
                <div class="font-semibold">Periksa kembali data user:</div>
                <ul class="list-disc list-inside text-xs space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Form Buat User Baru -->
            <section class="lg:col-span-4 p-6 rounded-2xl sal-card sal-card-split h-fit space-y-4">
                <div>
                    <h2 class="text-base font-bold text-slate-50">Buat Akun Personel Baru</h2>
                    <p class="text-xs text-slate-400 mt-0.5">Saat login, user ruangan langsung masuk ke dashboard ruangannya masing-masing.</p>
                </div>

                <form method="POST" action="{{ route('super-admin.users.store') }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Nama Lengkap *</label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Bripda Andi" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1">Username *</label>
                            <input type="text" name="username" value="{{ old('username') }}" required placeholder="staf_ops_2" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 font-mono text-xs text-slate-100">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1">Password *</label>
                            <input type="password" name="password" required placeholder="Bebas sesuai keinginan" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Email (Opsional)</label>
                        <input type="email" name="email" value="{{ old('email') }}" placeholder="personel@komando.internal" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1">Peran Utama *</label>
                            <select name="role" id="create-role" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                                <option value="admin_ruang" @selected(old('role', 'admin_ruang') === 'admin_ruang')>Admin Ruangan</option>
                                <option value="staf" @selected(old('role') === 'staf')>Staf Ruangan</option>
                                <option value="modul" @selected(old('role') === 'modul')>Khusus Modul (SDM)</option>
                                <option value="super_admin" @selected(old('role') === 'super_admin')>Super Admin</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1">Penempatan Ruangan</label>
                            <select name="room_id" id="create-room" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                                <option value="">-- Pilih Ruangan --</option>
                                @foreach ($rooms as $r)
                                    <option value="{{ $r->id }}" data-slug="{{ $r->slug }}" @selected((int) old('room_id') === $r->id)>{{ $r->code }} — {{ $r->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div id="create-logistik-role-wrap" class="hidden">
                        <label class="block text-xs font-medium text-yellow-300 mb-1">Role Khusus Logistik</label>
                        <select name="logistik_role" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-yellow-400/30 text-xs text-slate-100">
                            <option value="">-- Sesuai Peran Utama --</option>
                            @foreach ($logistikRoles as $val => $label)
                                <option value="{{ $val }}" @selected(old('logistik_role') === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1">Pangkat</label>
                            <input type="text" name="rank" value="{{ old('rank') }}" placeholder="Bripka / AKP" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1">NRP</label>
                            <input type="text" name="nrp" value="{{ old('nrp') }}" placeholder="Nomor NRP" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 font-mono text-xs text-slate-100">
                        </div>
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs text-slate-300 cursor-pointer pt-1">
                        <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-700 bg-slate-900 text-yellow-400">
                        <span>Akun langsung aktif</span>
                    </label>

                    <button type="submit" class="w-full py-2.5 rounded-xl sal-btn-gradient font-bold text-xs cursor-pointer">
                        + Simpan &amp; Buat User Baru
                    </button>
                </form>
            </section>

            <!-- Daftar User -->
            <section class="lg:col-span-8 space-y-4">
                <form id="user-filter-form" method="GET" action="{{ route('super-admin.users.index') }}" class="p-4 rounded-2xl sal-card grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <input id="user-filter-q" type="text" name="q" value="{{ $search }}" placeholder="Cari nama / username / NRP..." autocomplete="off" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                    <select id="user-filter-room" name="room_id" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                        <option value="0">Semua Ruangan</option>
                        @foreach ($rooms as $r)
                            <option value="{{ $r->id }}" @selected($selectedRoom === $r->id)>{{ $r->code }} — {{ $r->name }}</option>
                        @endforeach
                    </select>
                    <select id="user-filter-role" name="role" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-100">
                        <option value="">Semua Peran</option>
                        <option value="super_admin" @selected($selectedRole === 'super_admin')>Super Admin</option>
                        <option value="admin_ruang" @selected($selectedRole === 'admin_ruang')>Admin Ruangan</option>
                        <option value="staf" @selected($selectedRole === 'staf')>Staf Ruangan</option>
                        <option value="modul" @selected($selectedRole === 'modul')>Khusus Modul (SDM)</option>
                    </select>
                    <div class="flex gap-2">
                        <button type="submit" class="flex-1 py-2 rounded-xl sal-btn-gradient text-xs font-bold cursor-pointer">Filter</button>
                        <a href="{{ route('super-admin.users.index') }}" class="py-2 px-3 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-300">Reset</a>
                    </div>
                </form>

                <div id="users-table-wrap" class="rounded-2xl sal-card overflow-hidden transition-opacity duration-150">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-950/80 text-slate-400 border-b border-yellow-400/15">
                                <tr>
                                    <th class="px-4 py-3">Personel</th>
                                    <th class="px-4 py-3">Ruangan Tujuan</th>
                                    <th class="px-4 py-3">Peran</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/70">
                                @forelse ($users as $u)
                                    <tr class="hover:bg-slate-800/35">
                                        <td class="px-4 py-3">
                                            <div class="font-semibold text-slate-100">{{ $u->name }}</div>
                                            <div class="font-mono text-[11px] text-yellow-400">{{ $u->username }}</div>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            @if ($u->room)
                                                <span class="px-2 py-0.5 rounded bg-slate-950 border border-emerald-400/30 font-mono text-[11px] text-emerald-300">
                                                    {{ $u->room->code }} &bull; {{ $u->room->name }}
                                                </span>
                                            @elseif ($u->isModuleOnly())
                                                <span class="px-2 py-0.5 rounded bg-slate-950 border border-cyan-400/35 font-mono text-[11px] text-cyan-300">KHUSUS MODUL</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded bg-slate-950 border border-yellow-400/35 font-mono text-[11px] text-yellow-300">PUSAT (PORTAL)</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="font-mono text-slate-200">{{ $u->role }}</span>
                                            @if ($u->logistik_role)
                                                <div class="text-[10px] font-mono text-amber-300">{{ $u->logistik_role->label() }}</div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            @if ($u->is_active)
                                                <span class="px-2 py-0.5 rounded-full bg-emerald-400/15 border border-emerald-400/35 text-emerald-300">Aktif</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full bg-rose-400/15 border border-rose-400/35 text-rose-300">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5">
                                                <a href="{{ route('super-admin.users.edit', $u) }}" class="px-2.5 py-1 rounded-lg bg-amber-400/15 border border-amber-400/35 text-amber-300 hover:bg-amber-400/25">
                                                    Ubah
                                                </a>
                                                @if ($u->id !== auth()->id())
                                                    <form method="POST" action="{{ route('super-admin.users.toggle', $u) }}">
                                                        @csrf
                                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-950 border border-slate-700 text-slate-300 hover:border-yellow-400 cursor-pointer">
                                                            {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                        </button>
                                                    </form>
                                                    <form method="POST" action="{{ route('super-admin.users.destroy', $u) }}" onsubmit="return confirm('Hapus permanen akun {{ $u->username }}?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-500/15 border border-rose-500/35 text-rose-300 hover:bg-rose-500/25 cursor-pointer">
                                                            Hapus
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-8 text-center text-slate-400">Tidak ada user yang cocok dengan filter.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($users->hasPages())
                        <div class="px-4 py-3 border-t border-yellow-400/15">
                            {{ $users->links() }}
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </main>

    <script>
        (function () {
            const roleSel = document.getElementById('create-role');
            const roomSel = document.getElementById('create-room');
            const logWrap = document.getElementById('create-logistik-role-wrap');

            function syncFields() {
                const noRoom = roleSel.value === 'super_admin' || roleSel.value === 'modul';
                roomSel.disabled = noRoom;
                if (noRoom) {
                    roomSel.value = '';
                }
                const opt = roomSel.options[roomSel.selectedIndex];
                const isLogistik = !noRoom && opt && opt.dataset.slug === 'logistik';
                logWrap.classList.toggle('hidden', !isLogistik);
            }

            roleSel.addEventListener('change', syncFields);
            roomSel.addEventListener('change', syncFields);
            syncFields();

            const filterForm = document.getElementById('user-filter-form');
            const filterQ = document.getElementById('user-filter-q');
            const filterRoom = document.getElementById('user-filter-room');
            const filterRole = document.getElementById('user-filter-role');
            const tableWrap = document.getElementById('users-table-wrap');

            if (filterForm && filterQ && filterRoom && filterRole && tableWrap) {
                let debounceTimer = null;
                let activeController = null;

                async function applyLiveFilter() {
                    if (activeController) {
                        activeController.abort();
                    }
                    activeController = new AbortController();

                    const params = new URLSearchParams(new FormData(filterForm));
                    const url = filterForm.action + '?' + params.toString();
                    tableWrap.style.opacity = '0.55';

                    try {
                        const res = await fetch(url, {
                            headers: { 'X-Requested-With': 'XMLHttpRequest' },
                            credentials: 'same-origin',
                            signal: activeController.signal,
                        });
                        if (!res.ok) return;
                        const html = await res.text();
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        const nextWrap = doc.getElementById('users-table-wrap');
                        if (nextWrap) {
                            tableWrap.innerHTML = nextWrap.innerHTML;
                            history.replaceState(null, '', url);
                        }
                    } catch (e) {
                        if (e.name !== 'AbortError') {
                            filterForm.submit();
                        }
                    } finally {
                        tableWrap.style.opacity = '1';
                    }
                }

                filterQ.addEventListener('input', () => {
                    clearTimeout(debounceTimer);
                    debounceTimer = setTimeout(applyLiveFilter, 250);
                });
                filterRoom.addEventListener('change', applyLiveFilter);
                filterRole.addEventListener('change', applyLiveFilter);
                filterForm.addEventListener('submit', (e) => {
                    e.preventDefault();
                    clearTimeout(debounceTimer);
                    applyLiveFilter();
                });
            }
        })();
    </script>
</body>
</html>

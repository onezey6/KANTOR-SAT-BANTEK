<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Ubah User {{ $targetUser->username }} — Super Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 relative overflow-x-hidden">
    <div class="sal-bg-armor"></div>
    <img src="{{ asset('assets/images/logo-satuan.png') }}" alt="" class="sal-watermark" aria-hidden="true">

    <main class="max-w-2xl mx-auto px-4 py-10 relative z-10 space-y-6">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <img src="{{ asset('assets/images/logo-satuan.png') }}" alt="Logo" class="w-10 h-10 object-contain">
                <div>
                    <h1 class="text-lg font-bold text-slate-50">Ubah Akun: {{ $targetUser->username }}</h1>
                    <p class="text-xs text-slate-400">Perbarui ruangan penugasan, peran, atau reset kata sandi.</p>
                </div>
            </div>
            <a href="{{ route('super-admin.users.index') }}" class="px-3.5 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs text-slate-200 hover:border-yellow-400">
                &larr; Kembali
            </a>
        </div>

        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-rose-950/60 border border-rose-400/40 text-rose-300 text-xs space-y-1">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('super-admin.users.update', $targetUser) }}" class="p-6 rounded-2xl sal-card sal-card-split space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Nama Lengkap *</label>
                    <input type="text" name="name" value="{{ old('name', $targetUser->name) }}" required class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Username *</label>
                    <input type="text" name="username" value="{{ old('username', $targetUser->username) }}" required class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Email (Opsional)</label>
                    <input type="email" name="email" value="{{ old('email', $targetUser->email) }}" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Kata Sandi Baru (Kosongkan jika tetap)</label>
                    <input type="password" name="password" placeholder="Isi hanya jika ingin reset password (bebas)" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Peran Utama *</label>
                    <select name="role" id="edit-role" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100">
                        <option value="admin_ruang" @selected(old('role', $targetUser->role) === 'admin_ruang')>Admin Ruangan</option>
                        <option value="staf" @selected(old('role', $targetUser->role) === 'staf')>Staf Ruangan</option>
                        <option value="modul" @selected(old('role', $targetUser->role) === 'modul')>Khusus Modul (SDM)</option>
                        <option value="super_admin" @selected(old('role', $targetUser->role) === 'super_admin')>Super Admin</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Penempatan Ruangan</label>
                    <select name="room_id" id="edit-room" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100">
                        <option value="">-- Pilih Ruangan --</option>
                        @foreach ($rooms as $r)
                            <option value="{{ $r->id }}" data-slug="{{ $r->slug }}" @selected((int) old('room_id', $targetUser->room_id) === $r->id)>{{ $r->code }} — {{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div id="edit-logistik-role-wrap" class="hidden">
                <label class="block text-xs font-medium text-yellow-300 mb-1">Role Khusus Logistik</label>
                <select name="logistik_role" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-yellow-400/30 text-sm text-slate-100">
                    <option value="">-- Sesuai Peran Utama --</option>
                    @foreach ($logistikRoles as $val => $label)
                        <option value="{{ $val }}" @selected(old('logistik_role', $targetUser->logistik_role?->value) === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Pangkat</label>
                    <input type="text" name="rank" value="{{ old('rank', $targetUser->rank_name) }}" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">NRP</label>
                    <input type="text" name="nrp" value="{{ old('nrp', $targetUser->nip) }}" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 font-mono text-sm text-slate-100">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Unit / Subbag</label>
                    <input type="text" name="unit" value="{{ old('unit', $targetUser->unit) }}" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100">
                </div>
            </div>

            <label class="inline-flex items-center gap-2 text-xs text-slate-300 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $targetUser->is_active)) class="rounded border-slate-700 bg-slate-900 text-yellow-400">
                <span>Akun Aktif</span>
            </label>

            <div class="pt-3 border-t border-yellow-400/15 flex justify-end gap-3">
                <a href="{{ route('super-admin.users.index') }}" class="px-4 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-slate-300">Batal</a>
                <button type="submit" class="px-5 py-2 rounded-xl sal-btn-gradient text-xs font-bold cursor-pointer">Simpan Perubahan</button>
            </div>
        </form>
    </main>

    <script>
        (function () {
            const roleSel = document.getElementById('edit-role');
            const roomSel = document.getElementById('edit-room');
            const logWrap = document.getElementById('edit-logistik-role-wrap');

            function syncFields() {
                const noRoom = roleSel.value === 'super_admin' || roleSel.value === 'modul';
                roomSel.disabled = noRoom;
                if (noRoom) roomSel.value = '';
                const opt = roomSel.options[roomSel.selectedIndex];
                const isLogistik = !noRoom && opt && opt.dataset.slug === 'logistik';
                logWrap.classList.toggle('hidden', !isLogistik);
            }
            roleSel.addEventListener('change', syncFields);
            roomSel.addEventListener('change', syncFields);
            syncFields();
        })();
    </script>
</body>
</html>

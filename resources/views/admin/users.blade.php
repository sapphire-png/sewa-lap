@extends('layouts.panel')

@section('title', 'Kelola Data User - Admin')

@section('content')
<div class="max-w-7xl mx-auto">
    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Kelola Data User</h1>
            <p class="text-xs text-slate-500 mt-1">Atur akun admin, petugas lapangan, dan penyewa yang terdaftar di sistem.</p>
        </div>
        <button
            type="button"
            onclick="openModal('modal-tambah-user')"
            class="px-4 py-2 rounded-lg bg-[#064E3B] hover:bg-[#053e2f] text-xs font-semibold text-white transition cursor-pointer"
        >
            + Tambah User
        </button>
    </div>

    <!-- Alert -->
    @if(session('success'))
        <div class="mb-5 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-medium text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-5 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-xs text-red-700 space-y-1">
            @foreach($errors->all() as $err)
                <div>{{ $err }}</div>
            @endforeach
        </div>
    @endif

    <!-- Filter Tab Peran & Pencarian -->
    <div class="bg-white border border-slate-200 rounded-2xl p-4 mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5">
            @php
                $tabs = [
                    'semua' => 'Semua (' . $counts['semua'] . ')',
                    'admin' => 'Admin (' . $counts['admin'] . ')',
                    'petugas' => 'Petugas (' . $counts['petugas'] . ')',
                    'penyewa' => 'Penyewa (' . $counts['penyewa'] . ')',
                ];
            @endphp

            @foreach($tabs as $key => $label)
                <a
                    href="{{ route('admin.users', ['role' => $key, 'q' => request('q')]) }}"
                    class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition {{ $activeRole === $key ? 'bg-[#064E3B] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form action="{{ route('admin.users') }}" method="GET" class="w-full sm:w-64">
            @if($activeRole !== 'semua')
                <input type="hidden" name="role" value="{{ $activeRole }}">
            @endif
            <input
                type="text"
                name="q"
                value="{{ request('q') }}"
                placeholder="Cari nama, username, atau no. hp..."
                class="w-full rounded-lg border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-xs text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-[#064E3B] focus:outline-none"
            >
        </form>
    </div>

    <!-- Tabel User -->
    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50/70 text-[11px] font-semibold text-slate-500">
                        <th class="py-3.5 px-5">User</th>
                        <th class="py-3.5 px-4">Username</th>
                        <th class="py-3.5 px-4">Peran</th>
                        <th class="py-3.5 px-4">No. Telepon</th>
                        <th class="py-3.5 px-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($users as $u)
                        @php
                            $initials = collect(explode(' ', trim($u->nama)))
                                ->filter()
                                ->take(2)
                                ->map(fn($p) => strtoupper(mb_substr($p, 0, 1)))
                                ->implode('');

                            [$avatarBg, $badgeBg] = match($u->role) {
                                'admin' => ['bg-[#064E3B] text-white', 'bg-emerald-50 text-[#064E3B] border border-emerald-200'],
                                'petugas' => ['bg-amber-100 text-amber-800', 'bg-amber-50 text-amber-800 border border-amber-200'],
                                default => ['bg-slate-100 text-slate-700', 'bg-slate-100 text-slate-700 border border-slate-200'],
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="py-3.5 px-5">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full font-bold text-[11px] flex items-center justify-center shrink-0 {{ $avatarBg }}">
                                        {{ $initials }}
                                    </div>
                                    <span class="font-semibold text-slate-900">{{ $u->nama }}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-slate-600">{{ $u->username }}</td>
                            <td class="py-3.5 px-4">
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold capitalize {{ $badgeBg }}">
                                    {{ $u->role }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-slate-600">{{ $u->no_hp }}</td>
                            <td class="py-3.5 px-5 text-right">
                                <button
                                    type="button"
                                    onclick='openEditUser(@json($u))'
                                    class="inline-flex items-center gap-1 font-semibold text-slate-700 hover:text-[#064E3B] cursor-pointer"
                                >
                                    <span>Ubah</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-xs text-slate-500">
                                Tidak ada data user yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-5 py-3 bg-slate-50/60 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
            <span>Menampilkan <strong class="text-slate-600">{{ $users->count() }}</strong> dari <strong class="text-slate-600">{{ $counts['semua'] }}</strong> akun terdaftar</span>
            <span>Halaman 1 dari 1</span>
        </div>
    </div>
</div>

<!-- Modal Tambah User -->
<div id="modal-tambah-user" class="fixed inset-0 bg-slate-900/40 hidden items-center justify-center p-4 z-50">
    <div class="bg-white rounded-2xl border border-slate-200 w-full max-w-md p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900">Tambah User Baru</h3>
            <button type="button" onclick="closeModal('modal-tambah-user')" class="text-xs text-slate-400 hover:text-slate-700 cursor-pointer">Tutup</button>
        </div>

        <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-3.5 text-xs">
            @csrf
            <input type="hidden" name="filter_role" value="{{ $activeRole }}">

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap</label>
                <input type="text" name="nama" placeholder="Contoh: Ratna Ningrum" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Username</label>
                <input type="text" name="username" placeholder="ratna_ningrum" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Peran</label>
                    <select name="role" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        <option value="penyewa">Penyewa</option>
                        <option value="petugas">Petugas</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">No. Telepon</label>
                    <input type="text" name="no_hp" placeholder="081234567890" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>

            <button type="submit" class="w-full mt-2 rounded-lg bg-[#064E3B] hover:bg-[#053e2f] text-white font-semibold py-2.5 cursor-pointer">
                Simpan User
            </button>
        </form>
    </div>
</div>

<!-- Modal Ubah User -->
<div id="modal-edit-user" class="fixed inset-0 bg-slate-900/40 hidden items-center justify-center p-4 z-50">
    <div class="bg-white rounded-2xl border border-slate-200 w-full max-w-md p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900">Ubah Data User</h3>
            <button type="button" onclick="closeModal('modal-edit-user')" class="text-xs text-slate-400 hover:text-slate-700 cursor-pointer">Tutup</button>
        </div>

        <form id="form-edit-user" action="" method="POST" class="space-y-3.5 text-xs">
            @csrf
            <input type="hidden" name="filter_role" value="{{ $activeRole }}">

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap</label>
                <input type="text" id="edit-nama" name="nama" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Username</label>
                <input type="text" id="edit-username" name="username" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Peran</label>
                    <select id="edit-role" name="role" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        <option value="penyewa">Penyewa</option>
                        <option value="petugas">Petugas</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">No. Telepon</label>
                    <input type="text" id="edit-no-hp" name="no_hp" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>

            <button type="submit" class="w-full mt-2 rounded-lg bg-[#064E3B] hover:bg-[#053e2f] text-white font-semibold py-2.5 cursor-pointer">
                Simpan Perubahan
            </button>
        </form>
    </div>
</div>

<script>
    function openModal(id) {
        const el = document.getElementById(id);
        el.classList.remove('hidden');
        el.classList.add('flex');
    }

    function closeModal(id) {
        const el = document.getElementById(id);
        el.classList.add('hidden');
        el.classList.remove('flex');
    }

    function openEditUser(user) {
        document.getElementById('form-edit-user').action = `/admin/users/${user.id}/update`;
        document.getElementById('edit-nama').value = user.nama;
        document.getElementById('edit-username').value = user.username;
        document.getElementById('edit-role').value = user.role;
        document.getElementById('edit-no-hp').value = user.no_hp;
        openModal('modal-edit-user');
    }
</script>
@endsection
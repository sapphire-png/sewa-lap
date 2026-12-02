<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'GOR')</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#F9FAF8] text-slate-800 font-sans antialiased flex min-h-screen">
    <!-- Sidebar Kiri -->
    <aside class="w-64 shrink-0 bg-white border-r border-slate-200 flex flex-col justify-between">
        <div>
            <!-- Brand -->
            <div class="px-5 py-4 border-b border-slate-100 flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-[#064E3B] text-white flex items-center justify-center font-bold text-xs">
                    GOR
                </div>
                <span class="font-bold text-slate-900 text-base">GOR</span>
            </div>

            <!-- Menu -->
            <nav class="p-3 space-y-1 text-sm">
                @if(auth()->user()->role === 'admin')
                    <a href="{{ route('admin.lapangan') }}"
                       class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('admin.lapangan') ? 'bg-[#064E3B] text-white font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                        <span>Lapangan &amp; Tarif</span>
                    </a>
                    <a href="{{ route('admin.users') }}"
                       class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('admin.users') ? 'bg-[#064E3B] text-white font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                        <span>Data User</span>
                    </a>
                    <a href="{{ route('admin.rekap') }}"
                       class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('admin.rekap') ? 'bg-[#064E3B] text-white font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                        <span>Rekap Pendapatan</span>
                    </a>
                    <a href="{{ route('admin.audit') }}"
                       class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('admin.audit') ? 'bg-[#064E3B] text-white font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                        <span>Audit Log</span>
                    </a>
                @elseif(auth()->user()->role === 'petugas')
                    <a href="{{ route('petugas.jadwal') }}"
                       class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('petugas.jadwal') ? 'bg-[#064E3B] text-white font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                        <span>Jadwal &amp; Slot</span>
                    </a>
                    <a href="{{ route('petugas.booking.index') }}"
                       class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('petugas.booking.index') ? 'bg-[#064E3B] text-white font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                        <span>Daftar Booking</span>
                    </a>
                    <a href="{{ route('petugas.booking.create') }}"
                       class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('petugas.booking.create') ? 'bg-[#064E3B] text-white font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                        <span>Buat Booking</span>
                    </a>
                @endif
            </nav>
        </div>

        <!-- Footer User & Logout -->
        <div class="p-4 border-t border-slate-200">
            @php
                $initials = collect(explode(' ', trim(auth()->user()->nama)))
                    ->filter()
                    ->take(2)
                    ->map(fn($part) => strtoupper(mb_substr($part, 0, 1)))
                    ->implode('');
            @endphp
            <div class="flex items-center gap-3 mb-3">
                <div class="w-8 h-8 rounded-full bg-emerald-100 text-[#064E3B] font-bold text-xs flex items-center justify-center shrink-0">
                    {{ $initials }}
                </div>
                <div class="min-w-0">
                    <div class="text-xs font-semibold text-slate-800 truncate">{{ auth()->user()->nama }}</div>
                    <div class="text-[11px] text-slate-400 capitalize">{{ auth()->user()->role }}</div>
                </div>
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full text-left px-2 py-1.5 rounded text-xs font-medium text-slate-600 hover:text-red-600 hover:bg-red-50 transition cursor-pointer">
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    <!-- Konten Utama -->
    <main class="flex-1 p-8 overflow-y-auto">
        @yield('content')
    </main>
</body>
</html>
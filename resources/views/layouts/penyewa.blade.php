<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GOR</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 font-sans antialiased">
    <!-- Top Navbar -->
    <nav class="bg-white border-b border-slate-200 px-6 py-3 flex items-center justify-between">
        <div class="flex items-center gap-6">
            <div class="flex items-center gap-2 font-bold text-emerald-900">
                <span class="bg-emerald-900 text-white px-2 py-1 rounded text-xs">GOR</span>
                <span>Arena Nusantara</span>
            </div>
            <div class="flex items-center gap-2 text-sm">
                <a href="{{ route('penyewa.jadwal') }}" class="px-3 py-1.5 rounded-md {{ request()->routeIs('penyewa.jadwal') ? 'bg-emerald-900 text-white font-medium' : 'text-slate-600 hover:bg-slate-100' }}">Jadwal & Slot</a>
                <a href="{{ route('penyewa.booking.create') }}" class="px-3 py-1.5 rounded-md {{ request()->routeIs('penyewa.booking.create') ? 'bg-emerald-900 text-white font-medium' : 'text-slate-600 hover:bg-slate-100' }}">Buat Booking</a>
                <a href="{{ route('penyewa.riwayat') }}" class="px-3 py-1.5 rounded-md {{ request()->routeIs('penyewa.riwayat') ? 'bg-emerald-900 text-white font-medium' : 'text-slate-600 hover:bg-slate-100' }}">Riwayat Saya</a>
            </div>
        </div>
        <div class="flex items-center gap-4 text-sm">
            <span class="text-slate-600 font-medium">{{ auth()->user()->nama }}</span>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button class="text-slate-500 hover:text-red-600">Keluar</button>
            </form>
        </div>
    </nav>

    <main class="max-w-6xl mx-auto p-6">
        @yield('content')
    </main>
</body>
</html>
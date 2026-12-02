@extends('layouts.panel')

@section('title', 'Jadwal & Slot Lapangan - Petugas')

@section('content')
<div class="max-w-7xl mx-auto">
    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Jadwal &amp; Slot Lapangan</h1>
            <p class="text-xs text-slate-500 mt-1">
                Pantau ketersediaan slot per jam dari jam buka ({{ substr($selectedLapangan->jam_buka ?? '07:00', 0, 5) }}) hingga jam tutup ({{ substr($selectedLapangan->jam_tutup ?? '23:00', 0, 5) }}).
            </p>
        </div>
        <a
            href="{{ route('petugas.booking.create', ['lapangan_id' => optional($selectedLapangan)->id, 'tanggal' => $tanggal]) }}"
            class="px-4 py-2.5 rounded-lg bg-[#064E3B] hover:bg-[#053e2f] text-xs font-semibold text-white transition"
        >
            + Booking Slot Kosong
        </a>
    </div>

    <!-- Filter Lapangan & Tanggal -->
    <form id="filter-jadwal" action="{{ route('petugas.jadwal') }}" method="GET" class="bg-white border border-slate-200 rounded-2xl p-4 mb-5 flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-wrap items-end gap-4">
            <div class="w-72">
                <label for="lapangan_id" class="block text-[11px] font-semibold text-slate-500 mb-1">Lapangan</label>
                <select
                    id="lapangan_id"
                    name="lapangan_id"
                    onchange="document.getElementById('filter-jadwal').submit()"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-800 focus:border-[#064E3B] focus:outline-none"
                >
                    @foreach($lapangans as $lap)
                        <option value="{{ $lap->id }}" {{ $selectedLapangan && $selectedLapangan->id === $lap->id ? 'selected' : '' }}>
                            {{ $lap->nama }} — {{ ucfirst(optional($lap->jenis)->nama ?? '-') }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="tanggal" class="block text-[11px] font-semibold text-slate-500 mb-1">Tanggal</label>
                <input
                    type="date"
                    id="tanggal"
                    name="tanggal"
                    value="{{ $tanggal }}"
                    onchange="document.getElementById('filter-jadwal').submit()"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-800 focus:border-[#064E3B] focus:outline-none"
                >
            </div>
        </div>

        <div class="flex items-center gap-4 text-xs font-medium text-slate-600 pb-1.5">
            <span class="inline-flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                Kosong ({{ $kosongCount }})
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                Terisi ({{ $terisiCount }})
            </span>
        </div>
    </form>

    @if($selectedLapangan)
        <!-- Ringkasan Lapangan Terpilih -->
        <div class="bg-white border border-slate-200 rounded-2xl p-4 mb-5 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-16 h-12 rounded-lg bg-slate-100 border border-slate-200 overflow-hidden shrink-0 flex items-center justify-center">
                    @if($selectedLapangan->gambar && \Illuminate\Support\Facades\Storage::disk('public')->exists($selectedLapangan->gambar))
                        <img src="{{ asset('storage/' . $selectedLapangan->gambar) }}" alt="{{ $selectedLapangan->nama }}" class="w-full h-full object-cover">
                    @else
                        <span class="text-[10px] text-slate-400">Foto</span>
                    @endif
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-sm text-slate-900">{{ $selectedLapangan->nama }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold capitalize {{ $selectedLapangan->status === 'aktif' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                            {{ $selectedLapangan->status }}
                        </span>
                    </div>
                    <div class="text-xs text-slate-500 mt-0.5">
                        Jam operasional: {{ substr($selectedLapangan->jam_buka, 0, 5) }} - {{ substr($selectedLapangan->jam_tutup, 0, 5) }} WIB &bull; 1 slot per jam &bull; Klik slot kosong untuk memilih jam booking.
                    </div>
                </div>
            </div>

            <div class="text-right">
                <div class="text-[11px] text-slate-400">Tarif per jam</div>
                <div class="font-bold text-sm text-slate-900">
                    Rp {{ number_format($minTarif, 0, ',', '.') }}
                    @if($maxTarif > $minTarif)
                        - {{ number_format($maxTarif, 0, ',', '.') }}
                    @endif
                </div>
            </div>
        </div>

        <!-- Grid Slot Jam -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
            @foreach($slots as $slot)
                @if($slot['terisi'])
                    <div class="bg-slate-50/90 border border-slate-200 rounded-xl p-4 flex flex-col justify-between min-h-[112px]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono font-bold text-xs text-slate-700">{{ $slot['label_jam'] }}</span>
                            <span class="px-2 py-0.5 rounded bg-slate-200 text-slate-700 text-[10px] font-semibold">Terisi</span>
                        </div>
                        <div class="mt-3">
                            <div class="text-xs font-semibold text-slate-800 truncate">
                                {{ optional($slot['booking']->penyewa)->nama ?? 'Penyewa' }}
                            </div>
                            <div class="font-mono text-[11px] text-slate-400 mt-0.5">
                                {{ $slot['booking']->kode_booking }}
                            </div>
                        </div>
                    </div>
                @elseif($slot['tidak_tersedia'])
                    <div class="bg-slate-100 border border-slate-200/80 rounded-xl p-4 flex flex-col justify-between min-h-[112px] opacity-75">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono font-bold text-xs text-slate-500">{{ $slot['label_jam'] }}</span>
                            <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-semibold capitalize">{{ $selectedLapangan->status }}</span>
                        </div>
                        <div class="mt-3 text-[11px] text-slate-500">
                            Lapangan tidak aktif
                        </div>
                    </div>
                @else
                    <a
                        href="{{ route('petugas.booking.create', ['lapangan_id' => $selectedLapangan->id, 'tanggal' => $tanggal, 'jam_mulai' => $slot['jam_mulai']]) }}"
                        class="bg-white border border-slate-200 hover:border-[#064E3B] rounded-xl p-4 flex flex-col justify-between min-h-[112px] transition group"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono font-bold text-xs text-slate-900">{{ $slot['label_jam'] }}</span>
                            <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-semibold">Kosong</span>
                        </div>
                        <div class="mt-4 flex items-center justify-between text-xs">
                            <span class="text-slate-400">{{ $slot['label_tarif'] }}</span>
                            <span class="font-bold text-[#064E3B] group-hover:underline">
                                Rp {{ number_format($slot['harga'], 0, ',', '.') }}
                            </span>
                        </div>
                    </a>
                @endif
            @endforeach
        </div>
    @else
        <div class="bg-white border border-slate-200 rounded-2xl p-8 text-center text-xs text-slate-500">
            Belum ada data lapangan. Tambahkan lapangan terlebih dahulu melalui akun Admin.
        </div>
    @endif
</div>
@endsection
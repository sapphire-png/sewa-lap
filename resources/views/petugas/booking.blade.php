@extends('layouts.panel')

@section('title', 'Daftar Booking & Pembayaran - Petugas')

@section('content')
@php
    use Carbon\Carbon;
@endphp

<div class="max-w-7xl mx-auto">
    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Daftar Booking &amp; Pembayaran</h1>
            <p class="text-xs text-slate-500 mt-1">Konfirmasi pembayaran, batalkan booking, tandai sesi selesai, atau cetak bukti booking.</p>
        </div>
        <a
            href="{{ route('petugas.booking.create') }}"
            class="px-4 py-2.5 rounded-lg bg-[#064E3B] hover:bg-[#053e2f] text-xs font-semibold text-white transition"
        >
            + Buat Booking Baru
        </a>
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

    <!-- Filter Tab Status & Pencarian -->
    <div class="bg-white border border-slate-200 rounded-2xl p-4 mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5">
            @php
                $tabs = [
                    'semua' => 'Semua (' . $counts['semua'] . ')',
                    'menunggu' => 'Menunggu Bayar (' . $counts['menunggu'] . ')',
                    'lunas' => 'Lunas (' . $counts['lunas'] . ')',
                    'selesai' => 'Selesai (' . $counts['selesai'] . ')',
                    'batal' => 'Batal (' . $counts['batal'] . ')',
                ];
            @endphp

            @foreach($tabs as $key => $label)
                <a
                    href="{{ route('petugas.booking.index', ['status' => $key, 'q' => request('q')]) }}"
                    class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition {{ $tab === $key ? 'bg-[#064E3B] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form action="{{ route('petugas.booking.index') }}" method="GET" class="w-full sm:w-64">
            @if($tab !== 'semua')
                <input type="hidden" name="status" value="{{ $tab }}">
            @endif
            <input
                type="text"
                name="q"
                value="{{ request('q') }}"
                placeholder="Cari kode booking atau penyewa..."
                class="w-full rounded-lg border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-xs text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-[#064E3B] focus:outline-none"
            >
        </form>
    </div>

    <!-- Tabel Booking -->
    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50/70 text-[11px] font-semibold text-slate-500">
                        <th class="py-3.5 px-5">Kode Booking</th>
                        <th class="py-3.5 px-4">Lapangan &amp; Jadwal</th>
                        <th class="py-3.5 px-4">Penyewa</th>
                        <th class="py-3.5 px-4">Total</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($bookings as $b)
                        @php
                            $badge = match($b->status) {
                                'pending' => ['Pending', 'bg-amber-50 text-amber-800 border border-amber-200'],
                                'dibayar' => ['Lunas', 'bg-emerald-50 text-emerald-800 border border-emerald-200'],
                                'selesai' => ['Selesai', 'bg-slate-100 text-slate-700 border border-slate-200'],
                                'dibatalkan' => ['Dibatalkan', 'bg-red-50 text-red-700 border border-red-200'],
                                default => [ucfirst((string) $b->status), 'bg-slate-100 text-slate-600'],
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition align-middle">
                            <td class="py-3.5 px-5 font-mono font-bold text-slate-800 whitespace-nowrap">
                                {{ $b->kode_booking }}
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-slate-900">
                                    {{ optional($b->lapangan)->nama ?? '-' }}
                                    <span class="font-normal text-slate-400">({{ $b->durasi_jam }} jam)</span>
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    {{ Carbon::parse($b->tanggal)->translatedFormat('d M Y') }} &bull;
                                    {{ substr($b->jam_mulai, 0, 5) }} - {{ substr($b->jam_selesai, 0, 5) }}
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-slate-800">{{ optional($b->penyewa)->nama ?? '-' }}</div>
                                <div class="font-mono text-[11px] text-slate-400">{{ optional($b->penyewa)->no_hp ?? '-' }}</div>
                            </td>
                            <td class="py-3.5 px-4 font-bold text-slate-900 whitespace-nowrap">
                                Rp {{ number_format($b->total_biaya, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $badge[1] }}">
                                    {{ $badge[0] }}
                                </span>
                            </td>
                            <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    @if($b->status === 'pending')
                                        <form action="{{ route('petugas.booking.konfirmasi', $b->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button
                                                type="submit"
                                                class="px-3 py-1.5 rounded-lg bg-[#064E3B] hover:bg-[#053e2f] text-white font-semibold text-[11px] transition cursor-pointer"
                                            >
                                                Konfirmasi Bayar
                                            </button>
                                        </form>
                                        <form action="{{ route('petugas.booking.batal', $b->id) }}" method="POST" class="inline" onsubmit="return confirm('Batalkan booking {{ $b->kode_booking }}?')">
                                            @csrf
                                            <button
                                                type="submit"
                                                title="Batalkan Booking"
                                                class="px-2.5 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 font-bold text-[11px] transition cursor-pointer"
                                            >
                                                &times;
                                            </button>
                                        </form>
                                    @elseif($b->status === 'dibayar')
                                        <form action="{{ route('petugas.booking.selesai', $b->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button
                                                type="submit"
                                                class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 font-semibold text-[11px] transition cursor-pointer"
                                            >
                                                Tandai Selesai
                                            </button>
                                        </form>
                                        <a
                                            href="{{ route('petugas.booking.bukti', $b->id) }}"
                                            class="px-2.5 py-1.5 rounded-lg border border-slate-200 hover:border-[#064E3B] text-slate-700 hover:text-[#064E3B] font-semibold text-[11px] transition"
                                        >
                                            Bukti
                                        </a>
                                    @elseif($b->status === 'selesai')
                                        <a
                                            href="{{ route('petugas.booking.bukti', $b->id) }}"
                                            class="px-3 py-1.5 rounded-lg border border-slate-200 hover:border-[#064E3B] text-slate-700 hover:text-[#064E3B] font-semibold text-[11px] transition"
                                        >
                                            Lihat Bukti
                                        </a>
                                    @else
                                        <span class="text-[11px] text-slate-400">-</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-xs text-slate-500">
                                Belum ada data booking yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-5 py-3 bg-slate-50/60 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
            <span>Menampilkan maksimal <strong class="text-slate-600">50</strong> data terbaru ({{ $bookings->count() }} tampil)</span>
            <span>Status: pending &rarr; dibayar &rarr; selesai</span>
        </div>
    </div>
</div>
@endsection
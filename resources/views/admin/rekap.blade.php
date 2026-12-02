@extends('layouts.panel')

@section('title', 'Rekap Pendapatan - Admin')

@section('content')
@php
    use Carbon\Carbon;
@endphp
<style>
    @media print {
        aside, .no-print {
            display: none !important;
        }
        main {
            padding: 0 !important;
            background: #ffffff !important;
        }
    }
</style>

<div class="max-w-7xl mx-auto">
    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Rekap Pendapatan &amp; Ekspor</h1>
            <p class="text-xs text-slate-500 mt-1">Ringkasan pemasukan sewa lapangan terkonfirmasi dan ekspor laporan keuangan.</p>
        </div>
        <div class="flex items-center gap-2.5 no-print">
            <a
                href="{{ route('admin.rekap.export.pdf', ['periode' => $periode, 'dari' => request('dari'), 'sampai' => request('sampai')]) }}"
                class="px-4 py-2 rounded-lg bg-[#064E3B] hover:bg-[#053e2f] text-xs font-semibold text-white transition"
            >
                Ekspor PDF
            </a>
        </div>
    </div>

    <!-- Filter Periode & Rentang Tanggal -->
    <div class="bg-white border border-slate-200 rounded-2xl p-4 mb-6 flex flex-wrap items-center justify-between gap-4 no-print">
        <div class="flex flex-wrap items-center gap-1.5">
            @php
                $periods = [
                    'bulan_ini' => 'Bulan Ini',
                    '7_hari' => '7 Hari Terakhir',
                    'triwulan' => 'Triwulan',
                ];
            @endphp
            @foreach($periods as $key => $label)
                <a
                    href="{{ route('admin.rekap', ['periode' => $key]) }}"
                    class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition {{ $periode === $key ? 'bg-[#064E3B] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form action="{{ route('admin.rekap') }}" method="GET" class="flex flex-wrap items-center gap-2 text-xs">
            <input type="hidden" name="periode" value="custom">
            <input
                type="date"
                name="dari"
                value="{{ $start->toDateString() }}"
                class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs text-slate-700"
            >
            <span class="text-slate-400">-</span>
            <input
                type="date"
                name="sampai"
                value="{{ $end->toDateString() }}"
                class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs text-slate-700"
            >
            <button
                type="submit"
                class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white font-semibold text-xs transition cursor-pointer"
            >
                Terapkan
            </button>
        </form>
    </div>

    <!-- Kartu Ringkasan -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-6">
        <div class="bg-white border border-slate-200 rounded-2xl p-6">
            <div class="flex items-center justify-between text-xs font-medium text-slate-500 mb-2">
                <span>Total Pendapatan</span>
                <span class="text-[11px] text-slate-400">{{ $start->translatedFormat('d M Y') }} - {{ $end->translatedFormat('d M Y') }}</span>
            </div>
            <div class="text-3xl font-bold text-slate-900 tracking-tight">
                Rp {{ number_format($totalPendapatan, 0, ',', '.') }}
            </div>
            <div class="mt-2 text-xs">
                @if(!is_null($persenPerubahan))
                    <span class="font-semibold {{ $persenPerubahan >= 0 ? 'text-emerald-700' : 'text-red-600' }}">
                        {{ $persenPerubahan >= 0 ? '+' : '' }}{{ $persenPerubahan }}%
                    </span>
                    <span class="text-slate-500"> dibanding periode sebelumnya</span>
                @else
                    <span class="text-slate-400">Belum ada data pembanding periode sebelumnya</span>
                @endif
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-6">
            <div class="flex items-center justify-between text-xs font-medium text-slate-500 mb-2">
                <span>Transaksi Selesai / Lunas</span>
                <span class="text-[11px] text-slate-400">Status dibayar &amp; selesai</span>
            </div>
            <div class="text-3xl font-bold text-slate-900 tracking-tight">
                {{ number_format($totalTransaksi, 0, ',', '.') }} booking
            </div>
            <div class="mt-2 text-xs text-slate-500">
                Rata-rata <span class="font-semibold text-slate-700">Rp {{ number_format($rataRataTransaksi, 0, ',', '.') }}</span> / transaksi
            </div>
        </div>
    </div>

    <!-- Pendapatan per Jenis & Rincian Transaksi Lunas -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Pendapatan per Jenis -->
        <!-- Kolom Kiri: Pendapatan per Jenis & Pendapatan per Lapangan -->
        <div class="lg:col-span-4 space-y-5">
            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <h2 class="text-sm font-bold text-slate-900 mb-4">Pendapatan per Jenis</h2>

                @if($pendapatanPerJenis->isEmpty())
                    <div class="py-6 text-center text-xs text-slate-400">
                        Belum ada pendapatan pada periode ini.
                    </div>
                @else
                    <div class="space-y-3.5 text-xs">
                        @foreach($pendapatanPerJenis as $item)
                            <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100 last:border-b-0 last:pb-0">
                                <div>
                                    <div class="font-semibold text-slate-800 capitalize">{{ $item['nama'] }}</div>
                                    <div class="text-[11px] text-slate-400">({{ $item['jumlah_lapangan'] }} lapangan)</div>
                                </div>
                                <div class="font-bold text-slate-900 text-right">
                                    Rp {{ number_format($item['total'], 0, ',', '.') }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <h2 class="text-sm font-bold text-slate-900 mb-4">Pendapatan per Lapangan</h2>

                @if($pendapatanPerLapangan->isEmpty())
                    <div class="py-6 text-center text-xs text-slate-400">
                        Belum ada data lapangan.
                    </div>
                @else
                    <div class="space-y-3.5 text-xs">
                        @foreach($pendapatanPerLapangan as $lapItem)
                            <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100 last:border-b-0 last:pb-0">
                                <div>
                                    <div class="font-semibold text-slate-800">{{ $lapItem['nama'] }}</div>
                                    <div class="text-[11px] text-slate-400 capitalize">
                                        {{ $lapItem['jenis'] }} &bull; {{ $lapItem['jumlah_transaksi'] }} transaksi ({{ $lapItem['total_jam'] }} jam)
                                    </div>
                                </div>
                                <div class="font-bold text-slate-900 text-right">
                                    Rp {{ number_format($lapItem['total'], 0, ',', '.') }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <!-- Rincian Transaksi Lunas -->
        <div class="lg:col-span-8 bg-white border border-slate-200 rounded-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Rincian Transaksi Lunas</h2>
                <span class="text-[11px] text-slate-400">{{ $bookings->count() }} transaksi</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50/70 text-[11px] font-semibold text-slate-500">
                            <th class="py-3 px-4">Transaksi</th>
                            <th class="py-3 px-4">Lapangan</th>
                            <th class="py-3 px-4">Penyewa</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($bookings as $b)
                            <tr class="hover:bg-slate-50/60">
                                <td class="py-3 px-4">
                                    <div class="font-mono font-semibold text-slate-800">{{ $b->kode_booking }}</div>
                                    <div class="text-[11px] text-slate-400">
                                        {{ Carbon::parse($b->tanggal)->translatedFormat('d M') }}, {{ substr($b->jam_mulai, 0, 5) }}
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-semibold text-slate-800">{{ optional($b->lapangan)->nama ?? '-' }}</div>
                                    <div class="text-[11px] text-slate-400">({{ $b->durasi_jam }} jam)</div>
                                </td>
                                <td class="py-3 px-4 text-slate-700">
                                    {{ optional($b->penyewa)->nama ?? '-' }}
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold capitalize {{ $b->status === 'selesai' ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-50 text-blue-700' }}">
                                        {{ $b->status }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right font-bold text-slate-900">
                                    Rp {{ number_format($b->total_biaya, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-xs text-slate-500">
                                    Belum ada transaksi lunas pada rentang tanggal ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
@extends('layouts.panel')

@section('title', 'Bukti Booking ' . $booking->kode_booking)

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

<div class="max-w-2xl mx-auto">
    <!-- Bar Aksi Atas -->
    <div class="flex items-center justify-between gap-3 mb-6 no-print">
        <a
            href="{{ $backUrl ?? url()->previous() }}"
            class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition"
        >
            &larr; Kembali
        </a>
        <button
            type="button"
            onclick="window.print()"
            class="px-4 py-2 rounded-lg bg-[#064E3B] hover:bg-[#053e2f] text-xs font-semibold text-white transition cursor-pointer"
        >
            Cetak Bukti Booking
        </button>
    </div>

    <!-- Kartu Bukti Booking -->
    <div class="bg-white border border-slate-200 rounded-2xl p-6 sm:p-8">
        <div class="flex items-start justify-between gap-4 pb-6 border-b border-slate-200">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#064E3B]">GOR Arena Nusantara</div>
                <h1 class="text-xl font-bold text-slate-900 mt-1">Bukti Reservasi Lapangan</h1>
                <p class="text-xs text-slate-500 mt-0.5">Simpan atau cetak bukti ini sebagai tanda reservasi resmi.</p>
            </div>
            <div class="text-right">
                <div class="text-[11px] text-slate-400">Kode Booking</div>
                <div class="font-mono text-base font-bold text-slate-900">{{ $booking->kode_booking }}</div>
            </div>
        </div>

        <div class="py-6 border-b border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
            <div>
                <div class="text-slate-400 mb-0.5">Nama Penyewa</div>
                <div class="font-semibold text-slate-900">{{ optional($booking->penyewa)->nama ?? '-' }}</div>
                <div class="font-mono text-[11px] text-slate-500">{{ optional($booking->penyewa)->no_hp ?? '-' }}</div>
            </div>

            <div>
                <div class="text-slate-400 mb-0.5">Status Reservasi</div>
                <div class="font-bold capitalize text-slate-900">
                    {{ str_replace('_', ' ', $booking->status) }}
                </div>
            </div>

            <div>
                <div class="text-slate-400 mb-0.5">Lapangan</div>
                <div class="font-semibold text-slate-900">{{ optional($booking->lapangan)->nama ?? '-' }}</div>
                <div class="text-[11px] text-slate-500 capitalize">{{ optional(optional($booking->lapangan)->jenis)->nama ?? '-' }}</div>
            </div>

            <div>
                <div class="text-slate-400 mb-0.5">Tanggal &amp; Jam Main</div>
                <div class="font-semibold text-slate-900">
                    {{ Carbon::parse($booking->tanggal)->translatedFormat('l, d F Y') }}
                </div>
                <div class="font-mono text-[11px] text-slate-600">
                    {{ substr($booking->jam_mulai, 0, 5) }} - {{ substr($booking->jam_selesai, 0, 5) }} ({{ $booking->durasi_jam }} jam)
                </div>
            </div>
        </div>

        <div class="pt-6 flex items-center justify-between">
            <div>
                <div class="text-xs text-slate-500">Total Biaya Sewa</div>
                <div class="text-[11px] text-slate-400">Durasi {{ $booking->durasi_jam }} jam sesuai tarif berlaku</div>
            </div>
            <div class="text-2xl font-bold text-[#064E3B]">
                Rp {{ number_format($booking->total_biaya, 0, ',', '.') }}
            </div>
        </div>
    </div>
</div>
@endsection
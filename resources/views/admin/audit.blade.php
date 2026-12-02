@extends('layouts.panel')

@section('title', 'Audit Log - Admin')

@section('content')
@php
    use Carbon\Carbon;
@endphp

<div class="max-w-7xl mx-auto">
    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Audit Log</h1>
            <p class="text-xs text-slate-500 mt-1">Rekam jejak kronologis setiap perubahan data lapangan, tarif, user, dan konfirmasi booking.</p>
        </div>
        <a
            href="{{ route('admin.audit.export.pdf', ['kategori' => $kategori, 'q' => request('q')]) }}"
            class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition"
        >
            Unduh Log PDF
        </a>
    </div>

    <!-- Filter Tab & Pencarian -->
    <div class="bg-white border border-slate-200 rounded-2xl p-4 mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5">
            @php
                $tabs = [
                    'semua' => 'Semua (' . $totalSemua . ')',
                    'lapangan' => 'Lapangan & Tarif',
                    'booking' => 'Booking',
                    'user' => 'User',
                    'autentikasi' => 'Autentikasi',
                ];
            @endphp

            @foreach($tabs as $key => $label)
                <a
                    href="{{ route('admin.audit', ['kategori' => $key, 'q' => request('q')]) }}"
                    class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition {{ $kategori === $key ? 'bg-[#064E3B] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form action="{{ route('admin.audit') }}" method="GET" class="w-full sm:w-64">
            @if($kategori !== 'semua')
                <input type="hidden" name="kategori" value="{{ $kategori }}">
            @endif
            <input
                type="text"
                name="q"
                value="{{ request('q') }}"
                placeholder="Cari aktor, entitas, atau detail..."
                class="w-full rounded-lg border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-xs text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-[#064E3B] focus:outline-none"
            >
        </form>
    </div>

    <!-- Tabel Audit Log -->
    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50/70 text-[11px] font-semibold text-slate-500">
                        <th class="py-3.5 px-5">Waktu</th>
                        <th class="py-3.5 px-4">Aktor</th>
                        <th class="py-3.5 px-4">Modul</th>
                        <th class="py-3.5 px-5">Aktivitas &amp; Perubahan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($logs as $log)
                        @php
                            $ketLower = strtolower((string) $log->keterangan);
                            if (!is_null($log->booking_id) || str_contains($ketLower, 'booking')) {
                                $modulLabel = 'Booking';
                                $modulStyle = 'bg-emerald-50 text-emerald-700 border border-emerald-200';
                            } elseif (str_contains($ketLower, 'user')) {
                                $modulLabel = 'User';
                                $modulStyle = 'bg-amber-50 text-amber-800 border border-amber-200';
                            } elseif (str_contains($ketLower, 'login') || str_contains($ketLower, 'logout')) {
                                $modulLabel = 'Autentikasi';
                                $modulStyle = 'bg-slate-100 text-slate-700 border border-slate-200';
                            } else {
                                $modulLabel = 'Lapangan & Tarif';
                                $modulStyle = 'bg-slate-100 text-slate-700 border border-slate-200';
                            }

                            $waktuFormatted = $log->waktu
                                ? Carbon::parse($log->waktu)->translatedFormat('d M Y, H:i:s')
                                : '-';
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition align-top">
                            <td class="py-3.5 px-5 font-mono text-[11px] text-slate-500 whitespace-nowrap">
                                {{ $waktuFormatted }}
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="font-semibold text-slate-900">{{ optional($log->user)->nama ?? 'Sistem' }}</div>
                                <div class="text-[11px] text-slate-400 capitalize">{{ optional($log->user)->role ?? '-' }}</div>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $modulStyle }}">
                                    {{ $modulLabel }}
                                </span>
                            </td>
                            <td class="py-3.5 px-5 text-slate-700 leading-relaxed">
                                {{ $log->keterangan }}
                                @if($log->booking)
                                    <span class="ml-1 font-mono text-[11px] text-slate-400">({{ $log->booking->kode_booking }})</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8 text-center text-xs text-slate-500">
                                Belum ada catatan audit log yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Footer & Navigasi Slide / Halaman (30 data per halaman) -->
        <div class="px-5 py-3 bg-slate-50/60 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3 text-[11px] text-slate-500">
            <div>
                Menampilkan
                <strong class="text-slate-700">{{ $logs->firstItem() ?? 0 }}</strong>–<strong class="text-slate-700">{{ $logs->lastItem() ?? 0 }}</strong>
                dari <strong class="text-slate-700">{{ $logs->total() }}</strong> catatan
                (Halaman <strong class="text-slate-700">{{ $logs->currentPage() }}</strong> / <strong class="text-slate-700">{{ $logs->lastPage() }}</strong>)
            </div>

            @if($logs->hasPages())
                <div class="flex items-center gap-1.5">
                    @if($logs->onFirstPage())
                        <span class="px-3 py-1 rounded-lg border border-slate-200 bg-slate-100 text-slate-400 font-semibold cursor-not-allowed">
                            &larr; Sebelumnya
                        </span>
                    @else
                        <a
                            href="{{ $logs->previousPageUrl() }}"
                            class="px-3 py-1 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold transition"
                        >
                            &larr; Sebelumnya
                        </a>
                    @endif

                    @if($logs->hasMorePages())
                        <a
                            href="{{ $logs->nextPageUrl() }}"
                            class="px-3 py-1 rounded-lg bg-[#064E3B] hover:bg-[#053e2f] text-white font-semibold transition"
                        >
                            Berikutnya &rarr;
                        </a>
                    @else
                        <span class="px-3 py-1 rounded-lg border border-slate-200 bg-slate-100 text-slate-400 font-semibold cursor-not-allowed">
                            Berikutnya &rarr;
                        </span>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

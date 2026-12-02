@extends('layouts.penyewa')

@section('title', 'Buat Booking Lapangan - Penyewa')

@section('content')
<div class="max-w-7xl mx-auto">
    <!-- Header -->
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Buat Booking Lapangan</h1>
        <p class="text-xs text-slate-500 mt-1">Lengkapi pilihan slot jam kosong dan metode pembayaran untuk mengamankan jadwal bermain Anda.</p>
    </div>

    @if($errors->any())
        <div class="mb-5 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-xs text-red-700 space-y-1">
            @foreach($errors->all() as $err)
                <div>{{ $err }}</div>
            @endforeach
        </div>
    @endif

    <!-- Form Reload Lapangan & Tanggal -->
    <form id="reload-slot-penyewa" action="{{ route('penyewa.booking.create') }}" method="GET" class="hidden">
        <input type="hidden" id="reload-lapangan-id" name="lapangan_id" value="{{ optional($selectedLapangan)->id }}">
        <input type="hidden" id="reload-tanggal" name="tanggal" value="{{ $tanggal }}">
    </form>

    <!-- Form Simpan Booking -->
    <form action="{{ route('penyewa.booking.store') }}" method="POST" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf

        <!-- Kolom Kiri -->
        <div class="lg:col-span-8 space-y-5">
            <!-- 1. Lapangan, Tanggal & Slot Jam -->
            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <h2 class="text-sm font-bold text-slate-900 mb-4">1. Lapangan, Tanggal &amp; Slot Jam</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4 text-xs">
                    <div>
                        <label for="lapangan_id" class="block font-semibold text-slate-700 mb-1">Lapangan</label>
                        <select
                            id="lapangan_id"
                            name="lapangan_id"
                            onchange="reloadSlotsPenyewa()"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-800 focus:border-[#064E3B] focus:outline-none"
                        >
                            @foreach($lapangans as $lap)
                                @php
                                    $minH = (int) ($lap->tarifs->min('harga_per_jam') ?? 0);
                                    $maxH = (int) ($lap->tarifs->max('harga_per_jam') ?? 0);
                                @endphp
                                <option value="{{ $lap->id }}" {{ $selectedLapangan && $selectedLapangan->id === $lap->id ? 'selected' : '' }}>
                                    {{ $lap->nama }} (Rp {{ number_format($minH, 0, ',', '.') }}{{ $maxH > $minH ? ' - ' . number_format($maxH, 0, ',', '.') : '' }}/jam)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="tanggal" class="block font-semibold text-slate-700 mb-1">Tanggal Main</label>
                        <input
                            type="date"
                            id="tanggal"
                            name="tanggal"
                            value="{{ $tanggal }}"
                            onchange="reloadSlotsPenyewa()"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-800 focus:border-[#064E3B] focus:outline-none"
                        >
                    </div>
                </div>

                <div class="text-xs">
                    <div class="flex items-center justify-between mb-2">
                        <span class="font-semibold text-slate-700">Pilih Slot Kosong</span>
                        <span class="text-[11px] text-slate-400">Klik 1 atau beberapa jam berurutan</span>
                    </div>

                    @if(empty($slotData))
                        <div class="p-4 rounded-xl bg-slate-50 text-slate-500 text-center">
                            Tidak ada lapangan aktif yang tersedia.
                        </div>
                    @else
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                            @foreach($slotData as $s)
                                @if($s['terisi'])
                                    <div class="rounded-lg border border-slate-200 bg-slate-100 px-3 py-2.5 text-center text-slate-400 line-through cursor-not-allowed">
                                        {{ $s['label'] }}
                                    </div>
                                @else
                                    @php
                                        $isChecked = is_array(old('slots'))
                                            ? in_array($s['jam'], old('slots'))
                                            : ($preselectedJam === $s['jam_mulai']);
                                    @endphp
                                    <label class="slot-item rounded-lg border px-3 py-2.5 text-center font-mono text-xs font-semibold cursor-pointer transition {{ $isChecked ? 'border-[#064E3B] bg-emerald-50/70 text-[#064E3B]' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-400' }}">
                                        <input
                                            type="checkbox"
                                            name="slots[]"
                                            value="{{ $s['jam'] }}"
                                            data-harga="{{ $s['harga'] }}"
                                            data-label="{{ $s['label'] }}"
                                            onchange="updateRingkasanPenyewa()"
                                            {{ $isChecked ? 'checked' : '' }}
                                            class="hidden slot-checkbox"
                                        >
                                        <span>{{ $s['label'] }}</span>
                                    </label>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <!-- 2. Metode Pembayaran -->
            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <h2 class="text-sm font-bold text-slate-900 mb-3">2. Metode Pembayaran</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <label class="flex items-start gap-2.5 rounded-xl border border-[#064E3B] bg-emerald-50/40 p-3.5 cursor-pointer">
                        <input type="radio" name="metode_pembayaran" value="qris" checked class="mt-0.5 accent-[#064E3B]">
                        <div>
                            <div class="font-semibold text-slate-900">QRIS Instan</div>
                            <div class="text-[11px] text-slate-500 mt-0.5">Konfirmasi pembayaran oleh petugas setelah bayar</div>
                        </div>
                    </label>

                    <label class="flex items-start gap-2.5 rounded-xl border border-slate-200 bg-white p-3.5 cursor-pointer hover:border-slate-300">
                        <input type="radio" name="metode_pembayaran" value="transfer" class="mt-0.5 accent-[#064E3B]">
                        <div>
                            <div class="font-semibold text-slate-900">Transfer Virtual Account</div>
                            <div class="text-[11px] text-slate-500 mt-0.5">BCA, Mandiri, BNI, BRI</div>
                        </div>
                    </label>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Ringkasan Pesanan -->
        <div class="lg:col-span-4 bg-white border border-slate-200 rounded-2xl p-5 sticky top-20">
            <div class="flex items-center gap-3.5 pb-4 border-b border-slate-100">
                <div class="w-16 h-12 rounded-lg bg-slate-100 border border-slate-200 overflow-hidden shrink-0 flex items-center justify-center">
                    @if($selectedLapangan && $selectedLapangan->gambar && \Illuminate\Support\Facades\Storage::disk('public')->exists($selectedLapangan->gambar))
                        <img src="{{ asset('storage/' . $selectedLapangan->gambar) }}" alt="{{ $selectedLapangan->nama }}" class="w-full h-full object-cover">
                    @else
                        <span class="text-[10px] text-slate-400">Foto</span>
                    @endif
                </div>
                <div>
                    <div class="text-[11px] text-slate-400">Ringkasan Pesanan</div>
                    <div class="text-sm font-bold text-slate-900">{{ optional($selectedLapangan)->nama ?? '-' }}</div>
                </div>
            </div>

            <div class="py-4 space-y-2.5 text-xs border-b border-slate-100">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-400">Penyewa</span>
                    <span class="font-semibold text-slate-800">{{ auth()->user()->nama }}</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-400">Tanggal</span>
                    <span class="font-mono font-semibold text-slate-800">{{ $tanggal }}</span>
                </div>
                <div class="flex items-start justify-between gap-2">
                    <span class="text-slate-400 shrink-0">Slot Jam</span>
                    <span id="ringkasan-slot" class="font-mono font-semibold text-slate-800 text-right">Belum dipilih</span>
                </div>
            </div>

            <div class="py-4 flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-600">Total Bayar</span>
                <span id="ringkasan-total" class="text-xl font-bold text-[#064E3B]">Rp 0</span>
            </div>

            <button
                type="submit"
                class="w-full rounded-lg bg-[#064E3B] hover:bg-[#053e2f] text-white font-semibold text-xs py-3 transition cursor-pointer"
            >
                Konfirmasi &amp; Bayar
            </button>
        </div>
    </form>
</div>

<script>
    function reloadSlotsPenyewa() {
        document.getElementById('reload-lapangan-id').value = document.getElementById('lapangan_id').value;
        document.getElementById('reload-tanggal').value = document.getElementById('tanggal').value;
        document.getElementById('reload-slot-penyewa').submit();
    }

    function formatRupiah(num) {
        return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
    }

    function updateRingkasanPenyewa() {
        const checkboxes = Array.from(document.querySelectorAll('.slot-checkbox'));
        let total = 0;
        const labels = [];

        checkboxes.forEach((cb) => {
            const labelEl = cb.closest('.slot-item');
            if (cb.checked) {
                total += Number(cb.getAttribute('data-harga') || 0);
                labels.push(cb.getAttribute('data-label'));
                if (labelEl) {
                    labelEl.classList.remove('border-slate-200', 'bg-white', 'text-slate-700');
                    labelEl.classList.add('border-[#064E3B]', 'bg-emerald-50/70', 'text-[#064E3B]');
                }
            } else if (labelEl) {
                labelEl.classList.remove('border-[#064E3B]', 'bg-emerald-50/70', 'text-[#064E3B]');
                labelEl.classList.add('border-slate-200', 'bg-white', 'text-slate-700');
            }
        });

        document.getElementById('ringkasan-slot').textContent = labels.length ? labels.join(', ') : 'Belum dipilih';
        document.getElementById('ringkasan-total').textContent = formatRupiah(total);
    }

    document.addEventListener('DOMContentLoaded', function () {
        updateRingkasanPenyewa();
    });
</script>
@endsection
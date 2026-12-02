@extends('layouts.panel')

@section('title', 'Kelola Lapangan & Tarif - Admin')

@section('content')
<div class="max-w-7xl mx-auto">
    <!-- Top Header -->
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Kelola Lapangan &amp; Tarif</h1>
            <p class="text-xs text-slate-500 mt-1">Atur jenis lapangan, foto arena, status operasional, dan tarif sewa per jam.</p>
        </div>
        <div class="flex items-center gap-2.5">
            <button
                type="button"
                onclick="openModal('modal-jenis')"
                class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition cursor-pointer"
            >
                Kelola Jenis
            </button>
            <button
                type="button"
                onclick="openModal('modal-tambah-lapangan')"
                class="px-4 py-2 rounded-lg bg-[#064E3B] hover:bg-[#053e2f] text-xs font-semibold text-white transition cursor-pointer"
            >
                + Tambah Lapangan
            </button>
        </div>
    </div>

    <!-- Alert Pesan -->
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

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Kolom Kiri: Search, Filter Jenis, dan Daftar Kartu Lapangan -->
        <div class="lg:col-span-7 space-y-4">
            <!-- Filter Bar -->
            <div class="bg-white border border-slate-200 rounded-2xl p-4 space-y-3">
                <form action="{{ route('admin.lapangan') }}" method="GET" class="flex items-center justify-between gap-3">
                    @if(request('jenis_id'))
                        <input type="hidden" name="jenis_id" value="{{ request('jenis_id') }}">
                    @endif
                    <input
                        type="text"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="Cari nama lapangan atau jenis..."
                        class="flex-1 rounded-lg border border-slate-200 bg-slate-50/60 px-3.5 py-2 text-xs text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-[#064E3B] focus:outline-none"
                    >
                    <span class="text-[11px] text-slate-400 whitespace-nowrap">
                        Menampilkan <strong class="text-slate-700">{{ $lapangans->count() }}</strong> dari {{ $totalSemuaLapangan }} lapangan
                    </span>
                </form>

                <!-- Filter Chips Jenis Lapangan -->
                <div class="flex flex-wrap items-center gap-1.5 pt-1">
                    @php $activeJenis = request('jenis_id', 'semua'); @endphp
                    <a
                        href="{{ route('admin.lapangan', ['q' => request('q')]) }}"
                        class="px-3 py-1 rounded-full text-xs font-medium transition {{ $activeJenis === 'semua' ? 'bg-[#064E3B] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
                    >
                        Semua ({{ $totalSemuaLapangan }})
                    </a>
                    @foreach($jenisList as $jenis)
                        <a
                            href="{{ route('admin.lapangan', ['jenis_id' => $jenis->id, 'q' => request('q')]) }}"
                            class="px-3 py-1 rounded-full text-xs font-medium capitalize transition {{ (string)$activeJenis === (string)$jenis->id ? 'bg-[#064E3B] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
                        >
                            {{ $jenis->nama }} ({{ $jenis->lapangans_count }})
                        </a>
                    @endforeach
                </div>
            </div>

            <!-- Grid Kartu Lapangan -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @forelse($lapangans as $item)
                    @php
                        $isSelected = $selectedLapangan && $selectedLapangan->id === $item->id;
                        $minTarif = $item->tarifs->min('harga_per_jam') ?? 0;
                        $maxTarif = $item->tarifs->max('harga_per_jam') ?? 0;
                        $badgeStyle = match($item->status) {
                            'aktif' => 'bg-emerald-100 text-emerald-800',
                            'perawatan' => 'bg-amber-100 text-amber-800',
                            default => 'bg-slate-200 text-slate-700',
                        };
                    @endphp
                    <a
                        href="{{ route('admin.lapangan', ['selected' => $item->id, 'jenis_id' => request('jenis_id'), 'q' => request('q')]) }}"
                        class="block bg-white rounded-2xl p-3.5 border transition {{ $isSelected ? 'border-[#064E3B] ring-2 ring-[#064E3B]/15' : 'border-slate-200 hover:border-slate-300' }}"
                    >
                        <div class="h-32 w-full rounded-xl bg-slate-100 overflow-hidden mb-3 flex items-center justify-center">
                            @if($item->gambar && \Illuminate\Support\Facades\Storage::disk('public')->exists($item->gambar))
                                <img src="{{ asset('storage/' . $item->gambar) }}" alt="{{ $item->nama }}" class="w-full h-full object-cover">
                            @else
                                <div class="text-xs text-slate-400">Belum ada foto</div>
                            @endif
                        </div>

                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-bold text-sm text-slate-900">{{ $item->nama }}</div>
                                <div class="text-xs text-slate-500 capitalize mt-0.5">{{ $item->jenis->nama ?? '-' }}</div>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold capitalize {{ $badgeStyle }}">
                                {{ $item->status }}
                            </span>
                        </div>

                        <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-xs">
                            <span class="text-slate-400">Tarif / jam</span>
                            <span class="font-semibold text-slate-800">
                                Rp {{ number_format($minTarif, 0, ',', '.') }}
                                @if($maxTarif > $minTarif)
                                    - {{ number_format($maxTarif, 0, ',', '.') }}
                                @endif
                            </span>
                        </div>
                    </a>
                @empty
                    <div class="col-span-2 bg-white border border-slate-200 rounded-2xl p-8 text-center text-xs text-slate-500">
                        Belum ada data lapangan yang sesuai dengan filter.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Kolom Kanan: Panel Detail & Edit Lapangan + Tarif -->
        <div class="lg:col-span-5">
            @if($selectedLapangan)
                <div class="bg-white border border-slate-200 rounded-2xl p-6 space-y-5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded bg-slate-100 font-mono text-[11px] font-semibold text-slate-600">
                                    LP-{{ str_pad($selectedLapangan->id, 3, '0', STR_PAD_LEFT) }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold capitalize {{ $selectedLapangan->status === 'aktif' ? 'bg-emerald-100 text-emerald-800' : ($selectedLapangan->status === 'perawatan' ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-700') }}">
                                    {{ $selectedLapangan->status }}
                                </span>
                            </div>
                            <h2 class="text-xl font-bold text-slate-900 mt-1.5">{{ $selectedLapangan->nama }}</h2>
                        </div>
                    </div>

                    <form action="{{ route('admin.lapangan.update', $selectedLapangan->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf

                        <!-- Gambar Lapangan -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-xs font-semibold text-slate-700">Gambar Lapangan</label>
                                <label for="edit-gambar" class="text-xs font-semibold text-[#064E3B] hover:underline cursor-pointer">
                                    + Unggah Foto Baru
                                </label>
                            </div>
                            <input id="edit-gambar" type="file" name="gambar" accept="image/*" class="hidden">
                            <div class="h-44 w-full rounded-xl bg-slate-100 border border-slate-200 overflow-hidden flex items-center justify-center">
                                @if($selectedLapangan->gambar && \Illuminate\Support\Facades\Storage::disk('public')->exists($selectedLapangan->gambar))
                                    <img src="{{ asset('storage/' . $selectedLapangan->gambar) }}" alt="{{ $selectedLapangan->nama }}" class="w-full h-full object-cover">
                                @else
                                    <span class="text-xs text-slate-400">Belum ada gambar lapangan</span>
                                @endif
                            </div>
                        </div>

                        <!-- Nama Lapangan -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lapangan</label>
                            <input
                                type="text"
                                name="nama"
                                value="{{ old('nama', $selectedLapangan->nama) }}"
                                required
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs text-slate-900 focus:border-[#064E3B] focus:outline-none"
                            >
                        </div>

                        <!-- Jenis & Status Operasional -->
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Lapangan</label>
                                <select name="jenis_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs text-slate-900 capitalize focus:border-[#064E3B] focus:outline-none">
                                    @foreach($jenisList as $jenis)
                                        <option value="{{ $jenis->id }}" {{ (int)$selectedLapangan->jenis_id === (int)$jenis->id ? 'selected' : '' }}>
                                            {{ $jenis->nama }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Status Operasional</label>
                                <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs text-slate-900 focus:border-[#064E3B] focus:outline-none">
                                    <option value="aktif" {{ $selectedLapangan->status === 'aktif' ? 'selected' : '' }}>Aktif</option>
                                    <option value="perawatan" {{ $selectedLapangan->status === 'perawatan' ? 'selected' : '' }}>Perawatan</option>
                                    <option value="nonaktif" {{ $selectedLapangan->status === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                                </select>
                            </div>
                        </div>

                        <!-- Jam Operasional & Jam Mulai Lampu -->
                        <div class="grid grid-cols-3 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Jam Buka</label>
                                <input type="time" name="jam_buka" value="{{ substr($selectedLapangan->jam_buka, 0, 5) }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Jam Tutup</label>
                                <input type="time" name="jam_tutup" value="{{ substr($selectedLapangan->jam_tutup, 0, 5) }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Mulai Lampu</label>
                                <input type="time" name="jam_mulai_lampu" value="{{ substr($selectedLapangan->jam_mulai_lampu, 0, 5) }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                            </div>
                        </div>

                        <!-- Tarif Sewa per Jam (4 Kombinasi) -->
                        <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-4 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-800">Tarif Sewa per Jam</span>
                                <span class="text-[11px] text-slate-400">Rupiah (IDR)</span>
                            </div>

                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <div class="text-xs font-semibold text-slate-700">Weekday (Tanpa Lampu)</div>
                                    <div class="text-[11px] text-slate-400">Senin–Jumat, sebelum {{ substr($selectedLapangan->jam_mulai_lampu, 0, 5) }}</div>
                                </div>
                                <input type="number" name="tarif_weekday_non_lampu" min="0" step="1000" value="{{ $tarifMap['weekday_non_lampu'] }}" required class="w-32 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-right">
                            </div>

                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <div class="text-xs font-semibold text-slate-700">Weekday (Pakai Lampu)</div>
                                    <div class="text-[11px] text-slate-400">Senin–Jumat, mulai {{ substr($selectedLapangan->jam_mulai_lampu, 0, 5) }}</div>
                                </div>
                                <input type="number" name="tarif_weekday_lampu" min="0" step="1000" value="{{ $tarifMap['weekday_lampu'] }}" required class="w-32 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-right">
                            </div>

                            <div class="border-t border-slate-200/70 pt-2.5 flex items-center justify-between gap-3">
                                <div>
                                    <div class="text-xs font-semibold text-slate-700">Weekend (Tanpa Lampu)</div>
                                    <div class="text-[11px] text-slate-400">Sabtu–Minggu, sebelum {{ substr($selectedLapangan->jam_mulai_lampu, 0, 5) }}</div>
                                </div>
                                <input type="number" name="tarif_weekend_non_lampu" min="0" step="1000" value="{{ $tarifMap['weekend_non_lampu'] }}" required class="w-32 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-right">
                            </div>

                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <div class="text-xs font-semibold text-slate-700">Weekend (Pakai Lampu)</div>
                                    <div class="text-[11px] text-slate-400">Sabtu–Minggu, mulai {{ substr($selectedLapangan->jam_mulai_lampu, 0, 5) }}</div>
                                </div>
                                <input type="number" name="tarif_weekend_lampu" min="0" step="1000" value="{{ $tarifMap['weekend_lampu'] }}" required class="w-32 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-right">
                            </div>
                        </div>

                        <button type="submit" class="w-full rounded-lg bg-[#064E3B] hover:bg-[#053e2f] text-white font-semibold text-xs py-2.5 transition cursor-pointer">
                            Simpan Perubahan
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Modal Kelola Jenis Lapangan -->
<div id="modal-jenis" class="fixed inset-0 bg-slate-900/40 hidden items-center justify-center p-4 z-50">
    <div class="bg-white rounded-2xl border border-slate-200 w-full max-w-md p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900">Kelola Jenis Lapangan</h3>
            <button type="button" onclick="closeModal('modal-jenis')" class="text-xs text-slate-400 hover:text-slate-700 cursor-pointer">Tutup</button>
        </div>

        <form action="{{ route('admin.jenis.store') }}" method="POST" class="flex gap-2 mb-4">
            @csrf
            <input type="text" name="nama" placeholder="Nama jenis baru (misal: basket)" required class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-xs">
            <button type="submit" class="px-4 py-2 rounded-lg bg-[#064E3B] text-white text-xs font-semibold cursor-pointer">Tambah</button>
        </form>

        <div class="max-h-60 overflow-y-auto divide-y divide-slate-100 text-xs space-y-1">
            @foreach($jenisList as $jenis)
                <div class="py-2 flex items-center justify-between gap-2" id="jenis-row-{{ $jenis->id }}">
                    <!-- Mode Tampil -->
                    <div class="flex items-center justify-between flex-1 gap-2" id="jenis-view-{{ $jenis->id }}">
                        <div>
                            <span class="capitalize font-medium text-slate-800">{{ $jenis->nama }}</span>
                            <span class="text-[11px] text-slate-400 ml-1.5">({{ $jenis->lapangans_count }} lapangan)</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button
                                type="button"
                                onclick="toggleEditJenis({{ $jenis->id }}, true)"
                                class="px-2 py-1 rounded border border-slate-200 hover:border-[#064E3B] text-[11px] font-semibold text-slate-700 hover:text-[#064E3B] cursor-pointer"
                            >
                                Edit
                            </button>
                            @if($jenis->lapangans_count === 0)
                                <form action="{{ route('admin.jenis.delete', $jenis->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus jenis {{ $jenis->nama }}?')">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="px-2 py-1 rounded bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-[11px] font-semibold cursor-pointer"
                                    >
                                        Hapus
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <!-- Mode Edit Inline -->
                    <form action="{{ route('admin.jenis.update', $jenis->id) }}" method="POST" class="hidden flex-1 items-center gap-1.5" id="jenis-edit-{{ $jenis->id }}">
                        @csrf
                        <input
                            type="text"
                            name="nama"
                            value="{{ $jenis->nama }}"
                            required
                            class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1 text-xs"
                        >
                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-[#064E3B] text-white text-[11px] font-semibold cursor-pointer">
                            Simpan
                        </button>
                        <button type="button" onclick="toggleEditJenis({{ $jenis->id }}, false)" class="px-2 py-1 rounded-lg border border-slate-200 text-[11px] text-slate-500 cursor-pointer">
                            Batal
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- Modal Tambah Lapangan -->
<div id="modal-tambah-lapangan" class="fixed inset-0 bg-slate-900/40 hidden items-center justify-center p-4 z-50">
    <div class="bg-white rounded-2xl border border-slate-200 w-full max-w-lg p-6 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900">Tambah Lapangan Baru</h3>
            <button type="button" onclick="closeModal('modal-tambah-lapangan')" class="text-xs text-slate-400 hover:text-slate-700 cursor-pointer">Tutup</button>
        </div>

        <form action="{{ route('admin.lapangan.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3.5 text-xs">
            @csrf

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nama Lapangan</label>
                <input type="text" name="nama" placeholder="Contoh: Futsal B" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Jenis Lapangan</label>
                    <select name="jenis_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 capitalize">
                        @foreach($jenisList as $jenis)
                            <option value="{{ $jenis->id }}">{{ $jenis->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Status Operasional</label>
                    <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        <option value="aktif">Aktif</option>
                        <option value="perawatan">Perawatan</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-2.5">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Jam Buka</label>
                    <input type="time" name="jam_buka" value="07:00" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Jam Tutup</label>
                    <input type="time" name="jam_tutup" value="23:00" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Mulai Lampu</label>
                    <input type="time" name="jam_mulai_lampu" value="17:00" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Foto Lapangan</label>
                <input type="file" name="gambar" accept="image/*" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
            </div>

            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 space-y-2.5">
                <div class="font-bold text-slate-800">Tarif per Jam (IDR)</div>
                <div class="flex items-center justify-between">
                    <span>Weekday (Tanpa Lampu)</span>
                    <input type="number" name="tarif_weekday_non_lampu" min="0" step="1000" value="100000" required class="w-32 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-right">
                </div>
                <div class="flex items-center justify-between">
                    <span>Weekday (Pakai Lampu)</span>
                    <input type="number" name="tarif_weekday_lampu" min="0" step="1000" value="130000" required class="w-32 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-right">
                </div>
                <div class="flex items-center justify-between border-t border-slate-200/70 pt-2">
                    <span>Weekend (Tanpa Lampu)</span>
                    <input type="number" name="tarif_weekend_non_lampu" min="0" step="1000" value="150000" required class="w-32 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-right">
                </div>
                <div class="flex items-center justify-between">
                    <span>Weekend (Pakai Lampu)</span>
                    <input type="number" name="tarif_weekend_lampu" min="0" step="1000" value="180000" required class="w-32 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-right">
                </div>
            </div>

            <button type="submit" class="w-full rounded-lg bg-[#064E3B] hover:bg-[#053e2f] text-white font-semibold py-2.5 cursor-pointer">
                Simpan Lapangan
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

    function toggleEditJenis(id, isEditing) {
        const viewEl = document.getElementById('jenis-view-' + id);
        const editEl = document.getElementById('jenis-edit-' + id);
        if (!viewEl || !editEl) return;

        if (isEditing) {
            viewEl.classList.add('hidden');
            editEl.classList.remove('hidden');
            editEl.classList.add('flex');
        } else {
            editEl.classList.add('hidden');
            editEl.classList.remove('flex');
            viewEl.classList.remove('hidden');
        }
    }
</script>
@endsection
